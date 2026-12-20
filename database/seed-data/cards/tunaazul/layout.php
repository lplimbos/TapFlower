<?php

// Built-in card design for Tuna Azul: the designer's 46 x 76 mm card (3 mm bleed) with the
// Spanish + English wording, blank where the name, QR and code go. front.jpg / back.jpg are
// 600 dpi. Positions are fractions of the art (see App\Support\CardTemplate).
// Cards now print at 54 x 85.6 mm: this art is a little taller, so about 1.8 mm are cut off
// at the top and at the bottom.
return [
    'fields' => [
        'name' => ['x' => 0.1580, 'y' => 0.3857, 'w' => 0.6919, 'h' => 0.0689, 'font' => 'kaushan', 'color' => '#10263f', 'align' => 'center'],
        'qr' => ['x' => 0.1230, 'y' => 0.5208, 'w' => 0.3613],
        'code' => ['x' => 0.5151, 'y' => 0.6983, 'w' => 0.3459, 'h' => 0.0288, 'font' => 'montserrat-bold', 'color' => '#f08a2c', 'align' => 'left'],
    ],
];
