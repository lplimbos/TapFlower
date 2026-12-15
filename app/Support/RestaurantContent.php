<?php

namespace App\Support;

use App\Models\Restaurant;
use Carbon\CarbonImmutable;

/**
 * Content shown on the tap page itself, from restaurants.content (data, not code):
 *
 *  menu    list of sections: id, title, note?, hidden?, items[]: uid?, name, desc?, price?, photo?, tag?, hidden?, sold_out?
 *          Edited in Admin → Menú (App\Http\Controllers\Admin\MenuController). Hidden sections and dishes
 *          are left out of the page; sold-out dishes show with a note.
 *  menu_mode  'page' (the menu above on the tap page) or 'link' (a button to links.menu, e.g. an external
 *          menu the client prefers). Without it: 'page' when there is a menu, otherwise 'link'.
 *  events  a recurring series (e.g. Santa Hamburguesa's "Santo Palomazo", a guest chef every Sunday):
 *          title, kicker?, intro?, time?, sample?, labels?{next, library}, editions[]: no, date (Y-m-d),
 *          chef, chef_url?, chef_note?, burger, desc?, photo?, tags[]?, color?, uid?
 *          Edited in Admin → Eventos (EventsController), where burger is the event's title and chef its guest.
 *          The first edition dated today or later is "next"; earlier ones form the library, newest first,
 *          so a dated post moves into the library by itself once its day has passed.
 *
 * Bilingual fields take a string or ['es' => .., 'en' => ..]. Everything is cleaned here: unknown keys
 * are dropped, photos must be site paths or https URLs, colours must be hex.
 */
class RestaurantContent
{
    /** @return list<array{id: string, title: array, note: ?array, items: list<array>}> */
    public static function menu(Restaurant $restaurant): array
    {
        $out = [];
        foreach ((array) (($restaurant->content ?? [])['menu'] ?? []) as $i => $section) {
            if (! is_array($section) || ! empty($section['hidden']) || ! ($title = self::pair($section['title'] ?? null))) {
                continue;
            }
            $items = [];
            foreach ((array) ($section['items'] ?? []) as $item) {
                if (! is_array($item) || ! empty($item['hidden']) || ! ($name = self::pair($item['name'] ?? null))) {
                    continue;
                }
                $items[] = [
                    'name' => $name,
                    'desc' => self::pair($item['desc'] ?? null),
                    'price' => self::price($item['price'] ?? null),
                    'photo' => self::url($item['photo'] ?? null),
                    'tag' => self::pair($item['tag'] ?? null),
                    'sold_out' => ! empty($item['sold_out']),
                ];
            }
            if ($items) {
                $out[] = ['id' => self::slug($section['id'] ?? '', 'sec-'.$i), 'title' => $title, 'note' => self::pair($section['note'] ?? null), 'items' => $items];
            }
        }

        return $out;
    }

    /** 'page' (menu on the tap page) or 'link' (button to links.menu). */
    public static function menuMode(Restaurant $restaurant): string
    {
        $mode = ($restaurant->content ?? [])['menu_mode'] ?? null;

        return in_array($mode, ['page', 'link'], true) ? $mode : (self::menu($restaurant) ? 'page' : 'link');
    }

