<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Stable ids for the entries of restaurants.content, so the admin can point at one dish or one
 * event date: every menu dish and every event edition gets a 'uid' (10 lowercase letters/digits).
 * Menu sections already have an 'id' (their anchor on the page); a missing or repeated one is fixed.
 * Run on import and before every admin edit; entries that already have ids keep them.
 */
final class ContentIds
{
    public static function ensure(?array $content): ?array
    {
        if (! is_array($content)) {
            return $content;
        }
        if (is_array($content['menu'] ?? null)) {
            // Plain lists, so positions are indexes.
            $content['menu'] = array_values(array_filter($content['menu'], 'is_array'));
            foreach ($content['menu'] as $i => $section) {
                $content['menu'][$i]['items'] = array_values(array_filter((array) ($section['items'] ?? []), 'is_array'));
            }
            $seen = [];
            foreach ($content['menu'] as $i => $section) {
                $id = strtolower((string) ($section['id'] ?? ''));
                if (! preg_match('/^[a-z0-9][a-z0-9_-]{0,39}$/', $id) || isset($seen[$id])) {
                    $id = self::sectionId(self::text($section['title'] ?? null), $seen);
                }
                $seen[$id] = true;
                $content['menu'][$i]['id'] = $id;
                foreach ($content['menu'][$i]['items'] as $j => $item) {
                    if (! self::validUid($item['uid'] ?? null)) {
                        $content['menu'][$i]['items'][$j]['uid'] = self::uid();
                    }
                }
            }
        }
        if (is_array($content['events']['editions'] ?? null)) {
            $content['events']['editions'] = array_values(array_filter($content['events']['editions'], 'is_array'));
            foreach ($content['events']['editions'] as $k => $e) {
                if (! self::validUid($e['uid'] ?? null)) {
                    $content['events']['editions'][$k]['uid'] = self::uid();
                }
            }
        }

        return $content;
    }

    public static function uid(): string
    {
        return Str::lower(Str::random(10));
    }

    public static function validUid(mixed $v): bool
    {
        return is_string($v) && preg_match('/^[a-z0-9]{10}$/', $v) === 1;
    }

    /** An anchor id from a section title, unique among $taken (keys). */
    public static function sectionId(string $title, array $taken): string
    {
        $base = substr(Str::slug($title) ?: 'seccion', 0, 36);
        $id = $base;
        for ($n = 2; isset($taken[$id]); $n++) {
            $id = "{$base}-{$n}";
        }

        return $id;
    }

    private static function text(mixed $v): string
    {
        return is_array($v) ? (string) ($v['es'] ?? $v['en'] ?? '') : (string) $v;
    }
}
