<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('stock:month-end-report')
    ->dailyAt('23:55')
    ->when(fn () => now()->isLastOfMonth());

// Phase 4: daily backup (keep last 7) + notification checks.
// Server needs one cron line: * * * * * php artisan schedule:run
Schedule::command('backup:daily')->dailyAt('02:00');
Schedule::command('notifications:check')->dailyAt('08:00');
