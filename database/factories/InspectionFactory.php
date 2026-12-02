<?php

namespace Database\Factories;

use App\Enums\InspectionResult;
use App\Models\Device;
use App\Models\Inspection;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inspection>
 */
class InspectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'device_id' => Device::factory()->requiresInspection(),
            'inspected_by' => User::factory(),
            'inspected_at' => today()->subMonths(fake()->numberBetween(1, 11)),
            'result' => InspectionResult::Bestanden,
            'notes' => null,
        ];
    }
}
