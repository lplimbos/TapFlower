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

    // The super-admin's sign-in link is /admin?key=TAPFLOWER_ADMIN_KEY (at least 16 characters;
    // if unset or shorter, that link is off). It signs in the is_admin user with admin_email
    // (created on first use), followed by a code by email. Everyone signs in at /entrar with email +
    // password (+ code on new devices); see App\Services\SignIn.
    'admin_key' => env('TAPFLOWER_ADMIN_KEY'),
    'admin_email' => env('TAPFLOWER_ADMIN_EMAIL') ?: (env('TAPFLOWER_ALERT_EMAIL') ?: 'lplimbos@gmail.com'),

    // New passwords are checked against known leaks (Have I Been Pwned, k-anonymity: only the
    // first 5 characters of the SHA-1 leave the server). Off in the test suite (no network).
    'password_leak_check' => (bool) env('TAPFLOWER_PASSWORD_LEAK_CHECK', true),

    // Where low-score / "tell the manager" alerts go when a restaurant has no alert_email of its own.
    'alert_email' => env('TAPFLOWER_ALERT_EMAIL') ?: 'lplimbos@gmail.com',

    // Alerts wait this long before sending, so a diner's rating and message arrive as one email
    // (and a rating changed right away isn't reported).
    'alert_grace_seconds' => 180,

    // db:seed creates missing restaurants from database/seed-data/ but leaves existing ones alone
    // (the admin pages own their content). true: re-apply the seed files over the database.
    'seed_overwrite' => (bool) env('TAPFLOWER_SEED_OVERWRITE', false),

    // Most cards one batch may create (print-shop runs are 100–200 cards).
    'max_batch' => 500,

    // Weekly report: built for the week that just ended (Monday–Sunday, restaurant time zone,
    // or the restaurant's own weeks: restaurants.report_weeks_from) and emailed at send_time on the
    // first day of the next one. The summary is written by Claude when an API key is
    // set (ANTHROPIC_API_KEY); without one the report goes out with the numbers only.
    'report' => [
        'send_time' => '08:00',
        'anthropic_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('TAPFLOWER_REPORT_MODEL') ?: 'claude-opus-5-5',
        // Manager messages can contain names and phone numbers. Off: Claude sees only how many
        // there were. On: the message texts (never the contact fields) are included.
        'summary_includes_messages' => (bool) env('TAPFLOWER_REPORT_SUMMARY_MESSAGES', false),
    ],
];
