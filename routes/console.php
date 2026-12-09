<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Encrypted database backup. The host scheduler must run `php artisan schedule:run`
// every minute (cron on Linux, Task Scheduler on Windows) for this to fire.
Schedule::command('barangay:backup')
    ->dailyAt('01:00')
    ->withoutOverlapping();

// RA 10173 retention schedule. Runs a dry run unless --force, so the scheduled
// run is the enforcing one; disable with PRIVACY_AUTOMATED_PURGE=false.
Schedule::command('barangay:privacy:purge --force')
    ->monthlyOn(1, '02:30')
    ->withoutOverlapping()
    ->when(fn () => config('privacy.automated_purge'));
