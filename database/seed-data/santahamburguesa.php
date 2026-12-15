<?php

// Santa Hamburguesa (Valle Dorado, Bahía de Banderas): staging sample, 2026-12-10.
// Sources: santahamburguesa.com (menu data from its app bundle, photos, logo), Instagram @santahamburguesa.vd
// (bio: "Hamburguesas al carbón y más", lunes a sábado 5:30–11:00 pm, bread from @puertodona).
//  - Logo: their Logo-hamburguesa.png (1920x1080 on black), black turned into transparency (un-premultiplied,
//    so the neon glow keeps its look on any dark header) -> public/brand/santahamburguesa/logo.webp.
//    The Christmas variant (Santa hat, "By Puerto Dona") was only available at 150 px.
//  - Icon: the gold burger from the logo on black.
//  - Menu ON the tap page (content.menu): their site's menu. Photos are square food crops of their poster
//    images (menu/*.webp). Cochi Bendito has no photo (their site used a stock image). Typos fixed
//    (gástric -> gastrique, alineada -> aliñada). "Agua fresca LT" had a copy-paste description on their site
//    (soft drinks): left out.
//  - Santo Palomazo (content.events): guest chef every Sunday. **Every edition below is a SAMPLE** (invented
//    chefs and burgers, `sample` => true shows a note on the page): their real past editions aren't public
//    (Instagram posts need a login). Replace with their posts: one entry per Sunday, photo optional.
//  - 2026-12-14: street redesign (branding.style = street, new fonts and paper palette), see the branding notes.
// PLACEHOLDERS (not confirmed by the client): Palomazo editions, start time, WhatsApp (none listed).

$p = fn (string $es, ?string $en = null) => ['es' => $es, 'en' => $en ?? $es];
$m = fn (string $file) => "/brand/santahamburguesa/menu/{$file}.webp";

