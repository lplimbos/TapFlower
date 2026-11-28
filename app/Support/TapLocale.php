<?php

namespace App\Support;

use App\Models\Restaurant;
use Illuminate\Http\Request;

/**
 * Diner page language: ?lang= (toggle links), then the tf_lang cookie (set by the ES/EN toggle),
 * then the phone's language (Accept-Language), then the restaurant's default.
 */
final class TapLocale
{
    public const COOKIE = 'tf_lang';

    public static function detect(Request $request, Restaurant $restaurant): string
    {
        $supported = array_values(array_intersect($restaurant->locales ?: ['es', 'en'], ['es', 'en'])) ?: ['es'];

        foreach ([$request->query('lang'), $request->cookie(self::COOKIE)] as $choice) {
            if (is_string($choice) && in_array($choice, $supported, true)) {
                return $choice;
            }
        }

        // getLanguages() is ordered by q-value: "es-MX" -> es_MX, "en-US" -> en_US.
        foreach ($request->getLanguages() as $language) {
            $primary = strtolower(strtok($language, '_-'));
            if (in_array($primary, $supported, true)) {
                return $primary;
            }
        }

        $default = $restaurant->default_locale;

        return in_array($default, $supported, true) ? $default : $supported[0];
    }
}
