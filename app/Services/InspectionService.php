<?php

namespace App\Services;

use App\Enums\DeviceStatus;
use App\Enums\InspectionResult;
use App\Exceptions\InspectionException;
use App\Models\Device;
use App\Models\Inspection;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class InspectionService
{
    public function __construct(private readonly DefectService $defects) {}

    /**
     * Prüfung erfassen. Bestanden → neue Prüffrist; nicht bestanden → Defektmeldung.
     */
    public function record(
        Device $device,
        User $inspector,
        CarbonInterface|string $inspectedAt,
        InspectionResult $result,
        ?string $notes = null,
    ): Inspection {
        $inspectedAt = Carbon::parse($inspectedAt)->startOfDay();

        return DB::transaction(function () use ($device, $inspector, $inspectedAt, $result, $notes) {
            $device = Device::whereKey($device->id)->lockForUpdate()->firstOrFail();

            if (! $device->requires_inspection) {
                throw new InspectionException("Gerät {$device->inventory_number} ist nicht prüfpflichtig.");
            }

            if ($device->status === DeviceStatus::Ausgeliehen) {
                throw new InspectionException("Gerät {$device->inventory_number} ist ausgegeben und kann erst nach der Rückgabe geprüft werden.");
            }

            if ($device->status === DeviceStatus::Ausgemustert) {
                throw new InspectionException("Gerät {$device->inventory_number} ist ausgemustert.");
            }

            if (! $device->inspection_interval_months) {
                throw new InspectionException("Für Gerät {$device->inventory_number} ist kein Prüfintervall hinterlegt.");
            }

            $inspection = new Inspection([
                'inspected_at' => $inspectedAt,
                'result' => $result,
                'notes' => $notes,
            ]);
            $inspection->device()->associate($device);
            $inspection->inspector()->associate($inspector);
            $inspection->save();

            if ($result === InspectionResult::Bestanden) {
                $device->next_inspection_due = $inspectedAt->copy()->addMonthsNoOverflow($device->inspection_interval_months);
                $device->save();
            } else {
                $this->defects->report($device, $inspector, 'Prüfung nicht bestanden: '.($notes ?: 'ohne Angabe'));
            }

            return $inspection;
        });
    }
}
