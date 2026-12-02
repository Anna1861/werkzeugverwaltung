<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Device;
use App\Models\User;
use App\Services\DefectService;
use App\Services\LoanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function user(UserRole $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_monteur_sees_own_loans_and_quick_search(): void
    {
        $monteur = $this->user(UserRole::Monteur);
        $device = Device::factory()->create(['name' => 'Fluke 117 Digitalmultimeter']);
        app(LoanService::class)->request($device, $monteur);

        $this->actingAs($monteur)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Meine Ausleihen')
            ->assertSee('Fluke 117 Digitalmultimeter')
            ->assertSee('name="search"', false)
            ->assertDontSee('Offene Anfragen')
            ->assertDontSee('Geräte nach Status');
    }

    public function test_lager_sees_request_and_return_counts(): void
    {
        $monteur = $this->user(UserRole::Monteur);
        $lager = $this->user(UserRole::Lager);
        $loans = app(LoanService::class);
        $loans->request(Device::factory()->create(), $monteur);
        $issued = $loans->approve($loans->request(Device::factory()->create(), $monteur), $lager);
        $loans->requestReturn($issued, $monteur);

        $this->actingAs($lager)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Offene Anfragen')
            ->assertSee('Rückgaben gemeldet')
            ->assertSee(route('warehouse'), false)
            ->assertDontSee('Meine Ausleihen')
            ->assertDontSee('Geräte nach Status');
    }

    public function test_pruefer_sees_statistics_with_filter_links(): void
    {
        $pruefer = $this->user(UserRole::Pruefer);
        $monteur = $this->user(UserRole::Monteur);
        $lager = $this->user(UserRole::Lager);

        Device::factory()->requiresInspection(today()->subDay())->create();
        $popular = Device::factory()->create(['name' => 'Hilti TE 30-AVR Kombihammer']);
        $loans = app(LoanService::class);
        $loan = $loans->approve($loans->request($popular, $monteur), $lager);
        $loans->confirmReturn($loan, $lager);
        app(DefectService::class)->report(Device::factory()->create(), $monteur, 'Kabel beschädigt');

        $this->actingAs($pruefer)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Geräte nach Status')
            ->assertSee('Prüfungen überfällig')
            ->assertSee('Defekte: Offen')
            ->assertSee('Geräte je Kategorie')
            ->assertSee('Top 5 meistausgeliehene Geräte')
            ->assertSee('Hilti TE 30-AVR Kombihammer')
            ->assertSee(route('devices.index', ['status' => 'defekt']), false)
            ->assertSee(route('inspections.index', ['tab' => 'ueberfaellig']), false)
            ->assertSee(route('defects.index', ['status' => 'offen']), false)
            ->assertDontSee('Meine Ausleihen');
    }

    public function test_admin_sees_warehouse_and_statistics(): void
    {
        $this->actingAs($this->user(UserRole::Admin))->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Offene Anfragen')
            ->assertSee('Geräte nach Status');
    }
}
