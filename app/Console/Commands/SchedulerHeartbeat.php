<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SchedulerHeartbeat extends Command
{
    protected $signature = 'tapflower:heartbeat';
    protected $description = 'Append a heartbeat line proving the cron-driven scheduler is running';

    public function handle(): int
    {
        $line = sprintf("%s scheduler heartbeat env=%s\n", now()->toIso8601String(), app()->environment());
        file_put_contents(config('tapflower.heartbeat_log'), $line, FILE_APPEND | LOCK_EX);
        $this->info(trim($line));

        return self::SUCCESS;
    }
}
