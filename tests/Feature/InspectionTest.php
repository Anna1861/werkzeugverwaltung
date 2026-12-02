<?php

namespace Tests\Feature;

use App\Enums\DefectStatus;
use App\Enums\DeviceStatus;
use App\Enums\InspectionResult;
use App\Enums\UserRole;
use App\Exceptions\InspectionException;
use App\Models\DefectReport;
use App\Models\Device;
use App\Models\Inspection;
use App\Models\User;
use App\Services\InspectionService;
use App\Services\LoanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InspectionTest extends TestCase
{
    use RefreshDatabase;

    private User $pruefer;

    private Device $device;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pruefer = User::factory()->create(['role' => UserRole::Pruefer]);
        $this->device = Device::factory()->requiresInspection(today()->subDays(10), 12)->create();
    }

    public function test_passed_inspection_sets_next_due_date(): void
    {
        $this->actingAs($this->pruefer)
            ->post(route('inspections.store', $this->device), [
                'inspected_at' => '2026-11-30',
                'result' => 'bestanden',
                'notes' => 'ohne Befund',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $inspection = Inspection::sole();
        $this->assertSame(InspectionResult::Bestanden, $inspection->result);
        $this->assertTrue($inspection->inspector->is($this->pruefer));
        $this->assertSame('2027-11-30', $this->device->fresh()->next_inspection_due->toDateString());
        $this->assertTrue($this->device->fresh()->latestInspection->is($inspection));
        $this->assertSame(0, DefectReport::count());
    }

    public function test_failed_inspection_creates_defect_report(): void
    {
        $this->actingAs($this->pruefer)
            ->post(route('inspections.store', $this->device), [
                'inspected_at' => today()->toDateString(),
                'result' => 'nicht_bestanden',
                'notes' => 'Isolationswiderstand zu gering',
            ])
            ->assertSessionHas('success');

        $device = $this->device->fresh();
        $this->assertSame(DeviceStatus::Defekt, $device->status);
        $this->assertSame(today()->subDays(10)->toDateString(), $device->next_inspection_due->toDateString(), 'Frist bleibt unverändert');

        $report = DefectReport::sole();
        $this->assertSame('Prüfung nicht bestanden: Isolationswiderstand zu gering', $report->description);
        $this->assertSame(DefectStatus::Offen, $report->status);
        $this->assertTrue($report->reporter->is($this->pruefer));
    }

    public function test_failed_inspection_requires_notes(): void
    {
        $this->actingAs($this->pruefer)
            ->post(route('inspections.store', $this->device), [
                'inspected_at' => today()->toDateString(),
                'result' => 'nicht_bestanden',
            ])
            ->assertSessionHasErrorsIn('inspection', 'notes');
    }

    public function test_inspection_date_must_not_be_in_future(): void
    {
        $this->actingAs($this->pruefer)
            ->post(route('inspections.store', $this->device), [
                'inspected_at' => today()->addDay()->toDateString(),
                'result' => 'bestanden',
            ])
            ->assertSessionHasErrorsIn('inspection', 'inspected_at');
    }

    public function test_loaned_device_cannot_be_inspected(): void
    {
        $monteur = User::factory()->create(['role' => UserRole::Monteur]);
        $lager = User::factory()->create(['role' => UserRole::Lager]);
        $loans = app(LoanService::class);
        $loans->approve($loans->request($this->device, $monteur), $lager);

        $this->actingAs($this->pruefer)
            ->post(route('inspections.store', $this->device), [
                'inspected_at' => today()->toDateString(),
                'result' => 'bestanden',
            ])
            ->assertSessionHas('error');

        $this->assertSame(0, Inspection::count());

        $this->expectException(InspectionException::class);
        app(InspectionService::class)->record($this->device, $this->pruefer, today(), InspectionResult::Bestanden);
    }

    public function test_device_without_inspection_requirement_is_rejected(): void
    {
        $device = Device::factory()->create();

        $this->expectException(InspectionException::class);
        app(InspectionService::class)->record($device, $this->pruefer, today(), InspectionResult::Bestanden);
    }

    public function test_monteur_and_lager_cannot_record_inspection_or_see_list(): void
    {
        foreach ([UserRole::Monteur, UserRole::Lager] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->post(route('inspections.store', $this->device), [
                    'inspected_at' => today()->toDateString(),
                    'result' => 'bestanden',
                ])
                ->assertForbidden();

            $this->actingAs($user)->get(route('inspections.index'))->assertForbidden();
        }

        $this->assertSame(0, Inspection::count());
    }

    public function test_inspection_list_tabs(): void
    {
        $soon = Device::factory()->requiresInspection(today()->addDays(20))->create();
        $later = Device::factory()->requiresInspection(today()->addDays(200))->create();
        $retired = Device::factory()->requiresInspection(today()->subDays(3))->create();
        $retired->forceFill(['status' => DeviceStatus::Ausgemustert])->save();

        $this->actingAs($this->pruefer)->get(route('inspections.index'))
            ->assertOk()
            ->assertSee($this->device->inventory_number)
            ->assertDontSee($soon->inventory_number)
            ->assertDontSee($retired->inventory_number);

        $this->actingAs($this->pruefer)->get(route('inspections.index', ['tab' => 'bald']))
            ->assertSee($soon->inventory_number)
            ->assertDontSee($later->inventory_number);

        $this->actingAs($this->pruefer)->get(route('inspections.index', ['tab' => 'alle']))
            ->assertSeeInOrder([$this->device->inventory_number, $soon->inventory_number, $later->inventory_number]);
    }

    public function test_device_page_shows_form_for_pruefer_only(): void
    {
        $this->actingAs($this->pruefer)->get(route('devices.show', $this->device))
            ->assertOk()
            ->assertSee('Prüfung speichern')
            ->assertSee('Prüfhistorie');

        $monteur = User::factory()->create(['role' => UserRole::Monteur]);
        $this->actingAs($monteur)->get(route('devices.show', $this->device))
            ->assertOk()
            ->assertDontSee('Prüfung speichern')
            ->assertSee('Prüfhistorie');
    }
}
