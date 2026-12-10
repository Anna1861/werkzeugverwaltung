<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Device;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DeviceCrudTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(UserRole $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'inventory_number' => 'ET-9001',
            'name' => 'Fluke 117 Digitalmultimeter',
            'category_id' => Category::factory()->create()->id,
            'manufacturer' => 'Fluke',
            'requires_inspection' => '1',
            'inspection_interval_months' => 12,
            'next_inspection_due' => now()->addMonths(6)->toDateString(),
        ], $overrides);
    }

    public function test_monteur_can_view_index_but_not_create(): void
    {
        $monteur = $this->userWithRole(UserRole::Monteur);
        $device = Device::factory()->create();

        $this->actingAs($monteur)->get(route('devices.index'))
            ->assertOk()
            ->assertSee($device->inventory_number)
            ->assertDontSee('Gerät anlegen');

        $this->actingAs($monteur)->get(route('devices.show', $device))
            ->assertOk()
            ->assertDontSee('Gerät bearbeiten');

        $this->actingAs($monteur)->get(route('devices.create'))->assertForbidden();
        $this->actingAs($monteur)->post(route('devices.store'), $this->validPayload())->assertForbidden();
        $this->assertDatabaseMissing('devices', ['inventory_number' => 'ET-9001']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('devices.index'))->assertRedirect(route('login'));
    }

    public function test_pruefer_can_create_update_and_delete_device(): void
    {
        $pruefer = $this->userWithRole(UserRole::Pruefer);

        $this->actingAs($pruefer)->get(route('devices.create'))->assertOk();

        $response = $this->actingAs($pruefer)->post(route('devices.store'), $this->validPayload());
        $device = Device::where('inventory_number', 'ET-9001')->firstOrFail();
        $response->assertRedirect(route('devices.show', $device))->assertSessionHas('success');
        $this->assertSame('verfuegbar', $device->status->value);
        $this->assertNotNull($device->qr_token);

        $this->actingAs($pruefer)->put(route('devices.update', $device), $this->validPayload([
            'name' => 'Fluke 117 (neu)',
            'requires_inspection' => '0',
        ]))->assertRedirect(route('devices.show', $device));

        $device->refresh();
        $this->assertSame('Fluke 117 (neu)', $device->name);
        $this->assertFalse($device->requires_inspection);
        $this->assertNull($device->next_inspection_due);

        $this->actingAs($pruefer)->delete(route('devices.destroy', $device))
            ->assertRedirect(route('devices.index'));
        $this->assertSoftDeleted($device);
    }

    public function test_status_cannot_be_set_via_form(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);

        $this->actingAs($admin)->post(route('devices.store'), $this->validPayload(['status' => 'defekt']));

        $this->assertSame('verfuegbar', Device::firstOrFail()->status->value);
    }

    public function test_inspection_fields_required_when_requires_inspection(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);

        $this->actingAs($admin)->post(route('devices.store'), $this->validPayload([
            'inspection_interval_months' => null,
            'next_inspection_due' => null,
        ]))->assertSessionHasErrors(['inspection_interval_months', 'next_inspection_due']);
    }

    public function test_inventory_number_must_be_unique(): void
    {
        $pruefer = $this->userWithRole(UserRole::Pruefer);
        $existing = Device::factory()->create(['inventory_number' => 'ET-9001']);

        $this->actingAs($pruefer)->post(route('devices.store'), $this->validPayload())
            ->assertSessionHasErrors('inventory_number');

        // Beim Update darf die eigene Nummer beibehalten werden.
        $this->actingAs($pruefer)->put(route('devices.update', $existing), $this->validPayload())
            ->assertSessionHasNoErrors();
    }

    public function test_search_and_filters_narrow_results(): void
    {
        $user = $this->userWithRole(UserRole::Lager);
        $fluke = Device::factory()->create([
            'inventory_number' => 'ET-1001', 'name' => 'Fluke 117 Digitalmultimeter', 'manufacturer' => 'Fluke',
            'category_id' => Category::factory()->create(['name' => 'Messgeräte'])->id,
        ]);
        $hilti = Device::factory()->create([
            'inventory_number' => 'ET-1002', 'name' => 'Hilti TE 30 Kombihammer', 'manufacturer' => 'Hilti',
            'category_id' => Category::factory()->create(['name' => 'Elektrowerkzeuge'])->id,
        ]);

        $this->actingAs($user)->get(route('devices.index', ['search' => 'fluke']))
            ->assertOk()
            ->assertSee('ET-1001')
            ->assertDontSee('ET-1002');

        $this->actingAs($user)->get(route('devices.index', ['category' => $hilti->category_id]))
            ->assertSee('ET-1002')
            ->assertDontSee('ET-1001');

        $hilti->forceFill(['status' => 'defekt'])->save();
        $this->actingAs($user)->get(route('devices.index', ['status' => 'defekt']))
            ->assertSee('ET-1002')
            ->assertDontSee('ET-1001');
    }

    public function test_device_with_active_loan_cannot_be_deleted(): void
    {
        $pruefer = $this->userWithRole(UserRole::Pruefer);
        $device = Device::factory()->create();
        Loan::factory()->for($device)->create(['status' => LoanStatus::Ausgegeben]);

        $this->actingAs($pruefer)->delete(route('devices.destroy', $device))->assertForbidden();
        $this->assertNotSoftDeleted($device);
    }

    public function test_role_middleware_blocks_other_roles(): void
    {
        Route::middleware(['web', 'auth', 'role:pruefer,admin'])
            ->get('/_test/role', fn () => 'ok');

        $this->actingAs($this->userWithRole(UserRole::Monteur))->get('/_test/role')->assertForbidden();
        $this->actingAs($this->userWithRole(UserRole::Admin))->get('/_test/role')->assertOk();
    }
}
