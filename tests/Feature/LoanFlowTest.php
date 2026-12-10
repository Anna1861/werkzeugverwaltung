<?php

namespace Tests\Feature;

use App\Enums\DefectStatus;
use App\Enums\DeviceStatus;
use App\Enums\LoanStatus;
use App\Enums\UserRole;
use App\Exceptions\LoanException;
use App\Models\DefectReport;
use App\Models\Device;
use App\Models\Loan;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $monteur;

    private User $lager;

    private Device $device;

    protected function setUp(): void
    {
        parent::setUp();

        $this->monteur = User::factory()->create(['role' => UserRole::Monteur]);
        $this->lager = User::factory()->create(['role' => UserRole::Lager]);
        $this->device = Device::factory()->create();
    }

    private function requestLoan(?User $user = null): Loan
    {
        $this->actingAs($user ?? $this->monteur)
            ->post(route('loans.store', $this->device), ['purpose' => 'Baustelle Bad Homburg'])
            ->assertSessionHasNoErrors();

        return Loan::latest('id')->firstOrFail();
    }

    public function test_complete_loan_flow(): void
    {
        // 1. Monteur fragt an
        $loan = $this->requestLoan();
        $this->assertSame(LoanStatus::Angefragt, $loan->status);
        $this->assertSame('Baustelle Bad Homburg', $loan->purpose);
        $this->assertSame(DeviceStatus::Verfuegbar, $this->device->fresh()->status);

        $this->actingAs($this->lager)->get(route('warehouse'))
            ->assertOk()
            ->assertSee($this->device->inventory_number)
            ->assertSee('Ausgeben');

        // 2. Lager gibt aus
        $this->actingAs($this->lager)->post(route('loans.approve', $loan))->assertSessionHas('success');
        $loan->refresh();
        $this->assertSame(LoanStatus::Ausgegeben, $loan->status);
        $this->assertTrue($loan->issuer->is($this->lager));
        $this->assertNotNull($loan->issued_at);
        $this->assertSame(DeviceStatus::Ausgeliehen, $this->device->fresh()->status);

        $this->actingAs($this->monteur)->get(route('loans.mine'))
            ->assertOk()
            ->assertSee($this->device->inventory_number)
            ->assertSee('Rückgabe melden');

        // 3. Monteur meldet Rückgabe
        $this->actingAs($this->monteur)->post(route('loans.request-return', $loan))->assertSessionHas('success');
        $this->assertNotNull($loan->fresh()->return_requested_at);

        // 4. Lager nimmt zurück
        $this->actingAs($this->lager)
            ->post(route('loans.confirm-return', $loan), ['return_notes' => 'Vollständig'])
            ->assertSessionHas('success');

        $loan->refresh();
        $this->assertSame(LoanStatus::Zurueckgegeben, $loan->status);
        $this->assertTrue($loan->receiver->is($this->lager));
        $this->assertSame('Vollständig', $loan->return_notes);
        $this->assertSame(DeviceStatus::Verfuegbar, $this->device->fresh()->status);
        $this->assertNull($this->device->fresh()->activeLoan);
    }

    public function test_lager_can_issue_from_device_page_but_monteur_cannot(): void
    {
        $loan = $this->requestLoan();

        $this->actingAs($this->lager)->get(route('devices.show', $this->device))
            ->assertOk()
            ->assertSee('Ausgeben')
            ->assertSee(route('loans.approve', $loan), false)
            ->assertSee(route('loans.reject', $loan), false)
            ->assertSee('Ausleihen erfolgt durch Monteure.');

        $this->actingAs($this->monteur)->get(route('devices.show', $this->device))
            ->assertOk()
            ->assertDontSee('Ausgeben')
            ->assertDontSee(route('loans.approve', $loan), false)
            ->assertDontSee(route('loans.reject', $loan), false)
            ->assertDontSee('Ausleihen erfolgt durch Monteure.');

        $this->actingAs($this->lager)
            ->from(route('devices.show', $this->device))
            ->post(route('loans.approve', $loan))
            ->assertRedirect(route('devices.show', $this->device));
        $this->assertSame(LoanStatus::Ausgegeben, $loan->fresh()->status);

        $this->actingAs($this->lager)->get(route('devices.show', $this->device))
            ->assertSee(route('loans.confirm-return', $loan), false)
            ->assertSee('Rücknahme bestätigen');
    }

    public function test_device_page_without_open_loan_links_lager_to_warehouse(): void
    {
        $pruefer = User::factory()->create(['role' => UserRole::Pruefer]);

        $this->actingAs($this->lager)->get(route('devices.show', $this->device))
            ->assertOk()
            ->assertSee('Zur Lager-Seite');

        $this->actingAs($pruefer)->get(route('devices.show', $this->device))
            ->assertOk()
            ->assertSee('Ausleihen erfolgt durch Monteure.')
            ->assertDontSee('Zur Lager-Seite')
            ->assertDontSee('Ausleihe anfragen');
    }

    public function test_rejected_request_frees_device(): void
    {
        $loan = $this->requestLoan();

        $this->actingAs($this->lager)->post(route('loans.reject', $loan))->assertSessionHas('success');

        $this->assertSame(LoanStatus::Abgelehnt, $loan->fresh()->status);
        $this->assertSame(DeviceStatus::Verfuegbar, $this->device->fresh()->status);

        // Gerät kann erneut angefragt werden
        $this->requestLoan();
        $this->assertSame(2, $this->device->loans()->count());
    }

    public function test_duplicate_request_is_rejected_with_error(): void
    {
        $this->requestLoan();
        $other = User::factory()->create(['role' => UserRole::Monteur]);

        $this->actingAs($other)
            ->post(route('loans.store', $this->device))
            ->assertSessionHas('error');

        $this->assertSame(1, $this->device->loans()->count());
    }

    public function test_service_throws_on_invalid_transitions(): void
    {
        $service = app(LoanService::class);
        $loan = $service->request($this->device, $this->monteur);

        $this->expectException(LoanException::class);
        $service->confirmReturn($loan, $this->lager); // noch nicht ausgegeben
    }

    public function test_unavailable_device_cannot_be_requested(): void
    {
        $this->device->forceFill(['status' => DeviceStatus::Defekt])->save();

        $this->actingAs($this->monteur)
            ->post(route('loans.store', $this->device))
            ->assertSessionHas('error');

        $this->assertSame(0, Loan::count());
    }

    public function test_monteur_cannot_approve_or_open_warehouse(): void
    {
        $loan = $this->requestLoan();

        $this->actingAs($this->monteur)->post(route('loans.approve', $loan))->assertForbidden();
        $this->actingAs($this->monteur)->get(route('warehouse'))->assertForbidden();
        $this->assertSame(LoanStatus::Angefragt, $loan->fresh()->status);
    }

    public function test_lager_cannot_request_loan(): void
    {
        $this->actingAs($this->lager)->post(route('loans.store', $this->device))->assertForbidden();
    }

    public function test_other_monteur_cannot_request_return(): void
    {
        $loan = $this->requestLoan();
        app(LoanService::class)->approve($loan, $this->lager);
        $other = User::factory()->create(['role' => UserRole::Monteur]);

        $this->actingAs($other)->post(route('loans.request-return', $loan))->assertForbidden();
        $this->assertNull($loan->fresh()->return_requested_at);
    }

    public function test_defective_return_marks_device_and_creates_report(): void
    {
        $loan = $this->requestLoan();
        app(LoanService::class)->approve($loan, $this->lager);

        $this->actingAs($this->lager)
            ->post(route('loans.confirm-return', $loan), ['defective' => '1', 'return_notes' => ''])
            ->assertSessionHasErrors('return_notes');

        $this->actingAs($this->lager)
            ->post(route('loans.confirm-return', $loan), ['defective' => '1', 'return_notes' => 'Display gebrochen'])
            ->assertSessionHas('success');

        $this->assertSame(DeviceStatus::Defekt, $this->device->fresh()->status);
        $report = DefectReport::sole();
        $this->assertSame('Display gebrochen', $report->description);
        $this->assertSame(DefectStatus::Offen, $report->status);
        $this->assertTrue($report->reporter->is($this->lager));
        $this->assertTrue($report->device->is($this->device));
    }

    public function test_return_with_existing_open_defect_keeps_device_defective(): void
    {
        $loan = $this->requestLoan();
        app(LoanService::class)->approve($loan, $this->lager);
        DefectReport::factory()->for($this->device)->create(['status' => DefectStatus::Offen]);

        app(LoanService::class)->confirmReturn($loan, $this->lager);

        $this->assertSame(DeviceStatus::Defekt, $this->device->fresh()->status);
    }

    public function test_warehouse_lists_return_requests_first_and_warns_on_overdue_inspection(): void
    {
        $service = app(LoanService::class);

        $first = $service->approve($service->request($this->device, $this->monteur), $this->lager);
        $overdueDevice = Device::factory()->requiresInspection(today()->subDays(5))->create();
        $second = $service->approve($service->request($overdueDevice, $this->monteur), $this->lager);
        $service->requestReturn($second, $this->monteur);

        $this->actingAs($this->lager)->get(route('warehouse'))
            ->assertOk()
            ->assertSeeInOrder([$overdueDevice->inventory_number, $this->device->inventory_number])
            ->assertSee('Prüffrist seit');
    }
}
