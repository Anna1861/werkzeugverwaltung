<?php

namespace Database\Factories;

use App\Enums\DefectStatus;
use App\Models\DefectReport;
use App\Models\Device;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DefectReport>
 */
class DefectReportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'device_id' => Device::factory(),
            'reported_by' => User::factory(),
            'description' => fake()->randomElement([
                'Display zeigt keine Werte an.',
                'Akku lädt nicht mehr.',
                'Gehäuse gerissen.',
                'Messleitung beschädigt.',
            ]),
            'status' => DefectStatus::Offen,
        ];
    }
}
