<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Every one of these commands existed without ever being scheduled, so none
// of the recurring work actually happened. withoutOverlapping keeps a long
// run from stacking on the next tick.

// The poll interval is per connection; the scheduler's floor is a minute, so
// it runs every minute and each connection's own cadence is honoured by the
// poller skipping ids it has already pulled.
Schedule::command('crapi:poll')->everyMinute()->withoutOverlapping();

// Numbers whose term has elapsed go back to the pool, so they can be re-let.
Schedule::command('billing:auto-unassign')->hourly()->withoutOverlapping();

// Only fully-elapsed cycles are billed, so a daily pass picks up yesterday's.
Schedule::command('billing:generate-notes')->dailyAt('00:30')->withoutOverlapping();

// Partitions must exist before the SMS that land in them.
Schedule::command('sms:create-partitions')->dailyAt('02:00')->withoutOverlapping();

// Housekeeping: drop old SMS partitions and prune the activity log.
Schedule::command('sms:archive')->weeklyOn(0, '03:00')->withoutOverlapping();
Schedule::command('activity:prune')->weeklyOn(0, '03:30')->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
