<?php

// Brasero Grill & Wine (Puerto Vallarta, instagram.com/brasero.pv). Marketing Sunflower client.
// Look from their own material (the "Cena de Posada" reel Sunflower made, sunflower-studio/videos/
// brasero-posadas.*): classical serif wordmark "BRASERO / — GRILL & WINE —" in warm gold over
// charcoal and open flame, with a script accent ("en Brasero").
//  - Logo: their wordmark (client folder Clientes/brasero/menu-brunch/img/brasero-logo-dark.svg,
//    #1f1f1f for light backgrounds), recoloured to white #ffffff (owner choice) for the always-dark
//    header: public/brand/brasero/logo-white.svg. 664x126, so it gets the wide-logo size.
//    The "GRILL & WINE" tagline sits under it. Headings stay in Cinzel (from the reel).
//  - Hero: grill + flame crop of that reel's poster (public/brand/brasero/grill.jpg, 484x432).
//  - Dark by default (the brand is charcoal); a parchment light palette exists if the owner wants it.
//  - Cinzel is loaded at 500/600 only, so the page's 800-weight headings render at 600 (no fake bold).
// PENDING from the client: address, phone, Google/Tripadvisor review links, menu, Facebook/TikTok,
// WhatsApp, opening hours, alert email. Until then the page shows only what's confirmed.
// Staging only for now: BraseroSeeder is NOT in DatabaseSeeder.

return [
    'slug' => 'brasero',
    'name' => 'Brasero',
    'branding' => [
        'title' => ['es' => 'Brasero · Grill & Wine', 'en' => 'Brasero · Grill & Wine'],
        'tagline' => 'GRILL & WINE',
        'logo' => '/brand/brasero/logo-white.svg',
        'logo_size' => [664, 126],
        'hero_image' => '/brand/brasero/grill.jpg',
        'hero_size' => [484, 432],
        'hero_position' => '50% 40%',
        'mode' => 'dark',
        'edge' => 'none',
        'script' => ['Fuego, carne', '& vino'],   // footer sign-off; second part in gold
        'fonts_url' => 'https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600&family=Jost:ital,wght@0,400..600;1,400&family=Great+Vibes&display=swap',
        'fonts' => [
            'display' => '"Cinzel", "Trajan Pro", Georgia, "Times New Roman", serif',
            'body' => '"Jost", "Century Gothic", system-ui, -apple-system, "Segoe UI", sans-serif',
            'script' => '"Great Vibes", "Snell Roundhand", Georgia, serif',   // no generic cursive: it's Comic Sans on Windows
        ],
        // Light: parchment and ink, gold rules, ember accent.
        'colors' => [
            'bg' => '#f6f0e4', 'surface' => '#fffcf6', 'ink' => '#21170f', 'muted' => '#6c5b48',
            'line' => '#e5d8c0', 'wave' => '#b8914a', 'band' => '#14100c', 'band-ink' => '#f6ecd9',
            'band-muted' => '#bfa983', 'accent' => '#b0451f', 'fin' => '#e0bf78', 'sun' => '#c9a259',
            'sun-ink' => '#1a1206', 'foam' => '#5d7d3f', 'chip' => '#efe4cf', 'glow' => 'rgba(226,103,58,.30)',
        ],
        // Dark (default): charcoal with an ember warmth, gold leaf, ember glow behind the name.
        'colors_dark' => [
            'bg' => '#120d0a', 'surface' => '#1c1511', 'ink' => '#f3e9d8', 'muted' => '#b3a189',
            'line' => '#362a1f', 'wave' => '#a8843f', 'band' => '#0b0806', 'band-ink' => '#f6ecd9',
            'band-muted' => '#bfa983', 'accent' => '#ec7a4b', 'fin' => '#e3c37d', 'sun' => '#d4af63',
            'sun-ink' => '#1a1206', 'foam' => '#93b46f', 'chip' => '#271d16', 'glow' => 'rgba(236,122,75,.38)',
        ],
        // Gold, ember, wine, cream: all reach 3:1 against the charcoal header.
        'accent_choices' => ['#d4af63', '#ec7a4b', '#c2485f', '#f3e9d8'],
    ],
    'enabled_blocks' => ['survey', 'reviews', 'branches'],
    'links' => [
        'menu' => null,
        'social' => [
            ['id' => 'instagram', 'url' => 'https://www.instagram.com/brasero.pv/', 'handle' => '@brasero.pv'],
        ],
        'wifi' => ['enabled' => false, 'ssid' => null, 'password' => null],
    ],
    'texts' => [
        'reviews_title' => ['es' => '¿Disfrutaste la velada?', 'en' => 'Did you enjoy your evening?'],
        'reviews_sub' => ['es' => 'Tu reseña nos ayuda muchísimo', 'en' => 'Your review means the world to us'],
        'branches_title' => ['es' => 'Visítanos', 'en' => 'Visit us'],
        'branches_sub' => ['es' => 'Te esperamos en Puerto Vallarta', 'en' => 'See you in Puerto Vallarta'],
    ],
    'default_locale' => 'es',
    'locales' => ['es', 'en'],
    'timezone' => 'America/Mexico_City',
    'survey_display_mode' => 'stepped',
    'survey_settings' => ['mode' => 'rotate', 'percent' => 100, 'comment' => false],
    // No 'survey' key: the default survey template is copied in (adjust with the owner).
    'alert_email' => 'lplimbos@gmail.com',
    'branches' => [
        [
            'slug' => 'puerto-vallarta',
            'name' => 'Brasero Grill & Wine',
            'is_default' => true,
            'address' => null,   // PENDING
            'phone' => null,     // PENDING
            'links' => [],       // PENDING: reviews (google, tripadvisor) + directions
        ],
    ],
    'waiters' => [],
];
