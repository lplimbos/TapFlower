<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('tapflower:heartbeat')->everyMinute();

// Same-day alerts (low ratings, "tell the manager"): checked every minute, sent after a short grace period.
Schedule::command('tapflower:send-alerts')->everyMinute()->withoutOverlapping(10);

// Weekly report: checked hourly; each restaurant's report for last week goes out once, after
// Monday (or the first day of the restaurant's own weeks) at tapflower.report.send_time in the restaurant's time zone (late if the cron was down).
Schedule::command('tapflower:weekly-report --scheduled')->hourlyAt(5)->withoutOverlapping(30);
