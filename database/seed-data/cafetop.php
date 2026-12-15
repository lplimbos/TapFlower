<?php

// CAFETOP Vallarta (cafetopvallarta.com, instagram.com/cafetopvallarta). SAMPLE for a prospective
// Marketing Sunflower client, built 2026-12-10 from their public website and their 2026 menu PDF
// (MENU-ESPANOL-2026-CAFETOP.pdf + the English version). Staging only: CafeTopSeeder is NOT in
// DatabaseSeeder and the restaurant must not be seeded in production without the owner's OK.
// Look from their own material: wordmark "CAFÉTOP" in dark letter-spaced type with a brown
// map-pin coffee bean; cream / beige menu pages, rust-brown section labels, orange accents.
//  - Logo: vector rebuild of their PNG (wp-content/uploads/2024/07/Cafe-Top-Logo.png), 2026-12-10: pin and
//    bean as geometry fitted to the original, wordmark in Source Sans 3 (650) as outlines. Cream for the
//    espresso header: wordmark #f6ecdc, pin caramel #de8e58 -> public/brand/cafetop/logo-cream.svg.
//    All colour variants: Sunflower/library/clients/cafetop/brand/. A real vector from the client replaces it.
//  - Icon: the pin on espresso (icon.png 64 px, apple-icon.png 180 px).
//  - Header: a simple banner, their cappuccino on the dark marble table (DSC01177-Mejorado-NR-1.jpg,
//    cropped 1200x936 WebP: header.webp). Owner (2026-12-10): no full-page background photo.
//  - Menu: public/brand/cafetop/menu.html (ES/EN, content is one data block in its script) +
//    fotos/*.webp from the photos on their website.
// PLACEHOLDERS (not confirmed by the client):
//  - Google review link: a Google search for "CAFETOP Vallarta" (opens their business panel), not a
//    writereview?placeid=… link. No Tripadvisor link.
//  - Address: none printed (an unconfirmed directory lists "150 Doctor Mike Lemus"); directions are a
//    Maps search for the name. Opening hours unknown.
//  - Survey: default template. Alert email: the owner's.
// From their site / menu: WhatsApp + phone 322 117 9435, Instagram @cafetopvallarta, Facebook
// facebook.com/Cafetopvallart, delivery cafetop.pidemelo.mx.

return [
    'slug' => 'cafetop',
    'environments' => ['staging'],  // sample: tap:import refuses it on production
    'name' => 'Cafetop',
    'branding' => [
        'title' => ['es' => 'CAFETOP Vallarta · Local coffee, fresh food', 'en' => 'CAFETOP Vallarta · Local coffee, fresh food'],
        'tagline' => 'LOCAL COFFEE · FRESH FOOD',
        'logo' => '/brand/cafetop/logo-cream.svg',
        'logo_size' => [565, 222],
        'icon' => '/brand/cafetop/icon.png',
        'apple_icon' => '/brand/cafetop/apple-icon.png',
        'hero_image' => '/brand/cafetop/header.webp',
        'hero_size' => [1200, 936],
        'hero_position' => '50% 30%',
        'hero_layout' => 'banner',       // photo at the top of the header (owner disliked the full-page background)
        'mode' => 'light',
        'edge' => 'wave',                 // the café sits by the river
        'script' => ['Local coffee, fresh food', '& happy people'],   // their website's slogan
        'fonts_url' => 'https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Jost:ital,wght@0,400..600;1,400&family=Caveat:wght@600&display=swap',
        'fonts' => [
            'display' => '"Fraunces", Georgia, "Times New Roman", serif',
            'body' => '"Jost", "Century Gothic", system-ui, -apple-system, "Segoe UI", sans-serif',
            'script' => '"Caveat", "Segoe Print", "Bradley Hand", serif',
        ],
        // Light (default): the menu's cream paper, espresso ink, rust labels, caramel/orange highlights.
        'colors' => [
            'bg' => '#f4ece1', 'surface' => '#fffaf3', 'ink' => '#2a1d16', 'muted' => '#6e5a4a',
            'line' => '#e6d8c6', 'wave' => '#c9a27f', 'band' => '#2a1d16', 'band-ink' => '#f6ecdc',
            'band-muted' => '#cdb59c', 'accent' => '#a64b1e', 'fin' => '#e8a274', 'sun' => '#de8e58',
            'sun-ink' => '#2a1d16', 'foam' => '#5f7f45', 'chip' => '#ece0d1', 'glow' => 'rgba(222,142,88,.32)',
        ],
        // Dark: roasted-bean brown, same caramel.
        'colors_dark' => [
            'bg' => '#17110d', 'surface' => '#221913', 'ink' => '#f3e8da', 'muted' => '#bba38b',
            'line' => '#3a2c22', 'wave' => '#8c6a4f', 'band' => '#100b08', 'band-ink' => '#f6ecdc',
            'band-muted' => '#c4ab92', 'accent' => '#f08d4d', 'fin' => '#e8a274', 'sun' => '#e8955d',
            'sun-ink' => '#1d130d', 'foam' => '#9ab97b', 'chip' => '#2c2119', 'glow' => 'rgba(232,149,93,.36)',
        ],
        // Caramel, orange, leaf green, cream: all reach 3:1 against the espresso header.
        'accent_choices' => ['#de8e58', '#f08d4d', '#8fb26f', '#f6ecdc'],
    ],
    'enabled_blocks' => ['menu', 'survey', 'reviews', 'branches'],
    // What this restaurant has (Agencia → Módulos). 'reports' is paid.
    'modules' => ['menu', 'survey', 'reviews', 'branches'],
    'links' => [
        'menu' => '/brand/cafetop/menu.html',
        'social' => [
            ['id' => 'instagram', 'url' => 'https://www.instagram.com/cafetopvallarta/', 'handle' => '@cafetopvallarta'],
            ['id' => 'facebook', 'url' => 'https://www.facebook.com/Cafetopvallart', 'handle' => null],
            ['id' => 'whatsapp', 'url' => 'https://wa.me/523221179435', 'handle' => '322 117 9435'],
        ],
        'wifi' => ['enabled' => false, 'ssid' => null, 'password' => null],
    ],
    'texts' => [
        'reviews_title' => ['es' => '¿Te gustó tu visita?', 'en' => 'Enjoyed your visit?'],
        'reviews_sub' => ['es' => 'Tu opinión nos ayuda a mejorar cada día', 'en' => 'Your feedback helps us improve every day'],   // from their menu
        'branches_title' => ['es' => 'Visítanos', 'en' => 'Visit us'],
        'branches_sub' => ['es' => 'Café local junto al río, en Puerto Vallarta', 'en' => 'Local coffee by the river, in Puerto Vallarta'],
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
            'slug' => 'puerto-vallarta',
            'name' => 'CAFETOP Vallarta',
            'is_default' => true,
            'address' => null,            // PLACEHOLDER: address not confirmed
            'phone' => '+52 322 117 9435',
            'links' => [
                // PLACEHOLDER: Google search for the business (opens its panel with "Write a review").
                'reviews' => ['google' => 'https://www.google.com/search?q=CAFETOP+Vallarta+opiniones'],
                'directions' => 'https://www.google.com/maps/search/?api=1&query=CAFETOP+Vallarta%2C+Puerto+Vallarta',
            ],
        ],
    ],
    'waiters' => [],
];
