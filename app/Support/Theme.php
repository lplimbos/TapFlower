<?php

namespace App\Support;

/**
 * A restaurant's design ("theme") lives in restaurants.branding. Marketing Sunflower / Claude
 * designs it at onboarding (database/seed-data/{slug}.php); owners may then change a few safe
 * parts in Admin → Diseño. branding_original keeps the designed version for "Restaurar".
 *
 * Keys used by the tap page:
 *  colors / colors_dark   palette tokens (bg, surface, ink, muted, line, wave, band, band-ink,
 *                         band-muted, accent, fin, sun, sun-ink, foam, chip, glow)
 *  mode                   auto (light + dark by the phone) | light | dark
 *  edge                   wave | check | none  (hero bottom edge and section dividers)
 *  logo / logo_size       image; without it logo_badge (lines in a round badge) or the name
 *  hero_image / hero_size / hero_position   optional photo behind the header
 *  hero_layout            banner (default: photo at the top of the header) | background (photo fixed
 *                         behind the whole page, compact header: more of the page shows at once)
 *  style                  default | street (Mexican rótulo street look: sign-painter lettering with offset
 *                         shadows, aged-paper grain, perforated "stamp" cards for the menu, sticker photos and
 *                         hand-drawn doodles; resources/views/tap/styles/street.blade.php). Designer-set only.
 *  accent_choices         main-colour shades the designer picked for the owner to choose from
 *  fonts / fonts_url, tagline, script, footer_art, icon, apple_icon, title
 *                         fonts: display, body, script, label (optional: short labels, names, prices;
 *                         defaults to body)
 */
final class Theme
{
    public const MODES = ['auto' => 'Automático (según el teléfono)', 'light' => 'Claro', 'dark' => 'Oscuro'];

    public const EDGES = ['wave' => 'Ondas', 'check' => 'Cuadros', 'none' => 'Líneas simples'];

    /** Page styles (a whole look on top of the palette). Designer-set in the seed file, not in Admin → Diseño. */
    public const STYLES = ['default' => 'Clásico', 'street' => 'Callejero (rótulo)'];

    /** Where the photo is anchored when it's cropped: "x% y%". */
    public const POSITIONS = [
        '50% 20%' => 'Arriba', '50% 40%' => 'Centro', '50% 75%' => 'Abajo',
        '20% 40%' => 'Izquierda', '80% 40%' => 'Derecha',
    ];

    /** Minimum contrast of the main colour against the header background (WCAG, large text/UI). */
    public const MIN_CONTRAST = 3.0;

    public static function mode(array $branding): string
    {
        $mode = $branding['mode'] ?? 'auto';
        if (! isset(self::MODES[$mode])) {
            $mode = 'auto';
        }
        if ($mode !== 'light' && empty($branding['colors_dark'])) {
            return $mode === 'dark' ? 'dark' : 'light';
        }

        return $mode;
    }

    public static function edge(array $branding): string
    {
        $edge = $branding['edge'] ?? 'wave';

        return isset(self::EDGES[$edge]) ? $edge : 'wave';
    }

    public static function style(array $branding): string
    {
        $style = $branding['style'] ?? 'default';

        return is_string($style) && isset(self::STYLES[$style]) ? $style : 'default';
    }

    public static function isHex(?string $value): bool
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1;
    }

    /** Relative luminance of #rrggbb (WCAG 2). */
    public static function luminance(string $hex): float
    {
        $c = array_map(fn ($i) => hexdec(substr($hex, $i, 2)) / 255, [1, 3, 5]);
        $c = array_map(fn ($v) => $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, $c);

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    public static function contrast(string $a, string $b): float
    {
        [$hi, $lo] = [max(self::luminance($a), self::luminance($b)), min(self::luminance($a), self::luminance($b))];

        return ($hi + 0.05) / ($lo + 0.05);
    }

    /** Black or white text, whichever reads better on $bg. */
    public static function inkFor(string $bg): string
    {
        return self::contrast($bg, '#000000') >= self::contrast($bg, '#ffffff') ? '#1a1206' : '#ffffff';
    }

    /**
     * A neutral starting design for a new restaurant (sunflower palette), until its own design
     * is made. Light and dark palettes, wave edges, the name as a round badge.
     */
    public static function starter(string $name): array
    {
        $words = preg_split('/\s+/', trim($name)) ?: [$name];

        return [
            'title' => ['es' => $name, 'en' => $name],
            'tagline' => null,
            'logo_badge' => array_slice(count($words) > 1 ? [$words[0], implode(' ', array_slice($words, 1))] : [$name], 0, 2),
            'mode' => 'auto',
            'edge' => 'wave',
            'fonts' => [
                'display' => 'Georgia, "Times New Roman", serif',
                'body' => 'system-ui, -apple-system, "Segoe UI", sans-serif',
                'script' => 'Georgia, serif',
            ],
            'colors' => [
                'bg' => '#fff8e7', 'surface' => '#ffffff', 'ink' => '#2b2118', 'muted' => '#7a6a58',
                'line' => '#efe3c8', 'wave' => '#e8cf8e', 'band' => '#3a2716', 'band-ink' => '#fff4d6',
                'band-muted' => '#cdb68f', 'accent' => '#b3402a', 'fin' => '#ffcf3f', 'sun' => '#f5b700',
                'sun-ink' => '#1a1206', 'foam' => '#4e7d3a', 'chip' => '#f6ecd2', 'glow' => 'rgba(245,183,0,.35)',
            ],
            'colors_dark' => [
                'bg' => '#1d150d', 'surface' => '#2a1f14', 'ink' => '#f6ead2', 'muted' => '#bba585',
                'line' => '#3d2d1c', 'wave' => '#5a4326', 'band' => '#140e08', 'band-ink' => '#fff4d6',
                'band-muted' => '#bba585', 'accent' => '#ff8160', 'fin' => '#ffcf3f', 'sun' => '#f5b700',
                'sun-ink' => '#1a1206', 'foam' => '#7fb366', 'chip' => '#35281a', 'glow' => 'rgba(245,183,0,.3)',
            ],
            'accent_choices' => ['#f5b700', '#e08e0b', '#4e7d3a', '#b3402a'],
        ];
    }
}
