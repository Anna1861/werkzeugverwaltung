<?php

namespace Database\Seeders;

use App\Enums\InspectionResult;
use App\Models\Device;
use App\Models\Inspection;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Historische Prüfungen passend zur aktuellen Prüffrist:
 * letzte Prüfung = nächste Fälligkeit − Intervall, bei jedem zweiten Gerät eine weitere davor.
 */
class InspectionSeeder extends Seeder
{
    public function run(): void
    {
        $pruefer = User::where('email', 'pruefer@elektro-taunus.test')->first();

        if (! $pruefer) {
            return;
        }

        $devices = Device::where('requires_inspection', true)->orderBy('inventory_number')->get();

        foreach ($devices as $i => $device) {
            $last = $device->next_inspection_due->copy()->subMonthsNoOverflow($device->inspection_interval_months);
            $dates = $i % 2 === 0
                ? [$last->copy()->subMonthsNoOverflow($device->inspection_interval_months), $last]
                : [$last];

            foreach ($dates as $date) {
                if ($date->isFuture()) {
                    continue;
                }

                $inspection = new Inspection([
                    'inspected_at' => $date,
                    'result' => InspectionResult::Bestanden,
                    'notes' => 'DGUV V3 – ohne Befund',
                ]);
                $inspection->device()->associate($device);
                $inspection->inspector()->associate($pruefer);
                $inspection->created_at = $inspection->updated_at = $date->copy()->setTime(10, 0);
                $inspection->save();
            }
        }
    }
}
