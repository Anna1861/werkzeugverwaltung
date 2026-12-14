<?php

namespace Tests\Feature;

use App\Console\Commands\SendInspectionReminders;
use App\Enums\DeviceStatus;
use App\Enums\UserRole;
use App\Models\Device;
use App\Models\User;
use App\Notifications\InspectionReminder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InspectionReminderTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, User>
     */
    private function users(): array
    {
        return collect(UserRole::cases())
            ->mapWithKeys(fn (UserRole $role) => [$role->value => User::factory()->create(['role' => $role])])
            ->all();
    }

    public function test_reminder_is_sent_to_pruefer_and_admin_only(): void
    {
        Notification::fake();
        $users = $this->users();

        $overdue = Device::factory()->requiresInspection(today()->subDays(5))->create();
        $soon = Device::factory()->requiresInspection(today()->addDays(SendInspectionReminders::DAYS_AHEAD))->create();
        $later = Device::factory()->requiresInspection(today()->addDays(SendInspectionReminders::DAYS_AHEAD + 1))->create();
        $retired = Device::factory()->requiresInspection(today()->subDay())->create();
        $retired->status = DeviceStatus::Ausgemustert;
        $retired->save();
        Device::factory()->create();

        $this->artisan('app:send-inspection-reminders')->assertSuccessful();

        foreach (['pruefer', 'admin'] as $role) {
            Notification::assertSentTo($users[$role], InspectionReminder::class, function (InspectionReminder $notification) use ($overdue, $soon) {
                return $notification->devices->pluck('id')->all() === [$overdue->id, $soon->id];
            });
        }

        Notification::assertNotSentTo([$users['monteur'], $users['lager']], InspectionReminder::class);
        Notification::assertCount(2);
    }

    public function test_no_mail_without_due_devices(): void
    {
        Notification::fake();
        $this->users();
        Device::factory()->requiresInspection(today()->addDays(60))->create();

        $this->artisan('app:send-inspection-reminders')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_mail_lists_devices_with_date_and_link_in_german(): void
    {
        $pruefer = User::factory()->create(['role' => UserRole::Pruefer, 'name' => 'Tim Gioh']);
        $device = Device::factory()->requiresInspection(today()->subDays(2))->create(['name' => 'Fluke 1664 FC Installationstester']);

        $notification = new InspectionReminder(collect([$device]));
        $this->assertInstanceOf(ShouldQueue::class, $notification);
        $this->assertSame(['mail'], $notification->via($pruefer));

        $mail = $notification->toMail($pruefer);
        $html = (string) $mail->render();

        $this->assertStringContainsString('Prüffristen', $mail->subject);
        $this->assertStringContainsString('überfällig', $mail->subject);
        $this->assertStringContainsString($device->inventory_number, $html);
        $this->assertStringContainsString('Fluke 1664 FC Installationstester', $html);
        $this->assertStringContainsString($device->next_inspection_due->format('d.m.Y'), $html);
        $this->assertStringContainsString(route('devices.show', $device), $html);
        $this->assertStringContainsString('Guten Tag Tim Gioh', $html);
    }

    public function test_command_is_scheduled_daily_at_six_berlin_time(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains($event->command ?? '', 'app:send-inspection-reminders'));

        $this->assertNotNull($event);
        $this->assertSame('0 6 * * *', $event->expression);
        $this->assertSame('Europe/Berlin', $event->timezone);
        $this->assertTrue($event->withoutOverlapping);
    }
}
