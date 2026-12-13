<?php

namespace App\Support;

use App\Models\Restaurant;

/**
 * The admin's look for one restaurant, taken from its own design (restaurants.branding): the
 * light palette, its fonts and logo. The sidebar is the tap page's header band (logos are made
 * for it), buttons use its main colour. Without a restaurant (Marketing Sunflower's own pages,
 * or a design without palette) the admin keeps the sunflower look.
 *
 * Colours that carry text are checked: links and headings fall back to ink when the brand
 * colour doesn't reach 4.5:1 on the page.
 */
final class AdminTheme
{
    /** The sunflower defaults, as the same variables (layout.blade.php's :root). */
    public const SUNFLOWER = [
        'cream' => '#fff8e7', 'card-solid' => '#fffdf6', 'line' => '#efe3c8', 'field-line' => '#e4d5b4',
        'ink' => '#2b2118', 'muted' => '#7a6a58', 'seed' => '#3a2716', 'seed-2' => '#2e2014',
        'side-ink' => '#f1e3c6', 'side-head' => '#fff4d6', 'side-muted' => '#a8916d',
        'sun' => '#f5b700', 'sun-ink' => '#3a2716', 'sun-hover' => '#ffc61a', 'sun-deep' => '#e08e0b', 'sun-soft' => '#fff1c4',
        'link' => '#8a5a00', 'heading' => '#3a2716', 'glow-a' => '#ffe8a3', 'glow-b' => '#f7e3b5',
    ];

    public function __construct(
        public readonly ?Restaurant $restaurant,
        public readonly array $vars,
        public readonly ?string $logo,
        public readonly array $logoSize,
        public readonly array $badge,
        public readonly ?string $fontsUrl,
        public readonly string $display,
        public readonly string $body,
        public readonly ?string $icon,
    ) {}

    public static function for(?Restaurant $restaurant): self
    {
        $b = $restaurant ? (array) ($restaurant->branding ?? []) : [];
        $c = (array) ($b['colors'] ?? []);
        $need = ['bg', 'surface', 'ink', 'muted', 'line', 'band', 'band-ink', 'band-muted', 'sun', 'sun-ink'];
        $ok = $restaurant && count(array_filter($need, fn ($k) => Theme::isHex($c[$k] ?? null))) === count($need);

        if (! $ok) {
            return new self($restaurant, self::SUNFLOWER, null, [0, 0], [], null,
                '"Iowan Old Style","Palatino Linotype",Palatino,"Book Antiqua",Georgia,serif',
                'system-ui,-apple-system,"Segoe UI",Roboto,sans-serif', null);
        }

        $bg = $c['bg'];
        $surface = $c['surface'];
        $band = $c['band'];
        $sun = $c['sun'];
        $readable = fn (string $x, string $on) => Theme::contrast($x, $on) >= 4.5;
        $pick = function (array $options, string $on) use ($readable, $c) {
            foreach ($options as $o) {
                if (Theme::isHex($o) && $readable($o, $on)) {
                    return $o;
                }
            }

            return $c['ink'];
        };
        // The main colour as a highlight on the page (pills, focus): only when it shows on it.
        $accent = Theme::isHex($c['accent'] ?? null) ? $c['accent'] : $band;
        $sunOnPage = Theme::contrast($sun, $surface) >= 1.6 ? $sun : $accent;

        $vars = [
            'cream' => $bg, 'card-solid' => $surface, 'line' => $c['line'], 'field-line' => self::mix($c['line'], $c['ink'], .18),
            'ink' => $c['ink'], 'muted' => $readable($c['muted'], $surface) ? $c['muted'] : self::mix($c['muted'], $c['ink'], .4),
            'seed' => $band, 'seed-2' => self::mix($band, '#000000', .18),
            'side-ink' => $c['band-ink'], 'side-head' => $c['band-ink'], 'side-muted' => $c['band-muted'],
            'sun' => $sun, 'sun-ink' => Theme::isHex($c['sun-ink']) && Theme::contrast($c['sun-ink'], $sun) >= 4.5 ? $c['sun-ink'] : Theme::inkFor($sun),
            'sun-hover' => self::mix($sun, '#ffffff', .14), 'sun-deep' => $sunOnPage,
            'sun-soft' => self::mix($sunOnPage, $surface, .84),
            'link' => $pick([$accent, $band], $surface),
            'heading' => $pick([$band, $c['ink']], $bg),
            'glow-a' => self::mix($sunOnPage, $bg, .82), 'glow-b' => self::mix($band, $bg, .9),
        ];

        $fonts = (array) ($b['fonts'] ?? []);
        $fontsUrl = is_string($b['fonts_url'] ?? null) && str_starts_with($b['fonts_url'], 'https://fonts.googleapis.com/') ? $b['fonts_url'] : null;
        $logo = is_string($b['logo'] ?? null) && $b['logo'] !== '' ? $b['logo'] : null;

        return new self(
            $restaurant, $vars, $logo, (array) ($b['logo_size'] ?? [360, 292]),
            array_values(array_filter((array) ($b['logo_badge'] ?? []), 'is_string')),
            $fontsUrl,
            self::font($fonts['display'] ?? null, 'Georgia,serif'),
            self::font($fonts['body'] ?? null, 'system-ui,-apple-system,"Segoe UI",Roboto,sans-serif'),
            is_string($b['icon'] ?? null) ? $b['icon'] : null,
        );
    }

    public function branded(): bool
    {
        return $this->vars !== self::SUNFLOWER;
    }

    public function wideLogo(): bool
    {
        return ($this->logoSize[0] ?? 0) >= 2 * max(1, $this->logoSize[1] ?? 1);
    }

    /** ":root{--cream:#…;…}" (values are validated hex colours or fonts without < > { }). */
    public function css(): string
    {
        $out = '';
        foreach ($this->vars as $k => $v) {
            $out .= "--{$k}:{$v};";
        }

        return ':root{'.$out.'--serif:'.$this->display.';--body:'.$this->body.'}';
    }

    /** $a mixed toward $b by $t (0..1), hex in, hex out. */
    public static function mix(string $a, string $b, float $t): string
    {
        $pa = array_map(fn ($i) => hexdec(substr($a, $i, 2)), [1, 3, 5]);
        $pb = array_map(fn ($i) => hexdec(substr($b, $i, 2)), [1, 3, 5]);

        return '#'.implode('', array_map(fn ($x, $y) => str_pad(dechex((int) round($x + ($y - $x) * $t)), 2, '0', STR_PAD_LEFT), $pa, $pb));
    }

    private static function font(?string $stack, string $fallback): string
    {
        return is_string($stack) && $stack !== '' && ! preg_match('/[<>{};]/', $stack) ? $stack : $fallback;
    }
}
