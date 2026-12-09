<?php

namespace App\Support;

use App\Models\Restaurant;
use Illuminate\Support\Facades\Storage;

/**
 * A restaurant's printed card design: the designer's front and back art, plus where the three
 * things that change per card go on the back (waiter name, QR, printed code).
 *
 * Field positions are fractions of the card (0–1), so they don't depend on image resolution:
 *   name, code  x, y, w, h (h = text size), font, color, align (left|center)
 *   qr          x, y, w (a square white box; the QR and its quiet zone go inside)
 *
 * Art uploaded in the admin lives on the private disk and is recorded in
 * restaurants.card_template. A restaurant without one uses the built-in design in
 * database/seed-data/cards/{slug}/ if there is one.
 */
final class CardTemplate
{
    public const FONTS = [
        'kaushan' => ['file' => 'KaushanScript-Regular.ttf', 'label' => 'Manuscrita (Kaushan Script)'],
        'montserrat-bold' => ['file' => 'Montserrat-Bold.ttf', 'label' => 'Montserrat negrita'],
        'montserrat' => ['file' => 'Montserrat-SemiBold.ttf', 'label' => 'Montserrat seminegrita'],
    ];

    /** Where the fields start on newly uploaded art, to be dragged into place. */
    public const DEFAULT_FIELDS = [
        'name' => ['x' => 0.15, 'y' => 0.36, 'w' => 0.70, 'h' => 0.07, 'font' => 'montserrat-bold', 'color' => '#111111', 'align' => 'center'],
        'qr' => ['x' => 0.30, 'y' => 0.50, 'w' => 0.40],
        'code' => ['x' => 0.25, 'y' => 0.77, 'w' => 0.50, 'h' => 0.03, 'font' => 'montserrat-bold', 'color' => '#111111', 'align' => 'center'],
    ];

    /**
     * @param  string  $front  absolute path of the front art
     * @param  string  $back  absolute path of the back art
     * @param  array<string, array<string, mixed>>  $fields
     */
    private function __construct(
        public readonly string $front,
        public readonly string $back,
        public readonly float $widthMm,
        public readonly array $fields,
    ) {}

    public static function for(Restaurant $restaurant): ?self
    {
        $own = $restaurant->card_template ?? [];
        $builtIn = self::builtIn($restaurant->slug);
        $disk = Storage::disk('local');

        if (isset($own['front'], $own['back']) && $disk->exists($own['front']) && $disk->exists($own['back'])) {
            return new self($disk->path($own['front']), $disk->path($own['back']), (float) $own['width_mm'], $own['fields'] ?? self::DEFAULT_FIELDS);
        }
        if (! $builtIn) {
            return null;
        }

        return new self($builtIn['front'], $builtIn['back'], (float) $builtIn['width_mm'], $own['fields'] ?? $builtIn['fields']);
    }

    public static function hasBuiltIn(Restaurant $restaurant): bool
    {
        return self::builtIn($restaurant->slug) !== null;
    }

    public function heightMm(): float
    {
        [$w, $h] = getimagesize($this->back);

        return round($this->widthMm * $h / $w, 2);
    }

    public static function fontPath(string $key): string
    {
        return resource_path('fonts/cards/'.(self::FONTS[$key] ?? self::FONTS['montserrat-bold'])['file']);
    }

    private static function builtIn(string $slug): ?array
    {
        $dir = database_path("seed-data/cards/{$slug}");
        if (! is_file("{$dir}/layout.php")) {
            return null;
        }

        return (require "{$dir}/layout.php") + ['front' => "{$dir}/front.jpg", 'back' => "{$dir}/back.jpg"];
    }
}
