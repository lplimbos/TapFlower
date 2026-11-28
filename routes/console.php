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
