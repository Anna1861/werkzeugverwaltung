<?php

namespace Tests\Feature;

use App\Enums\DefectStatus;
use App\Enums\DeviceStatus;
use App\Enums\InspectionResult;
use App\Enums\LoanStatus;
use App\Enums\UserRole;
use App\Models\Device;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class DesignComponentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_pill_renders_label_and_tone_for_all_status_enums(): void
    {
        $cases = [...DeviceStatus::cases(), ...LoanStatus::cases(), ...DefectStatus::cases(), ...InspectionResult::cases()];

        foreach ($cases as $status) {
            $html = Blade::render('<x-status-pill :status="$s" />', ['s' => $status]);

            $this->assertStringContainsString($status->label(), $html);
            $this->assertStringContainsString('bg-'.$status->color().'-soft', $html);
            $this->assertStringContainsString('rounded-full', $html);
        }
    }

    public function test_due_date_shows_date_and_state_pill(): void
    {
        $overdue = Device::factory()->requiresInspection(today()->subDays(3))->make();
        $html = Blade::render('<x-due-date :device="$d" />', ['d' => $overdue]);
        $this->assertStringContainsString($overdue->next_inspection_due->format('d.m.Y'), $html);
        $this->assertStringContainsString('überfällig', $html);
        $this->assertStringContainsString('text-danger', $html);

        $soon = Device::factory()->requiresInspection(today()->addDays(10))->make();
        $html = Blade::render('<x-due-date :device="$d" />', ['d' => $soon]);
        $this->assertStringContainsString('bald fällig', $html);
        $this->assertStringContainsString('text-warning', $html);

        $later = Device::factory()->requiresInspection(today()->addDays(100))->make();
        $html = Blade::render('<x-due-date :device="$d" />', ['d' => $later]);
        $this->assertStringNotContainsString('fällig', $html);

        $none = Device::factory()->make();
        $this->assertStringContainsString('–', Blade::render('<x-due-date :device="$d" />', ['d' => $none]));
    }

    public function test_button_variants_and_link_rendering(): void
    {
        $primary = Blade::render('<x-button>Speichern</x-button>');
        $this->assertStringContainsString('bg-primary', $primary);
        $this->assertStringContainsString('type="submit"', $primary);
        $this->assertStringContainsString('min-h-10', $primary);
        $this->assertStringContainsString('x-bind:disabled="loading"', $primary);

        $this->assertStringContainsString('bg-danger', Blade::render('<x-button variant="danger">Löschen</x-button>'));
        $this->assertStringContainsString('min-h-12', Blade::render('<x-button size="lg">Ausgeben</x-button>'));

        $link = Blade::render('<x-button variant="secondary" href="/devices">Geräte</x-button>');
        $this->assertStringStartsWith('<a href="/devices"', trim($link));
    }

    public function test_panel_page_header_and_empty_state(): void
    {
        $panel = Blade::render('<x-panel title="Stammdaten">Inhalt</x-panel>');
        $this->assertStringContainsString('rounded-panel border border-border bg-surface', $panel);
        $this->assertStringContainsString('Stammdaten', $panel);

        $header = Blade::render('<x-page-header title="Geräte"><x-slot:actions><a href="#">Gerät anlegen</a></x-slot:actions></x-page-header>');
        $this->assertStringContainsString('<h1', $header);
        $this->assertStringContainsString('Gerät anlegen', $header);

        $empty = Blade::render('<x-empty-state title="Keine Geräte" text="Passen Sie die Filter an." />');
        $this->assertStringContainsString('Keine Geräte', $empty);
        $this->assertStringContainsString('Passen Sie die Filter an.', $empty);
    }

    public function test_layout_navigation_depends_on_role(): void
    {
        $monteur = User::factory()->create(['role' => UserRole::Monteur]);
        $html = $this->actingAs($monteur)->get(route('devices.index'))->assertOk()->getContent();

        $this->assertStringContainsString('aria-label="Hauptnavigation"', $html);
        $this->assertStringContainsString('aria-label="Mobilnavigation"', $html);
        $this->assertStringContainsString('bg-navy', $html);
        $this->assertStringContainsString('Meine Geräte', $html);
        $this->assertStringNotContainsString(route('warehouse'), $html);
        $this->assertStringNotContainsString(route('inspections.index'), $html);
        $this->assertStringContainsString('aria-current="page"', $html);

        $pruefer = User::factory()->create(['role' => UserRole::Pruefer]);
        $this->actingAs($pruefer)->get(route('dashboard'))
            ->assertSee(route('inspections.index'), false)
            ->assertSee(route('defects.index'), false)
            ->assertDontSee(route('loans.mine'), false);
    }

    public function test_monteur_dashboard_shows_recent_returned_loans(): void
    {
        $monteur = User::factory()->create(['role' => UserRole::Monteur]);
        $lager = User::factory()->create(['role' => UserRole::Lager]);
        $device = Device::factory()->create(['name' => 'Makita DDF485 Akku-Bohrschrauber']);
        $loans = app(LoanService::class);
        $loans->confirmReturn($loans->approve($loans->request($device, $monteur), $lager), $lager);

        $this->actingAs($monteur)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Zuletzt zurückgegeben')
            ->assertSee('Makita DDF485 Akku-Bohrschrauber')
            ->assertSee('Keine aktiven Ausleihen');
    }

    public function test_device_page_has_sticky_main_action_for_monteur(): void
    {
        $monteur = User::factory()->create(['role' => UserRole::Monteur]);
        $device = Device::factory()->create();

        $this->actingAs($monteur)->get(route('devices.show', $device))
            ->assertOk()
            ->assertSee('Ausleihe anfragen')
            ->assertSee('data-mobile-actions', false)
            ->assertSee('Aktionen');
    }

    public function test_no_external_fonts_and_no_legacy_classes_in_pages(): void
    {
        $pruefer = User::factory()->create(['role' => UserRole::Pruefer]);
        $device = Device::factory()->requiresInspection(today()->subDay())->create();
        $uris = [route('dashboard'), route('devices.index'), route('devices.show', $device), route('devices.create'),
            route('devices.edit', $device), route('inspections.index'), route('defects.index'), route('profile.edit')];

        foreach ($uris as $uri) {
            $response = $this->actingAs($pruefer)->get($uri);
            $this->assertSame(200, $response->getStatusCode(), $uri.' → '.$response->headers->get('Location'));
            $html = $response->getContent();

            foreach (['fonts.bunny.net', 'indigo-', 'gray-', 'font-mono', 'uppercase', '→', 'confirm('] as $legacy) {
                $this->assertStringNotContainsString($legacy, $html, "$legacy auf $uri");
            }
            // Tailwind-Standardpalette (z. B. violet-500) ist nicht erlaubt, nur Tokens wie violet-soft
            $this->assertDoesNotMatchRegularExpression('/(indigo|gray|slate|violet|blue|red|green)-\d{2,3}\b/', $html, $uri);
        }

        auth()->guard('web')->logout();
        $this->get(route('login'))->assertOk()->assertSee('Elektro Taunus')->assertDontSee('indigo-', false);
    }
}
