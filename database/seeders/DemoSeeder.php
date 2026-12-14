<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Demo-Daten: Testuser (Passwort "password"), Geräte, Prüf- und Ausleihhistorie.
 * Aufruf: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public const USERS = [
        ['Anna Admin', 'admin@elektro-taunus.test', UserRole::Admin],
        ['Paul Prüfer', 'pruefer@elektro-taunus.test', UserRole::Pruefer],
        ['Lea Lager', 'lager@elektro-taunus.test', UserRole::Lager],
        ['Max Monteur', 'monteur@elektro-taunus.test', UserRole::Monteur],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSeeder darf nicht in der Produktionsumgebung ausgeführt werden.');
        }

        foreach (self::USERS as [$name, $email, $role]) {
            User::factory()->create([
                'name' => $name,
                'username' => Str::before($email, '@'),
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
