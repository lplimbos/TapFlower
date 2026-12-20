<?php

namespace App\Support;

use App\Models\Restaurant;
use Illuminate\Support\Facades\Storage;

/**
 * A restaurant's printed card design: the designer's front and back art, plus where the three
 * things that change per card go on the back (waiter name, QR, printed code).
 *
 * Every card prints at the standard credit-card size (CR80), 85.6 × 54 mm, upright or lying down as the art is.
 * Art with other proportions is scaled to cover the card and centred: the excess is cut off
 * evenly on two sides (see crop()).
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
    /** The printed card, in mm. */
    public const LONG_MM = 85.6;

    public const SHORT_MM = 54.0;

    /**
     * family/bold: how PowerPoint names the font (the PPTX export). mid: from the baseline up to
     * the middle of a line of text, in ems (the PPTX text boxes are centred on it).
     */
    public const FONTS = [
        'kaushan' => ['file' => 'KaushanScript-Regular.ttf', 'label' => 'Manuscrita (Kaushan Script)', 'family' => 'Kaushan Script', 'bold' => false, 'mid' => 0.358],
        'montserrat-bold' => ['file' => 'Montserrat-Bold.ttf', 'label' => 'Montserrat negrita', 'family' => 'Montserrat', 'bold' => true, 'mid' => 0.343],
        'montserrat' => ['file' => 'Montserrat-SemiBold.ttf', 'label' => 'Montserrat seminegrita', 'family' => 'Montserrat SemiBold', 'bold' => false, 'mid' => 0.343],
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
        public readonly array $fields,
    ) {}

    public static function for(Restaurant $restaurant): ?self
    {
        $own = $restaurant->card_template ?? [];
        $builtIn = self::builtIn($restaurant->slug);
        $disk = Storage::disk('local');

        if (isset($own['front'], $own['back']) && $disk->exists($own['front']) && $disk->exists($own['back'])) {
            return new self($disk->path($own['front']), $disk->path($own['back']), $own['fields'] ?? self::DEFAULT_FIELDS);
        }
        if (! $builtIn) {
            return null;
        }

        return new self($builtIn['front'], $builtIn['back'], $own['fields'] ?? $builtIn['fields']);
    }

    public static function hasBuiltIn(Restaurant $restaurant): bool
    {
        return self::builtIn($restaurant->slug) !== null;
    }

    /** Upright card (54 wide) when the art is taller than wide, otherwise lying down (85.6 wide). */
    public function portrait(): bool
    {
        [$w, $h] = $this->artSize();

        return $h > $w;
    }

    public function widthMm(): float
    {
        return $this->portrait() ? self::SHORT_MM : self::LONG_MM;
    }

    public function heightMm(): float
    {
        return $this->portrait() ? self::LONG_MM : self::SHORT_MM;
    }

    /**
     * The part of the art that is cut off on each side to fit the card, as fractions of the art:
     * [x, y] means x of the width on the left and on the right, y of the height top and bottom.
     *
     * @return array{0: float, 1: float}
     */
    public function crop(): array
    {
        [$w, $h] = $this->artSize();
        $art = $h / $w;
        $card = $this->heightMm() / $this->widthMm();

        return $art > $card ? [0.0, (1 - $card / $art) / 2] : [(1 - $art / $card) / 2, 0.0];
    }

    /** How many mm of art are cut off on each of the two cut sides (0 when the art fits). */
    public function cropMm(): float
    {
        [$x, $y] = $this->crop();

        return $x > 0
            ? round($x * $this->widthMm() / (1 - 2 * $x), 1)
            : round($y * $this->heightMm() / (1 - 2 * $y), 1);
    }

    /** A point given as fractions of the art, as fractions of the printed card. */
    public function toCard(float $x, float $y): array
    {
        [$cx, $cy] = $this->crop();

        return [($x - $cx) / (1 - 2 * $cx), ($y - $cy) / (1 - 2 * $cy)];
    }

    /** @return array{0: int, 1: int} the back art's size in pixels */
    public function artSize(): array
    {
        [$w, $h] = getimagesize($this->back);

        return [$w, $h];
    }

    public static function fontPath(string $key): string
    {
        return resource_path('fonts/cards/'.self::font($key)['file']);
    }

    /** @return array{file: string, label: string, family: string, bold: bool, mid: float} */
    public static function font(string $key): array
    {
        return self::FONTS[$key] ?? self::FONTS['montserrat-bold'];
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
