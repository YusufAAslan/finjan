<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Shared hosting has no process supervisor: Cron runs schedule:run every minute
// and this bounded worker drains the database queue, then exits.
// --timeout must stay below queue.connections.database.retry_after, and the
// overlap lock (minutes) must outlive --max-time + --timeout; the 1440-minute
// default would stall the queue for a day if the host kills a worker.
// Housekeeping: drop abandoned visitor carts once a day (members' carts are kept).
Schedule::command('shop:prune-carts')->dailyAt('03:30');

Schedule::command('queue:work database --stop-when-empty --max-time=50 --timeout=30 --tries=3 --backoff=10')
    ->everyMinute()
    ->withoutOverlapping(5);
