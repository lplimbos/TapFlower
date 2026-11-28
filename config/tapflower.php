<?php

return [
    // Salt for hashing visitor IPs. Set TAPFLOWER_IP_SALT in .env; never store raw IPs.
    // `?:` (not an env default) so an empty TAPFLOWER_IP_SALT= still falls back to APP_KEY.
    'ip_salt' => env('TAPFLOWER_IP_SALT') ?: env('APP_KEY'),

    // File appended to by the scheduler heartbeat (proves the cron entry runs).
    'heartbeat_log' => storage_path('logs/scheduler-heartbeat.log'),

    // Base URL written on chips and encoded in QR codes. Cards are permanent, so this is the
    // production domain on every environment (staging included); only change it for local tests.
    'card_base_url' => env('TAPFLOWER_CARD_URL') ?: 'https://tap.marketingsunflower.com',

    // Shared key for the /admin pages (card batches, card check) until Phase 2 adds real logins.
    // At least 16 characters; if unset or shorter, /admin answers 404.
    'admin_key' => env('TAPFLOWER_ADMIN_KEY'),

    // Most cards one batch may create (print-shop runs are 100–200 cards).
    'max_batch' => 500,
];
