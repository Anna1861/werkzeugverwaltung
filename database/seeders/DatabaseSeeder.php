<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $users = [
            ['Anna Admin', 'admin@elektro-taunus.test', UserRole::Admin],
            ['Paul Prüfer', 'pruefer@elektro-taunus.test', UserRole::Pruefer],
            ['Lea Lager', 'lager@elektro-taunus.test', UserRole::Lager],
            ['Max Monteur', 'monteur@elektro-taunus.test', UserRole::Monteur],
        ];

        foreach ($users as [$name, $email, $role]) {
            User::factory()->create([
                'name' => $name,
                'email' => $email,
                'role' => $role,
            ]);
        }

        $this->call([
            CategorySeeder::class,
            DeviceSeeder::class,
            InspectionSeeder::class,
            LoanHistorySeeder::class,
        ]);
    }
}
