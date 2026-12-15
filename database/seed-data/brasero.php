<?php

// Exported from production with tap:export on 2026-12-11 (admin edits since go-live included);
// the comments below are from the hand-written file it replaces (git history has the original).
//
// Brasero Grill & Wine (Puerto Vallarta, instagram.com/brasero.pv). Marketing Sunflower client.
// Look from their own material (the "Cena de Posada" reel Sunflower made, sunflower-studio/videos/
// brasero-posadas.*): classical serif wordmark "BRASERO / — GRILL & WINE —" in warm gold over
// charcoal and open flame, with a script accent ("en Brasero").
//  - Logo: their wordmark (client folder Clientes/brasero/menu-brunch/img/brasero-logo-dark.svg,
//    #1f1f1f for light backgrounds), recoloured to white #ffffff (owner choice) for the always-dark
//    header: public/brand/brasero/logo-white.svg. 664x126, so it gets the wide-logo size.
//    The "GRILL & WINE" tagline sits under it. Headings stay in Cinzel (from the reel).
//  - Hero: the client's photo IMG_3061 (pulpo a las brasas, dark and moody under the white logo),
//    square 1000 px WebP crop: public/brand/brasero/hero.webp. Their other photos are in the owner's
//    Desktop/brasero folder (HEIC).
//  - Favicon: the "B" of the wordmark (first two subpaths of the SVG), gold on charcoal: icon.svg + apple-icon.png (180 px).
//  - Menu: a web menu built from their "MENU COMIDA.pdf" (owner's Desktop/brasero folder):
//    public/brand/brasero/menu.html (content is one data block in its script) + fotos/*.webp.
//  - Dark by default (the brand is charcoal); a parchment light palette exists if the owner wants it.
//  - Cinzel is loaded at 500/600 only, so the page's 800-weight headings render at 600 (no fake bold).
// Confirmed by the owner (2026-12-05): Facebook, address, Google + Tripadvisor review links, menu,
// OpenTable (on the web menu); phone
// 322 133 4818 is the "Reserve" number printed on that menu.
// PENDING: TikTok, WhatsApp, opening hours, alert email.
// Staging only for now: BraseroSeeder is NOT in DatabaseSeeder.

// Brasero: exported with `php artisan tap:export brasero` from production on 2026-12-12 01:35 UTC.
// Import elsewhere with `php artisan tap:import brasero` (--update to re-apply).

