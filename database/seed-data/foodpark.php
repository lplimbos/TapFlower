<?php

// Food Park PV: SAMPLE restaurant for staging (second tenant for the super-admin views and the
// theme system). Content and look from the live static page (legacy/tap-site/foodpark/index.html):
// black + signal yellow, Anton + Poppins, checkered edges, round yellow "FOOD PARK" badge.
// Not seeded in production (FoodParkSeeder is not in DatabaseSeeder).

return [
    'slug' => 'foodpark',
    'environments' => ['staging'],  // sample: tap:import refuses it on production
    'name' => 'Food Park PV',
    'branding' => [
        'title' => ['es' => 'Food Park PV · Comida para todos los gustos', 'en' => 'Food Park PV · Food for every taste'],
        'tagline' => 'COMIDA PARA TODOS LOS GUSTOS',
        'logo_badge' => ['FOOD', 'PARK'],
        'mode' => 'dark',
        'edge' => 'check',
        'script' => ['Food Park', 'PV'],
        'fonts_url' => 'https://fonts.googleapis.com/css2?family=Anton&family=Poppins:wght@400;500;600;700&display=swap',
        'fonts' => [
            'display' => '"Anton", Impact, "Arial Narrow", sans-serif',
            'body' => '"Poppins", system-ui, -apple-system, "Segoe UI", sans-serif',
            'script' => '"Anton", Impact, sans-serif',
        ],
        'colors' => [
            'bg' => '#f6f6f2', 'surface' => '#ffffff', 'ink' => '#0b0b0b', 'muted' => '#55554f',
            'line' => '#e3e3dc', 'wave' => '#0b0b0b', 'band' => '#0b0b0b', 'band-ink' => '#ffffff',
            'band-muted' => '#b9b9b9', 'accent' => '#c62a1f', 'fin' => '#ffe500', 'sun' => '#ffe500',
            'sun-ink' => '#000000', 'foam' => '#34d058', 'chip' => '#ecece6', 'glow' => 'rgba(255,229,0,.45)',
        ],
        'colors_dark' => [
            'bg' => '#0b0b0b', 'surface' => '#161616', 'ink' => '#ffffff', 'muted' => '#b9b9b9',
            'line' => '#2a2a2a', 'wave' => '#ffe500', 'band' => '#0b0b0b', 'band-ink' => '#ffffff',
            'band-muted' => '#b9b9b9', 'accent' => '#ff5a4f', 'fin' => '#ffe500', 'sun' => '#ffe500',
            'sun-ink' => '#000000', 'foam' => '#34d058', 'chip' => '#232323', 'glow' => 'rgba(255,229,0,.45)',
        ],
        'accent_choices' => ['#ffe500', '#ffffff', '#34d058', '#ff8a00'],
    ],
    'enabled_blocks' => ['survey', 'reviews', 'branches'],
    // What this restaurant has (Agencia → Módulos). 'reports' is paid.
    'modules' => ['survey', 'reviews', 'branches'],
    'links' => [
        'menu' => null,
        'social' => [
            ['id' => 'instagram', 'url' => 'https://www.instagram.com/foodparkpv/', 'handle' => '@foodparkpv'],
            ['id' => 'facebook', 'url' => 'https://www.facebook.com/share/19xNXcnZVb/', 'handle' => null],
        ],
        'wifi' => ['enabled' => false, 'ssid' => null, 'password' => null],
    ],
    'texts' => [
        'reviews_title' => ['es' => '¿Te gustó?', 'en' => 'Enjoyed it?'],
        'reviews_sub' => ['es' => 'Déjanos tu reseña, nos ayuda muchísimo', 'en' => 'Leave us a review, it means a lot'],
        'branches_title' => ['es' => 'Visítanos', 'en' => 'Visit us'],
        'branches_sub' => ['es' => 'Abierto todos los días · 3:00 pm – 11:00 pm', 'en' => 'Open every day · 3:00 pm – 11:00 pm'],
    ],
    'default_locale' => 'es',
    'locales' => ['es', 'en'],
    'timezone' => 'America/Mexico_City',
    'survey_display_mode' => 'stepped',
    'survey_settings' => ['mode' => 'rotate', 'percent' => 100, 'comment' => false],
    // No 'survey' key: the default survey template is copied in.
    'alert_email' => 'lplimbos@gmail.com',
    'branches' => [
        [
            'slug' => 'zona-hotelera',
            'name' => 'Food Park PV',
            'is_default' => true,
            'address' => [
                'es' => 'Francisco Medina Ascencio 2450, Zona Hotelera Norte, Puerto Vallarta, Jal. 48312',
                'en' => '2450 Francisco Medina Ascencio Ave., Hotel Zone North, Puerto Vallarta, Jal. 48312',
            ],
            'phone' => null,
            'links' => [
                'reviews' => ['google' => 'https://search.google.com/local/writereview?placeid=ChIJ2dMMRr9FIYQRjrf9toUhJzg'],
                'directions' => 'https://www.google.com/maps/search/?api=1&query=Food+Park+Puerto+Vallarta&query_place_id=ChIJ2dMMRr9FIYQRjrf9toUhJzg',
            ],
        ],
    ],
    'waiters' => [],
];
