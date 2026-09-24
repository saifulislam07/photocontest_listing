<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled maintenance (plan §9.3)
|--------------------------------------------------------------------------
*/

// Drain the Redis telemetry buffer into bulk INSERTs. No-op unless
// TELEMETRY_BUFFER_DRIVER=redis.
Schedule::command('telemetry:flush')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

// Enforce log retention so the log tables cannot grow without bound.
Schedule::command('telemetry:prune')
    ->dailyAt('03:30')
    ->withoutOverlapping()
    ->runInBackground();

// Pull new contests from external listing sites (config/contest_import.php)
// into the admin list as pending. Once a day, at a quiet hour, on one server.
Schedule::command('contests:import')
    ->dailyAt(config('contest_import.schedule_at'))
    ->withoutOverlapping()
    ->onOneServer()
    ->runInBackground();