    /** @return ?array{id: string, title: array, kicker: ?array, intro: ?array, time: ?string, sample: bool, labels: array, next: ?array, past: list<array>} */
    public static function series(Restaurant $restaurant, ?CarbonImmutable $now = null): ?array
    {
        $ev = ($restaurant->content ?? [])['events'] ?? null;
        if (! is_array($ev) || ! ($title = self::pair($ev['title'] ?? null))) {
            return null;
        }
        $today = ($now ?? CarbonImmutable::now($restaurant->timezone ?: config('app.timezone')))->startOfDay();
        $editions = [];
        foreach ((array) ($ev['editions'] ?? []) as $e) {
            if (! is_array($e) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($e['date'] ?? '')) || ! ($burger = self::pair($e['burger'] ?? null))) {
                continue;
            }
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $e['date'], $today->timezone);
            if (! $date) {
                continue;
            }
            $editions[] = [
                'no' => max(0, (int) ($e['no'] ?? 0)),
                'date' => $date,
                'when' => self::dateLabel($date),
                'short' => ['es' => self::fmt($date, 'es', 'j M Y'), 'en' => self::fmt($date, 'en', 'M j, Y')],
                'chef' => self::pair($e['chef'] ?? null),
                'chef_url' => self::url($e['chef_url'] ?? null, httpsOnly: true),
                'chef_note' => self::pair($e['chef_note'] ?? null),
                'burger' => $burger,
                'desc' => self::pair($e['desc'] ?? null),
                'photo' => self::url($e['photo'] ?? null),
                'tags' => array_values(array_filter(array_map([self::class, 'pair'], (array) ($e['tags'] ?? [])))),
                'color' => Theme::isHex($e['color'] ?? null) ? $e['color'] : null,
            ];
        }
        usort($editions, fn ($a, $b) => $a['date'] <=> $b['date']);
        $upcoming = array_values(array_filter($editions, fn ($e) => $e['date'] >= $today));
        $past = array_reverse(array_values(array_filter($editions, fn ($e) => $e['date'] < $today)));
        $time = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) ($ev['time'] ?? '')) ? $ev['time'] : null;

        return [
            'id' => self::slug($ev['id'] ?? '', 'events'),
            'title' => $title,
            'kicker' => self::pair($ev['kicker'] ?? null),
            'intro' => self::pair($ev['intro'] ?? null),
            'time' => $time ? self::pair($today->setTimeFromTimeString($time)->format('g:i').' '.$today->setTimeFromTimeString($time)->format('a')) : null,
            'sample' => (bool) ($ev['sample'] ?? false),
            'labels' => [
                'next' => self::pair(($ev['labels'] ?? [])['next'] ?? null) ?? ['es' => __('tap.events_next', [], 'es'), 'en' => __('tap.events_next', [], 'en')],
                'library' => self::pair(($ev['labels'] ?? [])['library'] ?? null) ?? ['es' => __('tap.events_library', [], 'es'), 'en' => __('tap.events_library', [], 'en')],
            ],
            'next' => $upcoming[0] ?? null,
            'past' => $past,
        ];
    }

    /** ['es' => .., 'en' => ..] from a string or a pair; null when empty. */
    public static function pair(mixed $v): ?array
    {
        if (is_string($v) || is_numeric($v)) {
            $v = trim((string) $v);

            return $v === '' ? null : ['es' => $v, 'en' => $v];
        }
        if (! is_array($v)) {
            return null;
        }
        $es = trim((string) ($v['es'] ?? ''));
        $en = trim((string) ($v['en'] ?? ''));
        if ($es === '' && $en === '') {
            return null;
        }

        return ['es' => $es !== '' ? $es : $en, 'en' => $en !== '' ? $en : $es];
    }

    private static function price(mixed $v): ?string
    {
        if (is_int($v) || is_float($v) || (is_string($v) && preg_match('/^\d+(\.\d{1,2})?$/', $v))) {
            return '$'.rtrim(rtrim(number_format((float) $v, 2, '.', ','), '0'), '.');
        }

        return is_string($v) && trim($v) !== '' ? mb_substr(trim($v), 0, 24) : null;
    }

    private static function url(mixed $v, bool $httpsOnly = false): ?string
    {
        $v = is_string($v) ? trim($v) : '';
        if (! $httpsOnly && preg_match('#^/(?!/)[A-Za-z0-9/_.\-]+$#', $v)) {
            return $v;
        }

        return preg_match('#^https://[^\s"\'<>]+$#', $v) ? $v : null;
    }

    private static function slug(mixed $v, string $fallback): string
    {
        $v = strtolower((string) $v);

        return preg_match('/^[a-z0-9][a-z0-9_-]{0,39}$/', $v) ? $v : $fallback;
    }

    /** "Domingo 14 de diciembre" / "Sunday, December 14". */
    private static function dateLabel(CarbonImmutable $d): array
    {
        return ['es' => self::fmt($d, 'es', 'l j \d\e F'), 'en' => self::fmt($d, 'en', 'l, F j')];
    }

    private static function fmt(CarbonImmutable $d, string $locale, string $format): string
    {
        $s = $d->locale($locale)->translatedFormat($format);

        // Spanish: capital first letter, no abbreviation dots ("14 dic 2026").
        return $locale === 'es' ? str_replace('.', '', mb_strtoupper(mb_substr($s, 0, 1)).mb_substr($s, 1)) : $s;
    }
}
