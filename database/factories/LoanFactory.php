<?php

namespace Database\Factories;

use App\Enums\LoanStatus;
use App\Models\Device;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'device_id' => Device::factory(),
            'user_id' => User::factory(),
            'status' => LoanStatus::Angefragt,
            'purpose' => 'Baustelle '.fake()->city(),
            'requested_at' => now(),
        ];
    }
}
