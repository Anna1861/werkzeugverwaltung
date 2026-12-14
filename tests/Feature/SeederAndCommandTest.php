<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Device;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\KundenBenutzerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class SeederAndCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_master_data_and_customer_users(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(6, Category::count());
        $this->assertSame(0, Device::count());
        $this->assertSame(4, User::count());

        $expected = [
            'max.mustermann' => UserRole::Monteur,
            'sabine.schmidt' => UserRole::Admin,
            'rainer.winkler' => UserRole::Admin,
            'tim.gioh' => UserRole::Pruefer,
        ];

        foreach ($expected as $username => $role) {
            $user = User::where('username', $username)->sole();
            $this->assertSame($role, $user->role);
            $this->assertSame($username.'@elektro-taunus.de', $user->email);
            $this->assertTrue(Hash::check(KundenBenutzerSeeder::PASSWORD, $user->password));
            $this->assertNotSame(KundenBenutzerSeeder::PASSWORD, $user->password);
        }
    }

    public function test_customer_user_seeder_is_idempotent_and_keeps_changed_passwords(): void
    {
        $this->seed(KundenBenutzerSeeder::class);
        User::where('username', 'tim.gioh')->sole()->update(['password' => 'neues-passwort-123']);

        $this->seed(KundenBenutzerSeeder::class);

        $this->assertSame(4, User::count());
        $this->assertTrue(Hash::check('neues-passwort-123', User::where('username', 'tim.gioh')->sole()->password));
    }

    public function test_customer_user_seeder_runs_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->app->make(KundenBenutzerSeeder::class)->run();

        $this->assertSame(4, User::count());
    }

    public function test_customer_user_can_log_in_with_username(): void
    {
        $this->seed(KundenBenutzerSeeder::class);

        $this->post('/login', ['login' => 'max.mustermann', 'password' => KundenBenutzerSeeder::PASSWORD]);

        $this->assertAuthenticatedAs(User::where('username', 'max.mustermann')->sole());
    }

    public function test_demo_seeder_creates_users_and_devices(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(4, User::count());
        $this->assertSame(UserRole::Pruefer, User::where('email', 'pruefer@elektro-taunus.test')->sole()->role);
        $this->assertSame(30, Device::count());
    }

    public function test_demo_seeder_refuses_to_run_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->assertTrue($this->app->isProduction());

        // Direkt aufrufen: `db:seed` würde in production ohne --force vorher abbrechen.
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Produktionsumgebung');

        try {
            $this->app->make(DemoSeeder::class)->run();
        } finally {
            $this->assertSame(0, User::count());
        }
    }

    public function test_create_user_command_creates_user_with_role(): void
    {
        $this->artisan('app:create-user')
            ->expectsQuestion('Name', 'Petra Prüferin')
            ->expectsQuestion('Anmeldename', 'petra.prueferin')
            ->expectsQuestion('E-Mail-Adresse', 'petra@elektro-taunus.de')
            ->expectsChoice('Rolle', 'pruefer', ['monteur', 'lager', 'pruefer', 'admin', 'Monteur', 'Lager', 'Prüftechnik/Büro', 'Administrator'])
            ->expectsQuestion('Passwort', 'geheim-123')
            ->expectsQuestion('Passwort wiederholen', 'geheim-123')
            ->assertSuccessful();

        $user = User::where('email', 'petra@elektro-taunus.de')->sole();
        $this->assertSame('petra.prueferin', $user->username);
        $this->assertSame(UserRole::Pruefer, $user->role);
        $this->assertTrue(Hash::check('geheim-123', $user->password));
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_create_user_command_rejects_mismatched_passwords(): void
    {
        $this->artisan('app:create-user')
            ->expectsQuestion('Name', 'Test')
            ->expectsQuestion('Anmeldename', 'test')
            ->expectsQuestion('E-Mail-Adresse', 'test@elektro-taunus.de')
            ->expectsChoice('Rolle', 'monteur', ['monteur', 'lager', 'pruefer', 'admin', 'Monteur', 'Lager', 'Prüftechnik/Büro', 'Administrator'])
            ->expectsQuestion('Passwort', 'geheim-123')
            ->expectsQuestion('Passwort wiederholen', 'anders-456')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }
}
