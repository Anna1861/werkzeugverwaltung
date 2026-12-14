<?php

use Illuminate\Support\Facades\Schedule;

// Tägliche Erinnerung an fällige Prüfungen (Cron: `php artisan schedule:run` jede Minute, siehe docs/deployment.md)
Schedule::command('app:send-inspection-reminders')
    ->dailyAt('06:00')
    ->timezone('Europe/Berlin')
    ->withoutOverlapping();
