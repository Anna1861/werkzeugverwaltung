<?php

namespace App\Services;

use App\Enums\DefectStatus;
use App\Enums\DeviceStatus;
use App\Models\DefectReport;
use App\Models\Device;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DefectService
{
    /**
     * Defekt melden (jede Rolle). Ausgeliehene Geräte behalten ihren Status,
     * LoanService::confirmReturn setzt sie bei der Rücknahme auf defekt.
     */
    public function report(Device $device, User $user, string $description): DefectReport
    {
        return DB::transaction(function () use ($device, $user, $description) {
            $device = $this->lockDevice($device->id);

            $report = new DefectReport(['description' => $description]);
            $report->device()->associate($device);
            $report->reporter()->associate($user);
            $report->status = DefectStatus::Offen;
            $report->save();

            if ($device->status === DeviceStatus::Verfuegbar) {
                $device->status = DeviceStatus::Defekt;
                $device->save();
            }

            return $report;
        });
    }

    /**
     * Status einer Meldung ändern (Prüftechnik/Admin, Berechtigung per Policy).
     */
    public function updateStatus(DefectReport $report, DefectStatus $status, User $user): DefectReport
    {
        return DB::transaction(function () use ($report, $status, $user) {
            $device = $this->lockDevice($report->device_id);
            $report = DefectReport::whereKey($report->id)->lockForUpdate()->firstOrFail();

            if ($report->status === $status) {
                return $report;
            }

            $report->status = $status;

            if ($status === DefectStatus::Erledigt) {
                $report->resolver()->associate($user);
                $report->resolved_at = now();
            } else {
                $report->resolver()->dissociate();
                $report->resolved_at = null;
            }

            $report->save();

            $this->syncDeviceStatus($device);

            return $report;
        });
    }

    /**
     * Nur zwischen verfuegbar und defekt wechseln; ausgeliehene,
     * in Prüfung befindliche oder ausgemusterte Geräte bleiben unverändert.
     */
    private function syncDeviceStatus(Device $device): void
    {
        if (! in_array($device->status, [DeviceStatus::Verfuegbar, DeviceStatus::Defekt], true)) {
            return;
        }

        $hasOpenDefects = $device->defectReports()
            ->whereIn('status', DefectStatus::unresolved())
            ->exists();

        if ($hasOpenDefects) {
            $device->status = DeviceStatus::Defekt;
        } elseif (! $device->activeLoan()->exists()) {
            $device->status = DeviceStatus::Verfuegbar;
        }

        $device->save();
    }

    private function lockDevice(int $deviceId): Device
    {
        return Device::withTrashed()->whereKey($deviceId)->lockForUpdate()->firstOrFail();
    }
}
