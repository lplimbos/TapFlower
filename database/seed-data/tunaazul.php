<?php

// Tuna Azul. Content from the live static tap page (legacy/tap-site/tunaazul/index.html);
// design tokens and images from the new web menu (Claude artifact "Tuna Azul Menú").
// Changing content is a data change: edit here and rerun the seeder (it updates in place).

return [
    'slug' => 'tunaazul',
    'name' => 'Tuna Azul',
    'branding' => [
        'title' => ['es' => 'Tuna Azul · Tacos, marisquería y bar', 'en' => 'Tuna Azul · Tacos, seafood & bar'],
        'tagline' => 'TACOS | MARISQUERÍA | BAR',
        'logo' => '/brand/tunaazul/logo-color.png',
        'logo_size' => [360, 292],
        'hero_image' => '/brand/tunaazul/mural.jpg',      // the restaurant's mural
        'hero_size' => [800, 794],
        'hero_position' => '38% 30%',
        'footer_art' => '/brand/tunaazul/sea-lineart.png', // line-drawn sea creatures from the printed menu
        'script' => ['Comida Mexicana', 'del Mar'],         // footer line; second part highlighted
        'icon' => 'https://menu.tunaazul.mx/wp-content/uploads/2025/11/cropped-2-2-192x192.png',
        'apple_icon' => 'https://menu.tunaazul.mx/wp-content/uploads/2025/11/cropped-2-2-180x180.png',
        'fonts_url' => 'https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Figtree:ital,wght@0,400..700;1,400&family=Yellowtail&display=swap',
        'fonts' => [
            'display' => '"Bricolage Grotesque", "Trebuchet MS", system-ui, sans-serif',
            'body' => '"Figtree", system-ui, -apple-system, "Segoe UI", sans-serif',
            'script' => '"Yellowtail", "Brush Script MT", cursive',
        ],
        // Same palette as the web menu.
        'colors' => [
            'bg' => '#f1f5f8', 'surface' => '#ffffff', 'ink' => '#10263f', 'muted' => '#586d82',
            'line' => '#d6e0e8', 'wave' => '#b7cad9', 'band' => '#163a63', 'band-ink' => '#f1f5f8',
            'band-muted' => '#a9c0d6', 'accent' => '#c43f22', 'fin' => '#ff8a5c', 'sun' => '#f6b33c',
            'sun-ink' => '#2a1c02', 'foam' => '#4fb3c0', 'chip' => '#e2ebf2',
        ],
        'colors_dark' => [
            'bg' => '#0b1b2c', 'surface' => '#11283f', 'ink' => '#e7eff6', 'muted' => '#9bb0c3',
            'line' => '#1f3d5a', 'wave' => '#2b4f72', 'band' => '#0e2e50', 'band-ink' => '#e7eff6',
            'band-muted' => '#93aec8', 'accent' => '#ff8160', 'fin' => '#ff9a70', 'sun' => '#f7c05a',
            'sun-ink' => '#2a1c02', 'foam' => '#6fd0dc', 'chip' => '#16324f',
        ],
    ],
    // Order of the blocks on the tap page. "survey" renders once WP4 lands.
    'enabled_blocks' => ['menu', 'survey', 'reviews', 'branches', 'wifi'],
    'links' => [
        'menu' => 'https://menu.tunaazul.mx/',
        // Shown as round buttons in the header and as pills in the footer.
        'social' => [
            ['id' => 'instagram', 'url' => 'https://www.instagram.com/tunaazul/', 'handle' => '@tunaazul'],
            ['id' => 'facebook', 'url' => 'https://www.facebook.com/share/1dbV2o6VEE/', 'handle' => null],
            ['id' => 'tiktok', 'url' => 'https://www.tiktok.com/@tuna.azul.oficial', 'handle' => '@tuna.azul.oficial'],
        ],
        'wifi' => ['enabled' => false, 'ssid' => null, 'password' => null],
    ],
    // Restaurant-specific wording (the default wording is used when a key is missing).
    'texts' => [
        'reviews_sub' => ['es' => 'Tu reseña nos ayuda muchísimo', 'en' => 'Your review means the world to us'],
        'branches_sub' => ['es' => 'Te esperamos en Puerto Vallarta', 'en' => 'See you in Puerto Vallarta'],
    ],
    'default_locale' => 'es',
    'locales' => ['es', 'en'],
    'timezone' => 'America/Mexico_City',
    'survey_display_mode' => 'stepped',
    'alert_email' => 'lplimbos@gmail.com',
    'branches' => [
        [
            'slug' => 'versalles',
            'name' => 'Versalles',
            'is_default' => true,
            'address' => ['es' => 'Colonia Versalles, Puerto Vallarta', 'en' => 'Versalles neighborhood, Puerto Vallarta'],
            'phone' => null,
            'links' => [
                'reviews' => [
                    'google' => 'https://g.page/r/Ceb9uR15XGUEEAE/review',
                    'tripadvisor' => 'https://www.tripadvisor.es/UserReviewEdit-g150793-d26724927-Tuna_Azul_Versalles-Puerto_Vallarta.html',
                ],
                'directions' => 'https://www.google.com/maps/search/?api=1&query=Tuna+Azul+Versalles+Puerto+Vallarta',
            ],
        ],
        [
            'slug' => 'olas-altas',
            'name' => 'Olas Altas',
            'is_default' => false,
            'address' => [
                'es' => 'Calle Francisca Rodríguez 155, altos · esq. Olas Altas, Zona Romántica',
                'en' => '155 Francisca Rodríguez St., upstairs · corner of Olas Altas, Romantic Zone',
            ],
            'phone' => '+523221780657',
            'links' => [
                'reviews' => [],   // PENDING from the owner; Versalles' links are shown until then
                'directions' => 'https://www.google.com/maps/search/?api=1&query=Tuna+Azul+Calle+Francisca+Rodriguez+155+Puerto+Vallarta',
            ],
        ],
    ],
    // Waiter names: PENDING from the owner. Cards come from batches (/admin/tarjetas), not the seed.
    'waiters' => [],
];
