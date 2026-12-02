<?php

namespace Database\Seeders;

use App\Models\Device;
use Database\Factories\DeviceFactory;
use Illuminate\Database\Seeder;

class DeviceSeeder extends Seeder
{
    /**
     * Prüffälligkeiten in Tagen relativ zu heute, je Template-Index
     * (negativ = überfällig). Ca. ein Drittel der Geräte ist prüfpflichtig.
     */
    private const INSPECTIONS = [
        0 => -20,   // Fluke 117 – überfällig
        2 => 10,    // Benning MM 12 – bald fällig
        3 => -5,    // Duspol – überfällig
        17 => 25,   // Hymer Leiter – bald fällig
        18 => 90,
        19 => -45,  // Hailo Leiter – überfällig
        21 => 14,   // Benning IT 130 – bald fällig
        22 => 180,
        23 => 300,
        24 => 5,    // Benning ST 760 – bald fällig
    ];

    public function run(): void
    {
        foreach (array_keys(DeviceFactory::TEMPLATES) as $i) {
            $factory = Device::factory()
                ->template($i)
                ->state(['inventory_number' => sprintf('ET-%04d', $i + 1)]);

            if (isset(self::INSPECTIONS[$i])) {
                $factory = $factory->requiresInspection(now()->addDays(self::INSPECTIONS[$i])->startOfDay());
            }

            $factory->create();
        }
    }
}
