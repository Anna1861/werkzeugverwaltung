<?php

namespace App\Console\Commands;

use App\Enums\DeviceStatus;
use App\Enums\UserRole;
use App\Models\Device;
use App\Models\User;
use App\Notifications\InspectionReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendInspectionReminders extends Command
{
    /**
     * Vorlauf in Tagen: Geräte, die bis heute + DAYS_AHEAD fällig sind (inkl. überfällige).
     */
    public const DAYS_AHEAD = 14;

    protected $signature = 'app:send-inspection-reminders';

    protected $description = 'Prüftechnik und Admins per Mail an überfällige und bald fällige Prüfungen erinnern';

    public function handle(): int
    {
        $devices = Device::query()
            ->where('requires_inspection', true)
            ->where('status', '!=', DeviceStatus::Ausgemustert)
            ->whereNotNull('next_inspection_due')
            ->whereDate('next_inspection_due', '<=', today()->addDays(self::DAYS_AHEAD))
            ->orderBy('next_inspection_due')
            ->orderBy('inventory_number')
            ->get();

        if ($devices->isEmpty()) {
            $this->components->info('Keine fälligen Prüfungen, keine Mail versendet.');

            return self::SUCCESS;
        }

        $recipients = User::whereIn('role', [UserRole::Pruefer, UserRole::Admin])->get();

        Notification::send($recipients, new InspectionReminder($devices));

        $this->components->info("Erinnerung zu {$devices->count()} Geräten an {$recipients->count()} Empfänger versendet.");

        return self::SUCCESS;
    }
}
