<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduled tasks — Cauce (spec §3/§5.6/§5.9/§5.10)
|--------------------------------------------------------------------------
| Driven by a single cron entry on Hostinger:
|   * * * * * cd /path && php artisan schedule:run >> /dev/null 2>&1
|
| No permanent queue worker: the database queue is drained in short,
| non-overlapping bursts, so the whole system runs on one minute-ly cron.
| Validate the cadence + PHP execution limits on the target plan first
| (roadmap Phase 0 spike).
*/

// Deadline detection → upcoming / overdue notifications.
Schedule::command('cauce:scan-deadlines')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

// Escalation rules.
Schedule::command('cauce:process-escalations')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->runInBackground();

// Drain the database queue (email + web-push) in bounded bursts.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3 --no-interaction')
    ->everyMinute()
    ->withoutOverlapping();

// Retry recently failed queued jobs once an hour.
Schedule::command('queue:retry all')->hourly()->withoutOverlapping();
