<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Benutzer des Kunden (Elektro Taunus GmbH) zur Abnahme – läuft auch in Produktion.
 * Idempotent: Abgleich über den Anmeldenamen. Startpasswort für alle: "Standard Passwort"
 * (Benutzer ändern es nach der Abnahme im Profil, siehe docs/bekannte-einschraenkungen.md).
 */
class KundenBenutzerSeeder extends Seeder
{
    public const PASSWORD = 'Standard Passwort';

    /**
     * @var list<array{0: string, 1: string, 2: UserRole}>
     */
    public const USERS = [
        ['Max Mustermann', 'max.mustermann', UserRole::Monteur],
        ['Sabine Schmidt', 'sabine.schmidt', UserRole::Admin],
        ['Rainer Winkler', 'rainer.winkler', UserRole::Admin],
        ['Tim Gioh', 'tim.gioh', UserRole::Pruefer],
    ];

    public function run(): void
    {
        foreach (self::USERS as [$name, $username, $role]) {
            $user = User::firstOrNew(['username' => $username]);

            // Passwort nur beim Anlegen setzen, damit ein erneuter Seeder-Lauf
            // bereits geänderte Passwörter nicht zurücksetzt.
            if (! $user->exists) {
                $user->password = self::PASSWORD; // Cast "hashed"
                $user->email_verified_at = now();
            }

            $user->name = $name;
            $user->email = $username.'@elektro-taunus.de';
            $user->role = $role; // nicht mass-assignable
            $user->save();
        }
    }
}
