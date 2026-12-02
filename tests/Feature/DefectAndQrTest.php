<?php

namespace Tests\Feature;

use App\Enums\DefectStatus;
use App\Enums\DeviceStatus;
use App\Enums\UserRole;
use App\Models\DefectReport;
use App\Models\Device;
use App\Models\User;
use App\Services\DefectService;
use App\Services\LoanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DefectAndQrTest extends TestCase
{
    use RefreshDatabase;

    private User $monteur;

    private User $lager;

    private User $pruefer;

    private Device $device;

    protected function setUp(): void
    {
        parent::setUp();

        $this->monteur = User::factory()->create(['role' => UserRole::Monteur]);
        $this->lager = User::factory()->create(['role' => UserRole::Lager]);
        $this->pruefer = User::factory()->create(['role' => UserRole::Pruefer]);
        $this->device = Device::factory()->create();
    }

    public function test_reporting_defect_on_available_device_marks_it_defective(): void
    {
        $this->actingAs($this->lager)
            ->post(route('defects.store', $this->device), ['description' => 'Messleitung gebrochen'])
            ->assertSessionHas('success');

        $report = DefectReport::sole();
        $this->assertSame(DefectStatus::Offen, $report->status);
        $this->assertTrue($report->reporter->is($this->lager));
        $this->assertSame(DeviceStatus::Defekt, $this->device->fresh()->status);
    }

    public function test_reporting_defect_on_loaned_device_keeps_status_until_return(): void
    {
        $loans = app(LoanService::class);
        $loan = $loans->approve($loans->request($this->device, $this->monteur), $this->lager);

        $this->actingAs($this->monteur)
            ->post(route('defects.store', $this->device), ['description' => 'Akku hält nicht mehr'])
            ->assertSessionHas('success');

        $this->assertSame(DeviceStatus::Ausgeliehen, $this->device->fresh()->status);

        $loans->confirmReturn($loan->fresh(), $this->lager);

        $this->assertSame(DeviceStatus::Defekt, $this->device->fresh()->status);
    }

    public function test_description_is_required(): void
    {
        $this->actingAs($this->monteur)
            ->post(route('defects.store', $this->device), ['description' => ''])
            ->assertSessionHasErrorsIn('defect', 'description');

        $this->assertSame(0, DefectReport::count());
    }

    public function test_resolving_last_open_defect_makes_device_available(): void
    {
        $service = app(DefectService::class);
        $first = $service->report($this->device, $this->monteur, 'Display defekt');
        $second = $service->report($this->device, $this->monteur, 'Gehäuse gerissen');

        $this->actingAs($this->pruefer)
            ->patch(route('defects.update-status', $first), ['status' => 'erledigt'])
            ->assertSessionHas('success');

        $first->refresh();
        $this->assertSame(DefectStatus::Erledigt, $first->status);
        $this->assertTrue($first->resolver->is($this->pruefer));
        $this->assertNotNull($first->resolved_at);
        $this->assertSame(DeviceStatus::Defekt, $this->device->fresh()->status, 'Weitere offene Meldung');

        $this->actingAs($this->pruefer)
            ->patch(route('defects.update-status', $second), ['status' => 'erledigt']);

        $this->assertSame(DeviceStatus::Verfuegbar, $this->device->fresh()->status);
    }

    public function test_reopening_defect_marks_device_defective_again(): void
    {
        $service = app(DefectService::class);
        $report = $service->report($this->device, $this->monteur, 'Display defekt');
        $service->updateStatus($report, DefectStatus::Erledigt, $this->pruefer);

        $service->updateStatus($report->fresh(), DefectStatus::Offen, $this->pruefer);

        $this->assertNull($report->fresh()->resolved_at);
        $this->assertSame(DeviceStatus::Defekt, $this->device->fresh()->status);
    }

    public function test_monteur_and_lager_cannot_change_defect_status(): void
    {
        $report = app(DefectService::class)->report($this->device, $this->monteur, 'Display defekt');

        foreach ([$this->monteur, $this->lager] as $user) {
            $this->actingAs($user)
                ->patch(route('defects.update-status', $report), ['status' => 'erledigt'])
                ->assertForbidden();
        }

        $this->actingAs($this->monteur)->get(route('defects.index'))->assertForbidden();
        $this->assertSame(DefectStatus::Offen, $report->fresh()->status);
    }

    public function test_defects_page_filters_by_status(): void
    {
        $service = app(DefectService::class);
        $service->report($this->device, $this->monteur, 'Offener Defekt XY');
        $done = $service->report(Device::factory()->create(), $this->monteur, 'Erledigter Defekt AB');
        $service->updateStatus($done, DefectStatus::Erledigt, $this->pruefer);

        $this->actingAs($this->pruefer)->get(route('defects.index'))
            ->assertOk()
            ->assertSeeInOrder(['Offener Defekt XY', 'Erledigter Defekt AB']);

        $this->actingAs($this->pruefer)->get(route('defects.index', ['status' => 'erledigt']))
            ->assertOk()
            ->assertSee('Erledigter Defekt AB')
            ->assertDontSee('Offener Defekt XY');
    }

    public function test_qr_link_redirects_to_device(): void
    {
        $url = route('qr.show', $this->device->qr_token);

        $this->actingAs($this->monteur)->get($url)
            ->assertRedirect(route('devices.show', $this->device));
    }

    public function test_qr_link_for_guest_returns_to_device_after_login(): void
    {
        $url = route('qr.show', $this->device->qr_token);

        $this->get($url)->assertRedirect(route('login'));

        $this->post(route('login'), ['email' => $this->monteur->email, 'password' => 'password'])
            ->assertRedirect($url);
    }

    public function test_invalid_qr_token_returns_404(): void
    {
        $this->actingAs($this->monteur)->get(route('qr.show', (string) Str::uuid()))->assertNotFound();
        $this->actingAs($this->monteur)->get('/g/kein-gueltiger-token')->assertNotFound();
    }

    public function test_device_page_shows_qr_code_and_defect_form(): void
    {
        $this->actingAs($this->monteur)->get(route('devices.show', $this->device))
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertSee('Defekt melden');
    }

    public function test_label_print_view_only_for_pruefer_and_admin(): void
    {
        $other = Device::factory()->create();

        $this->actingAs($this->pruefer)->get(route('devices.labels', ['ids' => [$this->device->id]]))
            ->assertOk()
            ->assertSee($this->device->inventory_number)
            ->assertDontSee($other->inventory_number)
            ->assertSee('<svg', false)
            ->assertSee('@media print', false);

        $this->actingAs($this->monteur)->get(route('devices.labels'))->assertForbidden();
        $this->actingAs($this->lager)->get(route('devices.labels'))->assertForbidden();
    }
}
