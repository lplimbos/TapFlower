<?php

// Exported from production with tap:export on 2026-12-11 (admin edits since go-live included);
// the comments below are from the hand-written file it replaces (git history has the original).
//
// Tuna Azul. Content from the live static tap page (legacy/tap-site/tunaazul/index.html);
// design tokens and images from the new web menu (Claude artifact "Tuna Azul Menú").
// Changing content is a data change: edit here and rerun the seeder (it updates in place).

// Tuna Azul: exported with `php artisan tap:export tunaazul` from production on 2026-12-12 01:35 UTC.
// Import elsewhere with `php artisan tap:import tunaazul` (--update to re-apply).

return [
    'slug' => 'tunaazul',
    'environments' => ['production', 'staging'],
    'name' => 'Tuna Azul',
    'branding' => [
        'title' => [
            'es' => 'Tuna Azul · Tacos, marisquería y bar',
            'en' => 'Tuna Azul · Tacos, seafood & bar',
        ],
        'tagline' => 'TACOS | MARISQUERÍA | BAR',
        'logo' => '/brand/tunaazul/logo-color.png',
        'logo_size' => [360, 292],
        'hero_image' => '/brand/tunaazul/mural.jpg',
        'hero_size' => [800, 794],
        'hero_position' => '38% 30%',
        'footer_art' => '/brand/tunaazul/sea-lineart.png',
        'script' => ['Comida Mexicana', 'del Mar'],
        'icon' => 'https://menu.tunaazul.mx/wp-content/uploads/2025/11/cropped-2-2-192x192.png',
        'apple_icon' => 'https://menu.tunaazul.mx/wp-content/uploads/2025/11/cropped-2-2-180x180.png',
        'fonts_url' => 'https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Figtree:ital,wght@0,400..700;1,400&family=Yellowtail&display=swap',
        'fonts' => [
            'display' => '"Bricolage Grotesque", "Trebuchet MS", system-ui, sans-serif',
            'body' => '"Figtree", system-ui, -apple-system, "Segoe UI", sans-serif',
            'script' => '"Yellowtail", "Brush Script MT", cursive',
        ],
        'colors' => [
            'bg' => '#f1f5f8',
            'surface' => '#ffffff',
            'ink' => '#10263f',
            'muted' => '#586d82',
            'line' => '#d6e0e8',
            'wave' => '#b7cad9',
            'band' => '#163a63',
            'band-ink' => '#f1f5f8',
            'band-muted' => '#a9c0d6',
            'accent' => '#c43f22',
            'fin' => '#ff8a5c',
            'sun' => '#f6b33c',
            'sun-ink' => '#1a1206',
            'foam' => '#4fb3c0',
            'chip' => '#e2ebf2',
        ],
        'colors_dark' => [
            'bg' => '#0b1b2c',
            'surface' => '#11283f',
            'ink' => '#e7eff6',
            'muted' => '#9bb0c3',
            'line' => '#1f3d5a',
            'wave' => '#2b4f72',
            'band' => '#0e2e50',
            'band-ink' => '#e7eff6',
            'band-muted' => '#93aec8',
            'accent' => '#ff8160',
            'fin' => '#ff9a70',
            'sun' => '#f6b33c',
            'sun-ink' => '#1a1206',
            'foam' => '#6fd0dc',
            'chip' => '#16324f',
        ],
        'hero_layout' => 'background',
        'mode' => 'auto',
        'edge' => 'wave',
    ],
    'enabled_blocks' => ['menu', 'survey', 'reviews', 'branches', 'wifi'],
    // What this restaurant has (Agencia → Módulos). 'reports' is paid.
    'modules' => ['menu', 'survey', 'reviews', 'branches', 'wifi', 'waiters', 'reports'],
    'links' => [
        'menu' => 'https://menu.tunaazul.mx/',
        'social' => [
            [
                'id' => 'instagram',
                'url' => 'https://www.instagram.com/tunaazul/',
                'handle' => '@tunaazul',
            ],
            [
                'id' => 'facebook',
                'url' => 'https://www.facebook.com/share/1dbV2o6VEE/',
                'handle' => null,
            ],
            [
                'id' => 'tiktok',
                'url' => 'https://www.tiktok.com/@tuna.azul.oficial',
                'handle' => '@tuna.azul.oficial',
            ],
        ],
        'wifi' => [
            'enabled' => false,
            'ssid' => null,
            'password' => null,
        ],
    ],
    'texts' => [
        'reviews_sub' => [
            'es' => 'Tu reseña nos ayuda muchísimo',
            'en' => 'Your review means the world to us',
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
    'branding_original' => [
        'title' => [
            'es' => 'Tuna Azul · Tacos, marisquería y bar',
            'en' => 'Tuna Azul · Tacos, seafood & bar',
        ],
        'tagline' => 'TACOS | MARISQUERÍA | BAR',
        'logo' => '/brand/tunaazul/logo-color.png',
        'logo_size' => [360, 292],
        'hero_image' => '/brand/tunaazul/mural.jpg',
        'hero_size' => [800, 794],
        'hero_position' => '38% 30%',
        'footer_art' => '/brand/tunaazul/sea-lineart.png',
        'script' => ['Comida Mexicana', 'del Mar'],
        'icon' => 'https://menu.tunaazul.mx/wp-content/uploads/2025/11/cropped-2-2-192x192.png',
        'apple_icon' => 'https://menu.tunaazul.mx/wp-content/uploads/2025/11/cropped-2-2-180x180.png',
        'fonts_url' => 'https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Figtree:ital,wght@0,400..700;1,400&family=Yellowtail&display=swap',
        'fonts' => [
            'display' => '"Bricolage Grotesque", "Trebuchet MS", system-ui, sans-serif',
            'body' => '"Figtree", system-ui, -apple-system, "Segoe UI", sans-serif',
            'script' => '"Yellowtail", "Brush Script MT", cursive',
        ],
        'colors' => [
            'bg' => '#f1f5f8',
            'surface' => '#ffffff',
            'ink' => '#10263f',
            'muted' => '#586d82',
            'line' => '#d6e0e8',
            'wave' => '#b7cad9',
            'band' => '#163a63',
            'band-ink' => '#f1f5f8',
            'band-muted' => '#a9c0d6',
            'accent' => '#c43f22',
            'fin' => '#ff8a5c',
            'sun' => '#f6b33c',
            'sun-ink' => '#2a1c02',
            'foam' => '#4fb3c0',
            'chip' => '#e2ebf2',
        ],
        'colors_dark' => [
            'bg' => '#0b1b2c',
            'surface' => '#11283f',
            'ink' => '#e7eff6',
            'muted' => '#9bb0c3',
            'line' => '#1f3d5a',
            'wave' => '#2b4f72',
            'band' => '#0e2e50',
            'band-ink' => '#e7eff6',
            'band-muted' => '#93aec8',
            'accent' => '#ff8160',
            'fin' => '#ff9a70',
            'sun' => '#f7c05a',
            'sun-ink' => '#2a1c02',
            'foam' => '#6fd0dc',
            'chip' => '#16324f',
        ],
        'hero_layout' => 'background',
    ],
    'survey' => [
        [
            'key' => 'wait_time',
            'type' => 'rating',
            'prompt' => [
                'es' => '¿Tiempo de espera de los platillos?',
                'en' => 'How was the wait for your food?',
            ],
        ],
        [
            'key' => 'welcome',
            'type' => 'rating',
            'prompt' => [
                'es' => '¿Lo recibieron en la entrada con buena actitud?',
                'en' => 'Were you welcomed warmly at the entrance?',
            ],
        ],
        [
            'key' => 'cleanliness',
            'type' => 'rating',
            'prompt' => [
                'es' => 'Limpieza del restaurante (áreas comunes, baños)',
                'en' => 'Cleanliness of the restaurant (common areas, restrooms)',
            ],
        ],
        [
            'key' => 'food_taste',
            'type' => 'rating',
            'prompt' => [
                'es' => '¿Sabor de sus alimentos?',
                'en' => 'How did your food taste?',
            ],
        ],
        [
            'key' => 'drinks_taste',
            'type' => 'rating',
            'prompt' => [
                'es' => '¿Sabor de las bebidas?',
                'en' => 'How were the drinks?',
            ],
        ],
        [
            'key' => 'waiter_intro',
            'type' => 'yesno',
            'prompt' => [
                'es' => '¿El mesero se presentó con su nombre?',
                'en' => 'Did your server introduce themselves by name?',
            ],
        ],
        [
            'key' => 'how_found',
            'type' => 'choice',
            'group' => 'followup',
            'prompt' => [
                'es' => '¿Cómo nos conoció?',
                'en' => 'How did you hear about us?',
            ],
            'options' => [
                [
                    'key' => 'instagram',
                    'es' => 'Instagram',
                    'en' => 'Instagram',
                ],
                [
                    'key' => 'google',
                    'es' => 'Google',
                    'en' => 'Google',
                ],
                [
                    'key' => 'tripadvisor',
                    'es' => 'TripAdvisor',
                    'en' => 'TripAdvisor',
                ],
                [
                    'key' => 'youtube',
                    'es' => 'YouTube',
                    'en' => 'YouTube',
                ],
                [
                    'key' => 'tiktok',
                    'es' => 'TikTok',
                    'en' => 'TikTok',
                ],
                [
                    'key' => 'word_of_mouth',
                    'es' => 'Boca en boca',
                    'en' => 'Word of mouth',
                ],
                [
                    'key' => 'walking_by',
                    'es' => 'Pasando por la calle',
                    'en' => 'Walking by',
                ],
                [
                    'key' => 'radio',
                    'es' => 'Radio',
                    'en' => 'Radio',
                ],
                [
                    'key' => 'other',
                    'es' => 'Otro',
                    'en' => 'Other',
                    'other' => true,
                ],
            ],
        ],
        [
            'key' => 'since_when',
            'type' => 'choice',
            'group' => 'followup',
            'prompt' => [
                'es' => '¿Desde cuándo nos conocen?',
                'en' => 'How long have you known us?',
            ],
            'options' => [
                [
                    'key' => 'first_visit',
                    'es' => 'Es mi primera visita',
                    'en' => 'It\'s my first visit',
                ],
                [
                    'key' => 'lt_6m',
                    'es' => 'Menos de 6 meses',
                    'en' => 'Less than 6 months',
                ],
                [
                    'key' => '6m_1y',
                    'es' => '6 meses a 1 año',
                    'en' => '6 months to 1 year',
                ],
                [
                    'key' => '1y_3y',
                    'es' => '1 a 3 años',
                    'en' => '1 to 3 years',
                ],
                [
                    'key' => 'gt_3y',
                    'es' => 'Más de 3 años',
                    'en' => 'More than 3 years',
                ],
            ],
        ],
    ],
    'branches' => [
        [
            'slug' => 'versalles',
            'name' => 'Versalles',
            'is_default' => true,
            'address' => [
                'es' => 'Colonia Versalles, Puerto Vallarta',
                'en' => 'Versalles neighborhood, Puerto Vallarta',
            ],
            'phone' => '+523221780657',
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
                'reviews' => [
                    'google' => 'https://search.google.com/local/writereview?placeid=ChIJjx1EWktFIYQRT2k5qjniLmA',
                    'tripadvisor' => 'https://www.tripadvisor.com.mx/UserReviewEdit-g150793-d10132485-Reviews-Tuna_Azul-Puerto_Vallarta.html',
                ],
                'directions' => 'https://www.google.com/maps/search/?api=1&query=Tuna+Azul+Calle+Francisca+Rodriguez+155+Puerto+Vallarta',
            ],
        ],
    ],
    'waiters' => [],   // live in production's admin (Equipo), with their cards; not part of the seed
];
