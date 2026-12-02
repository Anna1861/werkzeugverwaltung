<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InspectionStateTest extends TestCase
{
    use RefreshDatabase;

    public function test_inspection_state_thresholds(): void
    {
        $this->assertNull(Device::factory()->make()->inspectionState());
        $this->assertSame('overdue', Device::factory()->requiresInspection(today()->subDay())->make()->inspectionState());
        $this->assertSame('due_soon', Device::factory()->requiresInspection(today())->make()->inspectionState());
        $this->assertSame('due_soon', Device::factory()->requiresInspection(today()->addDays(30))->make()->inspectionState());
        $this->assertSame('ok', Device::factory()->requiresInspection(today()->addDays(31))->make()->inspectionState());
    }

    public function test_index_and_show_mark_due_dates(): void
    {
        $user = User::factory()->create(['role' => UserRole::Monteur]);
        $overdue = Device::factory()->requiresInspection(today()->subDays(3))->create();
        Device::factory()->requiresInspection(today()->addDays(10))->create();

        $this->actingAs($user)->get(route('devices.index'))
            ->assertOk()
            ->assertSee('überfällig')
            ->assertSee('bald fällig')
            ->assertSee(today()->subDays(3)->format('d.m.Y'));

        $this->actingAs($user)->get(route('devices.show', $overdue))
            ->assertOk()
            ->assertSee('text-red-700', false);
    }

    public function test_german_locale_is_active(): void
    {
        $this->assertSame('de', app()->getLocale());
        $this->assertSame('Europe/Berlin', config('app.timezone'));
        $this->assertSame('Passwort vergessen?', __('Forgot your password?'));
    }
}
