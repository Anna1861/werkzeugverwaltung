<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Stammdaten und Kundenbenutzer – auch für Produktion (`php artisan db:seed --force`).
 * Demo-Daten: `php artisan db:seed --class=DemoSeeder` (nur lokal).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
            KundenBenutzerSeeder::class,
        ]);
    }
}
