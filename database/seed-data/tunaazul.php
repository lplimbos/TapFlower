<?php

// Tuna Azul setup. Values marked PLACEHOLDER are replaced when the client sends real content.
return [
    'slug' => 'tunaazul',
    'name' => 'Tuna Azul',
    'branding' => [
        'logo' => null,                       // PLACEHOLDER: logo file pending
        'primary' => '#0B5FA5',               // PLACEHOLDER
        'accent' => '#F2B705',                // PLACEHOLDER
    ],
    'enabled_blocks' => ['reviews', 'survey', 'menu', 'wifi', 'social'],
    'links' => [
        'reviews' => ['google' => null, 'tripadvisor' => null],   // PLACEHOLDER
        'social' => ['instagram' => null, 'facebook' => null],    // PLACEHOLDER
        'menu' => null,                                           // PLACEHOLDER
        'wifi' => ['ssid' => null, 'password' => null],           // PLACEHOLDER
    ],
    'default_locale' => 'es',
    'locales' => ['es', 'en'],
    'timezone' => 'America/Mexico_City',
    'survey_display_mode' => 'stepped',
    'alert_email' => null,                    // PLACEHOLDER
    'waiters' => ['Mesero 1', 'Mesero 2', 'Mesero 3'], // PLACEHOLDER names
    'cards' => 3,                             // cards assigned to waiters, in order
];