return [
    'slug' => 'brasero',
    'environments' => ['production', 'staging'],
    'name' => 'Brasero',
    'branding' => [
        'title' => [
            'es' => 'Brasero · Grill & Wine',
            'en' => 'Brasero · Grill & Wine',
        ],
        'tagline' => 'GRILL & WINE',
        'logo' => '/brand/brasero/logo-white.svg',
        'logo_size' => [664, 126],
        'hero_image' => '/brand/brasero/hero.webp',
        'hero_size' => [1000, 1000],
        'hero_position' => '50% 40%',
        'mode' => 'dark',
        'edge' => 'none',
        'script' => ['Fuego, carne', '& vino'],
        'fonts_url' => 'https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600&family=Jost:ital,wght@0,400..600;1,400&family=Great+Vibes&display=swap',
        'fonts' => [
            'display' => '"Cinzel", "Trajan Pro", Georgia, "Times New Roman", serif',
            'body' => '"Jost", "Century Gothic", system-ui, -apple-system, "Segoe UI", sans-serif',
            'script' => '"Great Vibes", "Snell Roundhand", Georgia, serif',
        ],
        'colors' => [
            'bg' => '#f6f0e4',
            'surface' => '#fffcf6',
            'ink' => '#21170f',
            'muted' => '#6c5b48',
            'line' => '#e5d8c0',
            'wave' => '#b8914a',
            'band' => '#14100c',
            'band-ink' => '#f6ecd9',
            'band-muted' => '#bfa983',
            'accent' => '#b0451f',
            'fin' => '#e0bf78',
            'sun' => '#c9a259',
            'sun-ink' => '#1a1206',
            'foam' => '#5d7d3f',
            'chip' => '#efe4cf',
            'glow' => 'rgba(226,103,58,.30)',
        ],
        'colors_dark' => [
            'bg' => '#120d0a',
            'surface' => '#1c1511',
            'ink' => '#f3e9d8',
            'muted' => '#b3a189',
            'line' => '#362a1f',
            'wave' => '#a8843f',
            'band' => '#0b0806',
            'band-ink' => '#f6ecd9',
            'band-muted' => '#bfa983',
            'accent' => '#ec7a4b',
            'fin' => '#e3c37d',
            'sun' => '#d4af63',
            'sun-ink' => '#1a1206',
            'foam' => '#93b46f',
            'chip' => '#271d16',
            'glow' => 'rgba(236,122,75,.38)',
        ],
        'accent_choices' => ['#d4af63', '#ec7a4b', '#c2485f', '#f3e9d8'],
        'icon' => '/brand/brasero/icon.svg',
        'apple_icon' => '/brand/brasero/apple-icon.png',
    ],
    'enabled_blocks' => ['menu', 'survey', 'reviews', 'branches'],
    // What this restaurant has (Agencia → Módulos). 'reports' is paid.
    'modules' => ['menu', 'survey', 'reviews', 'branches'],
    'links' => [
        'menu' => '/brand/brasero/menu.html',
        'social' => [
            [
                'id' => 'instagram',
                'url' => 'https://www.instagram.com/brasero.pv/',
                'handle' => '@brasero.pv',
            ],
            [
                'id' => 'facebook',
                'url' => 'https://www.facebook.com/brasero.pv',
                'handle' => null,
            ],
        ],
        'wifi' => [
            'enabled' => false,
            'ssid' => null,
            'password' => null,
        ],
    ],
    'texts' => [
        'reviews_title' => [
            'es' => '¿Disfrutaste la velada?',
            'en' => 'Did you enjoy your evening?',
        ],
        'reviews_sub' => [
            'es' => 'Tu reseña nos ayuda muchísimo',
            'en' => 'Your review means the world to us',
        ],
        'branches_title' => [
            'es' => 'Visítanos',
            'en' => 'Visit us',
        ],
        'branches_sub' => [
            'es' => 'Te esperamos en Puerto Vallarta',
            'en' => 'See you in Puerto Vallarta',
        ],
    ],
    'default_locale' => 'es',
    'locales' => ['es', 'en'],
    'timezone' => 'America/Mexico_City',
    'survey_display_mode' => 'stepped',
    'survey_settings' => [
        'mode' => 'rotate',
        'percent' => 100,
        'comment' => false,
    ],
    'alert_email' => 'lplimbos@gmail.com',
    'survey' => [
        [
            'key' => 'overall',
            'type' => 'rating',
            'prompt' => [
                'es' => '¿Cómo calificarías tu experiencia?',
                'en' => 'How would you rate your experience?',
            ],
        ],
        [
            'key' => 'service',
            'type' => 'rating',
            'prompt' => [
                'es' => '¿Cómo fue la atención de tu mesero?',
                'en' => 'How was your waiter\'s service?',
            ],
        ],
        [
            'key' => 'comment',
            'type' => 'text',
            'group' => 'comment',
            'prompt' => [
                'es' => '¿Algo que quieras contarnos?',
                'en' => 'Anything you\'d like to tell us?',
            ],
        ],
    ],
    'branches' => [
        [
            'slug' => 'puerto-vallarta',
            'name' => 'Brasero Grill & Wine',
            'is_default' => true,
            'address' => [
                'es' => 'Las Americas 277, Lázaro Cárdenas, 48330 Puerto Vallarta, Jal.',
                'en' => '277 Las Americas, Lázaro Cárdenas, 48330 Puerto Vallarta, Jal.',
            ],
            'phone' => '+52 322 133 4818',
            'links' => [
                'reviews' => [
                    'google' => 'https://www.google.com/search?num=10&newwindow=1&sca_esv=de33d6cdb95f1e3c&sxsrf=AKL5yDgJUtPiHrBkzLaxfG8Ns0xQAICAOA:1796517296481&q=brasero+pv&si=AE1YtOqiKPb2pdLXAi8quZ9vbH4aVq_aX8-3H9iFBLpRNK95c4bYt66XwuM9KyYN8nrz2GyrofxmBA49jN_WAUNIUxqewcqLIaFUbTgbCtLQiIrIGQSA15gWEiaP89Gzkfij-CrxrkLM&uds=AE2AFgZMw9nw52AJx8A20Rdliol5kH8vFvuCoWCmOJBMQvmx83G8qHy_hUm8UpytxN2siPNHeKuPMO_9gvfK4udCsra2pm39KmHUZzoee_mtczqCpNFASk0&sa=X&sqi=2&ved=2ahUKEwiX8ae6xL2YAxW75MkDHV7CEGwQrrQLegQIJRAA&biw=1920&bih=945&dpr=1#',
                    'tripadvisor' => 'https://www.tripadvisor.com.mx/Restaurant_Review-g150793-d34082302-Reviews-Brasero_pv-Puerto_Vallarta.html',
                ],
                'directions' => 'https://www.google.com/maps/search/?api=1&query=Brasero+Grill+%26+Wine%2C+Las+Americas+277%2C+L%C3%A1zaro+C%C3%A1rdenas%2C+48330+Puerto+Vallarta%2C+Jal.',
            ],
        ],
    ],
    'waiters' => [],
];
