<?php

namespace Tests\Feature;

use App\Enums\DeviceStatus;
use App\Models\Device;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Jede GET-Seite der Anwendung als jede Demo-Rolle aufrufen: Statuscodes gemäß
 * docs/rollen-rechte.md und fehlerfreies Rendern mit realistischen Demo-Daten.
 */
class RouteAccessByRoleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Erwarteter Status je Route für [monteur, lager, pruefer, admin].
     */
    private const MATRIX = [
        'dashboard' => [200, 200, 200, 200],
        'profile.edit' => [200, 200, 200, 200],
        'devices.index' => [200, 200, 200, 200],
        'devices.show' => [200, 200, 200, 200],
        'devices.create' => [403, 403, 200, 200],
        'devices.edit' => [403, 403, 200, 200],
        'devices.labels' => [403, 403, 200, 200],
        'loans.mine' => [200, 200, 200, 200],
        'warehouse' => [403, 200, 403, 200],
        'defects.index' => [403, 403, 200, 200],
        'inspections.index' => [403, 403, 200, 200],
        'qr.show' => [302, 302, 302, 302],
    ];

    public function test_every_page_returns_expected_status_for_every_role(): void
    {
        $this->seed(DemoSeeder::class);
        $device = Device::firstOrFail();

        $columns = ['monteur' => 0, 'lager' => 1, 'pruefer' => 2, 'admin' => 3];

        foreach (DemoSeeder::USERS as [, $email]) {
            $user = User::where('email', $email)->firstOrFail();
            $index = $columns[$user->role->value];

            foreach (self::MATRIX as $route => $expected) {
                $uri = match ($route) {
                    'devices.show', 'devices.edit' => route($route, $device),
                    'qr.show' => route($route, $device->qr_token),
                    default => route($route),
                };

                $status = $this->actingAs($user)->get($uri)->getStatusCode();
                $this->assertSame($expected[$index], $status, "{$user->role->value} {$route}");
            }
        }
    }

    public function test_device_pages_render_for_every_status_and_role(): void
    {
        $this->seed(DemoSeeder::class);

        $devices = collect(DeviceStatus::cases())
            ->map(fn (DeviceStatus $status) => Device::where('status', $status)->first())
            ->filter();

        foreach (DemoSeeder::USERS as [, $email]) {
            $user = User::where('email', $email)->firstOrFail();

            foreach ($devices as $device) {
                $this->actingAs($user)->get(route('devices.show', $device))
                    ->assertOk()
                    ->assertSee($device->inventory_number)
                    ->assertDontSee('confirm(', false);
            }

            foreach (['devices.index', 'dashboard'] as $route) {
                $this->actingAs($user)->get(route($route, ['page' => 2]))->assertOk();
            }
        }
    }

    public function test_qr_route_redirects_to_device(): void
    {
        $this->seed(DemoSeeder::class);
        $device = Device::firstOrFail();
        $user = User::where('email', DemoSeeder::USERS[0][1])->firstOrFail();

        $this->actingAs($user)->get(route('qr.show', $device->qr_token))
            ->assertRedirect(route('devices.show', $device));
    }
}
