<?php

namespace App\Notifications;

use App\Models\Device;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * Tägliche Erinnerung an Prüftechnik/Admin: überfällige und bald fällige Prüfungen (DGUV V3).
 */
class InspectionReminder extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  Collection<int, Device>  $devices  nach Fälligkeit sortiert
     */
    public function __construct(public readonly Collection $devices) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $overdue = $this->devices->filter(fn (Device $device) => $device->next_inspection_due->lt(today()))->count();
        $count = $this->devices->count();

        $mail = (new MailMessage)
            ->subject("Prüffristen: {$count} ".($count === 1 ? 'Gerät' : 'Geräte').' fällig'.($overdue ? ", davon {$overdue} überfällig" : ''))
            ->greeting('Guten Tag '.$notifiable->name.',')
            ->line('folgende Geräte sind überfällig oder in den nächsten Tagen zur Prüfung fällig:');

        foreach ($this->devices as $device) {
            $state = $device->next_inspection_due->lt(today()) ? 'überfällig seit' : 'fällig am';
            $mail->line("**{$device->inventory_number}** {$device->name}, {$state} {$device->next_inspection_due->format('d.m.Y')}: [Gerät öffnen](".route('devices.show', $device).')');
        }

        return $mail
            ->action('Prüffristen anzeigen', route('inspections.index'))
            ->line('Bitte planen Sie die Prüfungen ein. Ausgeliehene Geräte vorher über das Lager zurückholen.')
            ->salutation('Ihre Werkzeugverwaltung');
    }
}