return [
    'slug' => 'santahamburguesa',
    'environments' => ['staging'],  // sample: tap:import refuses it on production
    'name' => 'Santa Hamburguesa',
    'branding' => [
        'title' => ['es' => 'Santa Hamburguesa · Hamburguesas al carbón', 'en' => 'Santa Hamburguesa · Charcoal-grilled burgers'],
        'tagline' => 'HAMBURGUESAS AL CARBÓN',
        'logo' => '/brand/santahamburguesa/logo.webp',
        'logo_size' => [600, 300],
        'icon' => '/brand/santahamburguesa/icon.png',
        'apple_icon' => '/brand/santahamburguesa/apple-icon.png',
        'mode' => 'auto',
        // Street redesign (owner request 2026-12-14, "a street design like Los Morros Bichis"): the "street"
        // style (rótulo lettering, aged paper, perforated stamp cards, sticker photos, flame and star doodles).
        // Same approach as the Morros Bichis rótulo menu, but Santa's own inks (black, neon red, gold from the
        // logo) and its own type, so the two clients never look alike.
        'style' => 'street',
        'edge' => 'check',               // the street style draws its own perforated edges
        'script' => ['Hamburguesas al carbón', 'y más'],   // their Instagram bio
        'fonts_url' => 'https://fonts.googleapis.com/css2?family=Shrikhand&family=Damion&family=Barlow+Condensed:wght@600;700&family=Barlow:ital,wght@0,400;0,600;0,700;1,400&display=swap',
        'fonts' => [
            'display' => '"Shrikhand", "Arial Black", Impact, sans-serif',     // brushy sign-painter (rótulo) lettering
            'label' => '"Barlow Condensed", "Arial Narrow", sans-serif',       // dish names, prices, tabs
            'body' => '"Barlow", system-ui, -apple-system, "Segoe UI", sans-serif',
            'script' => '"Damion", "Segoe Script", "Brush Script MT", cursive', // painted script, like the logo's "Santa"
        ],
        // Header always black (the logo's ground). Neon red + gold from the logo, on aged cream paper.
        // sun = red ink (cards, tabs, lettering), fin = gold, band = black, surface = light paper card.
        'colors' => [
            'bg' => '#efe4cb', 'surface' => '#fbf5e7', 'ink' => '#1b1512', 'muted' => '#5f5144',
            'line' => '#dccdaa', 'wave' => '#d91f2b', 'band' => '#0f0d0c', 'band-ink' => '#fdf6ec',
            'band-muted' => '#c2b8aa', 'accent' => '#b8121f', 'fin' => '#e0b74f', 'sun' => '#d91f2b',
            'sun-ink' => '#ffffff', 'foam' => '#3aa76d', 'chip' => '#e6d8b9', 'glow' => 'rgba(255,77,87,.30)',
        ],
        'colors_dark' => [
            'bg' => '#17130f', 'surface' => '#241d17', 'ink' => '#f4ead8', 'muted' => '#b8a992',
            'line' => '#3a3028', 'wave' => '#ff4d57', 'band' => '#000000', 'band-ink' => '#fdf6ec',
            'band-muted' => '#b3aca2', 'accent' => '#ff6b73', 'fin' => '#e2c068', 'sun' => '#e02b36',
            'sun-ink' => '#ffffff', 'foam' => '#5ec28c', 'chip' => '#2f271f', 'glow' => 'rgba(255,77,87,.34)',
        ],
        // Neon red, gold, cream: all reach 3:1 against the black header.
        'accent_choices' => ['#d91f2b', '#e0b74f', '#fdf6ec'],
    ],
    'enabled_blocks' => ['menu', 'events', 'survey', 'reviews', 'branches'],
    // What this restaurant has (Agencia → Módulos). 'reports' is paid.
    'modules' => ['menu', 'events', 'survey', 'reviews', 'branches'],
    'links' => [
        'menu' => null,
        'social' => [
            ['id' => 'instagram', 'url' => 'https://www.instagram.com/santahamburguesa.vd/', 'handle' => '@santahamburguesa.vd'],
        ],
        'wifi' => ['enabled' => false, 'ssid' => null, 'password' => null],
    ],
    'content' => [
        'menu' => [
            ['id' => 'hamburguesas', 'title' => $p('Hamburguesas', 'Burgers'), 'note' => $p('Al carbón, en pan de @puertodona.', 'Charcoal-grilled, on @puertodona bread.'), 'items' => [
                ['name' => 'Santa Deli', 'price' => 65, 'photo' => $m('santa-deli'), 'tag' => $p('Oferta especial', 'Special offer'),
                    'desc' => $p('Carne de res, pan artesanal, mayonesa de ajo rostizado, queso cheddar, tomate y cebolla.', 'Beef patty, artisan bun, roasted-garlic mayo, cheddar, tomato and onion.')],
                ['name' => 'Santo Toribio', 'price' => 155, 'photo' => $m('santo-toribio'),
                    'desc' => $p('180 g de carne, queso cheddar, mermelada de tocino, mayonesa de ajo rostizado, jitomate, cebolla y lechuga.', '180 g beef, cheddar, bacon jam, roasted-garlic mayo, tomato, onion and lettuce.')],
                ['name' => 'San Pancho', 'price' => 165, 'photo' => $m('san-pancho'),
                    'desc' => $p('200 g de camarón y pimiento molido, ensalada de col, macha de jengibre, mayonesa de ajo rostizado y encurtido.', '200 g shrimp and bell pepper patty, coleslaw, ginger salsa macha, roasted-garlic mayo and pickles.')],
                ['name' => 'Cochi Bendito', 'price' => 155,
                    'desc' => $p('180 g de cachete de cerdo confitado, gastrique de tomate, cebolla morada, cilantro y zanahoria aliñada con limón y sal.', '180 g confit pork cheek, tomato gastrique, red onion, cilantro and carrot dressed with lime and salt.')],
                ['name' => 'Santo Gallo', 'price' => 155, 'photo' => $m('santo-gallo'),
                    'desc' => $p('180 g de pierna y muslo de pollo empanizado, cebolla morada, zanahoria, col morada y aderezo ranch.', '180 g breaded chicken leg and thigh, red onion, carrot, red cabbage and ranch dressing.')],
                ['name' => 'San Chamo', 'price' => 155, 'photo' => $m('san-chamo'),
                    'desc' => $p('180 g de chamorro con adobo de birria, cebolla morada encurtida y habanero con toques de orégano.', '180 g pork shank in birria adobo, pickled red onion and habanero with a touch of oregano.')],
            ]],
            ['id' => 'antojadon', 'title' => $p('Santo Antojadon', 'Snacks & more'), 'items' => [
                ['name' => 'Dogo norteño', 'price' => 109, 'photo' => $m('dogo-norteno'),
                    'desc' => $p('Pan artesanal, salchicha de res, mayonesa de ajo, jitomate, mermelada de tocino, mostaza y un salteado de cebolla y chile güero.', 'Artisan bun, beef sausage, garlic mayo, tomato, bacon jam, mustard and sautéed onion with güero chile.')],
                ['name' => 'Choripán', 'price' => 109, 'photo' => $m('choripan'),
                    'desc' => $p('Pan artesanal, chimichurri de miso, mayonesa de ajo, chorizo, queso cheddar y perejil.', 'Artisan bread, miso chimichurri, garlic mayo, chorizo, cheddar and parsley.')],
                ['name' => $p('Pizza individual', 'Personal pizza'), 'price' => 165, 'photo' => $m('pizza-pepperoni'),
                    'desc' => $p('Salsa de tomate ahumada, queso cheddar, cebolla morada y cilantro aliñados con aceite de ajo y balsámico. Margarita, boneless de pollo o vegetariana.', 'Smoked tomato sauce, cheddar, red onion and cilantro dressed with garlic oil and balsamic. Margherita, chicken boneless or vegetarian.')],
                ['name' => 'Melisiosos', 'price' => 135, 'photo' => $m('melisiosos'),
                    'desc' => $p('Boneless con la salsa que elijas: BBQ de arándano 🔥, naturales, búfalo 🔥🔥 o habanero 🔥🔥🔥.', 'Boneless wings in your choice of sauce: cranberry BBQ 🔥, plain, buffalo 🔥🔥 or habanero 🔥🔥🔥.')],
                ['name' => $p('Zanahoria macha', 'Carrots in salsa macha'), 'price' => 85, 'photo' => $m('zanahoria-macha-jengibre'),
                    'desc' => $p('Bastones de zanahoria al carbón adobados con salsa macha de jengibre.', 'Charcoal-grilled carrot sticks in ginger salsa macha.')],
            ]],
            ['id' => 'promociones', 'title' => $p('Promociones', 'Deals'), 'items' => [
                ['name' => 'Santa Deli', 'price' => 65, 'photo' => $m('santa-deli'), 'tag' => $p('Oferta especial', 'Special offer'),
                    'desc' => $p('Nuestra hamburguesa clásica a precio especial.', 'Our classic burger at a special price.')],
                ['name' => $p('Pizza grande de chorizo', 'Large chorizo pizza'), 'price' => 110, 'photo' => $m('pizza-grande'),
                    'desc' => $p('Pizza grande con chorizo, pimiento, cebolla y queso.', 'Large pizza with chorizo, bell pepper, onion and cheese.')],
                ['name' => $p('Pizza grande de pepperoni', 'Large pepperoni pizza'), 'price' => 110, 'photo' => $m('pizza-grande'),
                    'desc' => $p('Pizza grande con pepperoni, pimiento, cebolla y queso.', 'Large pizza with pepperoni, bell pepper, onion and cheese.')],
            ]],
            ['id' => 'bebidas', 'title' => $p('Bebidas', 'Drinks'), 'items' => [
                ['name' => $p('Agua fresca (1 litro)', 'Agua fresca (1 liter)'), 'price' => 45],
                ['name' => 'Coca-Cola', 'price' => 30],
                ['name' => 'Té Arizona', 'price' => 30, 'desc' => $p('Té verde, mango, kiwi-fresa o sandía.', 'Green tea, mango, kiwi-strawberry or watermelon.')],
                ['name' => $p('Malteada', 'Milkshake'), 'price' => 45, 'desc' => $p('Chocolate o vainilla.', 'Chocolate or vanilla.')],
                ['name' => $p('Agua mineral', 'Sparkling water'), 'price' => 30],
                ['name' => $p('Limonada natural', 'Fresh lemonade'), 'price' => 30],
                ['name' => $p('Naranjada natural', 'Fresh orangeade'), 'price' => 30],
                ['name' => $p('Café', 'Coffee'), 'price' => 30],
                ['name' => 'Affogato', 'price' => 45, 'desc' => $p('Café con helado de vainilla.', 'Coffee poured over vanilla ice cream.')],
            ]],
        ],
        'events' => [
            'id' => 'palomazo',
            'title' => 'Santo Palomazo',
            'kicker' => $p('Cada domingo · chef invitado', 'Every Sunday · guest chef'),
            'intro' => $p('Un chef invitado toma nuestra parrilla y crea una hamburguesa de una sola noche. Cuando se acaba, pasa a la colección.', 'A guest chef takes over our grill and creates a one-night-only burger. When it’s gone, it joins the collection.'),
            'time' => '17:30',
            'sample' => true,    // SAMPLE editions (see the header): shows "Vista de ejemplo" on the page
            'labels' => ['next' => $p('Próximo palomazo', 'Next palomazo'), 'library' => $p('La colección', 'The collection')],
            'editions' => [
                ['no' => 1, 'date' => '2026-09-20', 'burger' => 'La Bendita Birria', 'chef' => 'Chef Lupita Ramos', 'chef_note' => $p('cocina tapatía', 'Guadalajara cooking'),
                    'desc' => $p('Res al carbón bañada en birria, queso Oaxaca dorado, cebolla y cilantro, con consomé para dipear.', 'Charcoal beef soaked in birria, crispy Oaxaca cheese, onion and cilantro, with consommé for dipping.'),
                    'tags' => [$p('Birria'), $p('Consomé', 'Consommé')]],
                ['no' => 2, 'date' => '2026-09-27', 'burger' => 'Pastor Celestial', 'chef' => 'Chef Iván Ortega', 'chef_note' => $p('taquero de trompo', 'trompo taquero'),
                    'desc' => $p('Cerdo al pastor del trompo, piña asada y salsa verde cremosa.', 'Al pastor pork off the spit, grilled pineapple and creamy salsa verde.'),
                    'tags' => [$p('Al pastor'), $p('Piña', 'Pineapple')]],
                ['no' => 3, 'date' => '2026-10-04', 'burger' => 'Mar y Tierra', 'chef' => 'Chef Daniela Cruz', 'chef_note' => $p('cocina del Pacífico', 'Pacific coast cooking'),
                    'desc' => $p('Res y camarón zarandeado, mayonesa de chipotle y pepino curtido.', 'Beef and zarandeado shrimp, chipotle mayo and pickled cucumber.'),
                    'tags' => [$p('Camarón', 'Shrimp'), $p('Chipotle')]],
                ['no' => 4, 'date' => '2026-10-11', 'burger' => 'La Ahumada', 'chef' => 'Chef Rodrigo Vela', 'chef_note' => $p('parrilla y ahumados', 'grill & smokehouse'),
                    'desc' => $p('Brisket ahumado 12 horas, cheddar, cebolla caramelizada y BBQ de tamarindo.', '12-hour smoked brisket, cheddar, caramelized onion and tamarind BBQ.'),
                    'tags' => [$p('Brisket'), $p('Tamarindo', 'Tamarind')]],
                ['no' => 5, 'date' => '2026-10-18', 'burger' => 'Mole de Domingo', 'chef' => 'Chef Abril Mendoza', 'chef_note' => $p('cocina poblana', 'Puebla cooking'),
                    'desc' => $p('Pollo crujiente, mole poblano, ajonjolí tostado y queso fresco.', 'Crispy chicken, mole poblano, toasted sesame and queso fresco.'),
                    'tags' => [$p('Mole'), $p('Pollo', 'Chicken')]],
                ['no' => 6, 'date' => '2026-10-25', 'burger' => 'Aguachile Smash', 'chef' => 'Chef Marco Ibarra', 'chef_note' => $p('mariscos de Nayarit', 'Nayarit seafood'),
                    'desc' => $p('Smash de res con aguachile verde, pepino, cebolla morada y chiltepín.', 'Beef smash with green aguachile, cucumber, red onion and chiltepín.'),
                    'tags' => [$p('Aguachile'), $p('Picante', 'Spicy')]],
                ['no' => 7, 'date' => '2026-11-01', 'burger' => 'Pan de Muerto', 'chef' => 'Chef Sofía Paredes', 'chef_note' => $p('panadería', 'bakery'),
                    'desc' => $p('En pan de muerto: res, queso de cabra y cebolla caramelizada con naranja.', 'On pan de muerto: beef, goat cheese and orange-caramelized onion.'),
                    'tags' => [$p('Día de Muertos', 'Day of the Dead')]],
                ['no' => 8, 'date' => '2026-11-08', 'burger' => 'La Coreana', 'chef' => 'Chef Daniel Kim', 'chef_note' => $p('cocina coreana', 'Korean cooking'),
                    'desc' => $p('Res glaseada con gochujang, kimchi, huevo estrellado y ajonjolí.', 'Gochujang-glazed beef, kimchi, fried egg and sesame.'),
                    'tags' => [$p('Kimchi'), $p('Huevo', 'Egg')]],
                ['no' => 9, 'date' => '2026-11-15', 'burger' => 'Cochinita del Sur', 'chef' => 'Chef Mauricio Canché', 'chef_note' => $p('cocina yucateca', 'Yucatán cooking'),
                    'desc' => $p('Cochinita pibil, cebolla en habanero y frijol colado.', 'Cochinita pibil, habanero onions and refried black beans.'),
                    'tags' => [$p('Cochinita'), $p('Habanero')]],
                ['no' => 10, 'date' => '2026-11-22', 'burger' => 'La Trufada', 'chef' => 'Chef Andrés Villalobos', 'chef_note' => $p('cocina de autor', 'chef’s table'),
                    'desc' => $p('Hongos salteados, aceite de trufa, gruyère y arúgula.', 'Sautéed mushrooms, truffle oil, gruyère and arugula.'),
                    'tags' => [$p('Trufa', 'Truffle'), $p('Hongos', 'Mushrooms')]],
                ['no' => 11, 'date' => '2026-11-29', 'burger' => 'Tlayuda Burger', 'chef' => 'Chef Itzel Ruiz', 'chef_note' => $p('cocina oaxaqueña', 'Oaxacan cooking'),
                    'desc' => $p('Tasajo, asiento, quesillo y salsa de chile pasilla oaxaqueño.', 'Tasajo, asiento, quesillo and Oaxacan pasilla salsa.'),
                    'tags' => [$p('Oaxaca'), $p('Quesillo')]],
                ['no' => 12, 'date' => '2026-12-06', 'burger' => 'La Navideña', 'chef' => 'Chef Renata Gil', 'chef_note' => $p('cocina de temporada', 'seasonal cooking'),
                    'desc' => $p('Pierna adobada, ensalada de manzana y aderezo de arándano.', 'Adobo pork leg, apple salad and cranberry dressing.'),
                    'tags' => [$p('Navidad', 'Christmas')]],
                ['no' => 13, 'date' => '2026-12-13', 'burger' => 'La Chilanga', 'chef' => 'Chef Óscar Medina', 'chef_note' => $p('taquería de la CDMX', 'Mexico City taquería'),
                    'desc' => $p('Suadero y longaniza al carbón, salsa verde cruda, cebolla asada y cilantro.', 'Charcoal suadero and longaniza, raw salsa verde, grilled onion and cilantro.'),
                    'tags' => [$p('Suadero'), $p('Salsa verde')]],
                ['no' => 14, 'date' => '2026-12-20', 'burger' => 'La Posada', 'chef' => 'Chef Valeria Soto', 'chef_note' => $p('cocina de temporada', 'seasonal cooking'),
                    'desc' => $p('Res, queso de rancho, romeritos en mole y tortilla crujiente.', 'Beef, ranch cheese, romeritos in mole and crispy tortilla.'),
                    'tags' => [$p('Navidad', 'Christmas')]],
            ],
        ],
    ],
    'texts' => [
        'reviews_title' => ['es' => '¿Qué tal estuvo?', 'en' => 'How was it?'],
        'branches_title' => ['es' => 'Visítanos', 'en' => 'Visit us'],
        'branches_sub' => ['es' => 'Lunes a sábado · 5:30 a 11:00 pm', 'en' => 'Monday to Saturday · 5:30 to 11:00 pm'],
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
            'slug' => 'valle-dorado',
            'name' => 'Santa Hamburguesa',
            'is_default' => true,
            'address' => ['es' => 'Valle Nacional 185, Valle Dorado', 'en' => '185 Valle Nacional, Valle Dorado'],
            'phone' => '+52 322 103 2020',
            'links' => [
                // Their Google Business share link (opens the profile with "Write a review").
                'reviews' => ['google' => 'https://share.google/Oq89R4yq1ig4lqseq'],
                'directions' => 'https://www.google.com/maps/search/?api=1&query=Santa+Hamburguesa%2C+Valle+Nacional+185%2C+Valle+Dorado',
            ],
        ],
    ],
    'waiters' => [],
];
