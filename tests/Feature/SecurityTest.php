<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Device;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Routen, die ohne Anmeldung erreichbar sein dürfen.
     */
    private const PUBLIC_ROUTES = [
        '/', 'up', 'login', 'forgot-password', 'reset-password', 'reset-password/{token}', 'storage/{path}',
    ];

    public function test_root_redirects_to_dashboard_and_guest_to_login(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_health_check_is_public(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_all_application_routes_require_authentication(): void
    {
        $unprotected = collect(RouteFacade::getRoutes()->getRoutes())
            ->reject(fn (Route $route) => in_array($route->uri(), self::PUBLIC_ROUTES, true))
            ->reject(fn (Route $route) => str_starts_with($route->uri(), '_'))
            ->filter(fn (Route $route) => ! in_array('auth', $route->gatherMiddleware(), true))
            ->map(fn (Route $route) => implode('|', $route->methods()).' '.$route->uri())
            ->values()
            ->all();

        $this->assertSame([], $unprotected, 'Routen ohne auth-Middleware gefunden');
    }

    public function test_user_name_is_safely_embedded_in_reject_modal(): void
    {
        $lager = User::factory()->create(['role' => UserRole::Lager]);
        $evil = User::factory()->create(['role' => UserRole::Monteur, 'name' => "x');alert(1);('<b>"]);
        app(LoanService::class)->request(Device::factory()->create(), $evil);

        $html = $this->actingAs($lager)->get(route('warehouse'))->assertOk()->getContent();

        // Bestätigung per Modal statt confirm(): Name nur HTML-escaped im Text, nie in JS-Attributen.
        $this->assertStringNotContainsString('confirm(', $html);
        $this->assertStringNotContainsString("x');alert(1);('", $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('x&#039;);alert(1);(&#039;&lt;b&gt;', $html);
        $this->assertStringContainsString('Anfrage ablehnen', $html);
    }

    public function test_category_and_status_cannot_be_mass_assigned(): void
    {
        $device = new Device(['name' => 'Test', 'category_id' => 5, 'status' => 'defekt', 'qr_token' => 'x']);

        $this->assertNull($device->category_id);
        $this->assertSame('verfuegbar', $device->getAttributes()['status']);
        $this->assertNull($device->qr_token);

        $user = new User(['name' => 'X', 'email' => 'x@example.org', 'password' => 'secret123', 'role' => 'admin']);
        $this->assertArrayNotHasKey('role', $user->getAttributes());
    }

    public function test_device_category_is_still_saved_via_form(): void
    {
        $pruefer = User::factory()->create(['role' => UserRole::Pruefer]);
        $device = Device::factory()->create();
        $category = Category::factory()->create();

        $this->actingAs($pruefer)->put(route('devices.update', $device), [
            'inventory_number' => $device->inventory_number,
            'name' => $device->name,
            'category_id' => $category->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame($category->id, $device->fresh()->category_id);
    }

    public function test_array_query_parameters_do_not_cause_server_errors(): void
    {
        $pruefer = User::factory()->create(['role' => UserRole::Pruefer]);
        $query = '?search[]=x&status[]=y&category[]=1&tab[]=z';

        foreach (['/devices', '/devices/labels', '/defekte', '/pruefungen'] as $uri) {
            $this->actingAs($pruefer)->get($uri.$query)->assertOk();
        }
    }

    public function test_error_pages_are_german(): void
    {
        $monteur = User::factory()->create(['role' => UserRole::Monteur]);

        $this->actingAs($monteur)->get('/gibt-es-nicht')
            ->assertNotFound()
            ->assertSee('Seite nicht gefunden');

        $this->actingAs($monteur)->get(route('warehouse'))
            ->assertForbidden()
            ->assertSee('Keine Berechtigung');
    }

    public function test_policy_message_is_shown_on_403_page(): void
    {
        $pruefer = User::factory()->create(['role' => UserRole::Pruefer]);
        $monteur = User::factory()->create(['role' => UserRole::Monteur]);
        $device = Device::factory()->create();
        app(LoanService::class)->request($device, $monteur);

        $this->actingAs($pruefer)->delete(route('devices.destroy', $device))
            ->assertForbidden()
            ->assertSee('kann nicht gelöscht werden');
    }
}
