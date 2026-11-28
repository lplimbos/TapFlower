<?php

return [
    // Salt for hashing visitor IPs. Set TAPFLOWER_IP_SALT in .env; never store raw IPs.
    // `?:` (not an env default) so an empty TAPFLOWER_IP_SALT= still falls back to APP_KEY.
    'ip_salt' => env('TAPFLOWER_IP_SALT') ?: env('APP_KEY'),

    // File appended to by the scheduler heartbeat (proves the cron entry runs).
    'heartbeat_log' => storage_path('logs/scheduler-heartbeat.log'),
];
