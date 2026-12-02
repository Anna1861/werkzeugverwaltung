<?php

namespace App\Services;

use App\Enums\DefectStatus;
use App\Enums\DeviceStatus;
use App\Enums\LoanStatus;
use App\Exceptions\LoanException;
use App\Models\DefectReport;
use App\Models\Device;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Einzige Stelle, an der Device- und Loan-Status geändert werden.
 * Ablauf: angefragt → ausgegeben → zurueckgegeben (bzw. angefragt → abgelehnt).
 */
class LoanService
{
    public function request(Device $device, User $user, ?string $purpose = null): Loan
    {
        try {
            return DB::transaction(function () use ($device, $user, $purpose) {
                $device = $this->lockDevice($device->id);

                if ($device->status !== DeviceStatus::Verfuegbar) {
                    throw new LoanException("Gerät {$device->inventory_number} ist nicht verfügbar ({$device->status->label()}).");
                }

                if ($device->activeLoan()->exists()) {
                    throw new LoanException("Für Gerät {$device->inventory_number} liegt bereits eine Anfrage oder Ausleihe vor.");
                }

                $loan = new Loan(['purpose' => $purpose]);
                $loan->device()->associate($device);
                $loan->user()->associate($user);
                $loan->status = LoanStatus::Angefragt;
                $loan->requested_at = now();
                $loan->save();

                return $loan;
            });
        } catch (UniqueConstraintViolationException) {
            // Absicherung über den partiellen Unique-Index (gleichzeitige Anfragen).
            throw new LoanException("Für Gerät {$device->inventory_number} liegt bereits eine Anfrage oder Ausleihe vor.");
        }
    }

    public function approve(Loan $loan, User $lager): Loan
    {
        return DB::transaction(function () use ($loan, $lager) {
            [$device, $loan] = $this->lock($loan);

            $this->expectStatus($loan, LoanStatus::Angefragt, 'Nur offene Anfragen können ausgegeben werden.');

            if ($device->status !== DeviceStatus::Verfuegbar) {
                throw new LoanException("Gerät {$device->inventory_number} kann nicht ausgegeben werden ({$device->status->label()}).");
            }

            $loan->status = LoanStatus::Ausgegeben;
            $loan->issuer()->associate($lager);
            $loan->issued_at = now();
            $loan->save();

            $device->status = DeviceStatus::Ausgeliehen;
            $device->save();

            return $loan;
        });
    }

    public function reject(Loan $loan, User $lager): Loan
    {
        return DB::transaction(function () use ($loan) {
            [, $loan] = $this->lock($loan);

            $this->expectStatus($loan, LoanStatus::Angefragt, 'Nur offene Anfragen können abgelehnt werden.');

            $loan->status = LoanStatus::Abgelehnt;
            $loan->save();

            return $loan;
        });
    }

    public function requestReturn(Loan $loan, User $user): Loan
    {
        return DB::transaction(function () use ($loan, $user) {
            [, $loan] = $this->lock($loan);

            if ($loan->user_id !== $user->id) {
                throw new LoanException('Nur der Entleiher kann die Rückgabe melden.');
            }

            $this->expectStatus($loan, LoanStatus::Ausgegeben, 'Rückgabe kann nur für ausgegebene Geräte gemeldet werden.');

            if ($loan->return_requested_at) {
                throw new LoanException('Die Rückgabe wurde bereits gemeldet.');
            }

            $loan->return_requested_at = now();
            $loan->save();

            return $loan;
        });
    }

    public function confirmReturn(Loan $loan, User $lager, ?string $returnNotes = null, bool $defective = false): Loan
    {
        return DB::transaction(function () use ($loan, $lager, $returnNotes, $defective) {
            [$device, $loan] = $this->lock($loan);

            $this->expectStatus($loan, LoanStatus::Ausgegeben, 'Nur ausgegebene Geräte können zurückgenommen werden.');

            $loan->status = LoanStatus::Zurueckgegeben;
            $loan->receiver()->associate($lager);
            $loan->returned_at = now();
            $loan->return_notes = $returnNotes;
            $loan->save();

            if ($defective) {
                $report = new DefectReport([
                    'description' => $returnNotes ?: 'Bei Rückgabe als defekt gemeldet.',
                ]);
                $report->device()->associate($device);
                $report->reporter()->associate($lager);
                $report->status = DefectStatus::Offen;
                $report->save();
            }

            $hasOpenDefect = $device->defectReports()
                ->whereIn('status', DefectStatus::unresolved())
                ->exists();

            $device->status = $hasOpenDefect ? DeviceStatus::Defekt : DeviceStatus::Verfuegbar;
            $device->save();

            return $loan;
        });
    }

    private function lockDevice(int $deviceId): Device
    {
        return Device::whereKey($deviceId)->lockForUpdate()->firstOrFail();
    }

    /**
     * Sperrt immer zuerst das Device, dann den Loan (feste Reihenfolge gegen Deadlocks).
     *
     * @return array{Device, Loan}
     */
    private function lock(Loan $loan): array
    {
        $device = $this->lockDevice($loan->device_id);
        $loan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

        return [$device, $loan];
    }

    private function expectStatus(Loan $loan, LoanStatus $expected, string $message): void
    {
        if ($loan->status !== $expected) {
            throw new LoanException($message);
        }
    }
}
