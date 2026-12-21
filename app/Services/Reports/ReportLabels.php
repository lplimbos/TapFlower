<?php

namespace App\Services\Reports;

/** Spanish names for what diners click on the tap page (data-track targets). */
class ReportLabels
{
    private const SITES = [
        'google' => 'Google', 'tripadvisor' => 'TripAdvisor', 'facebook' => 'Facebook', 'instagram' => 'Instagram',
        'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'whatsapp' => 'WhatsApp', 'x' => 'X', 'yelp' => 'Yelp',
    ];

    /** Display name of a site key such as "google" or "tripadvisor". */
    public static function site(string $key): string
    {
        return self::SITES[$key] ?? ucfirst(str_replace(['-', '_'], ' ', $key));
    }

    /**
     * Review clicks per site in one line, Google first, then TripAdvisor, then any other site
     * by count: "2 Google · 1 TripAdvisor". Empty when there were none.
     *
     * @param  array<string, int>  $sites  site key => clicks
     */
    public static function reviewSplit(array $sites): string
    {
        $sites = array_filter($sites);
        uksort($sites, fn ($a, $b) => [self::reviewRank($a), -$sites[$a], $a] <=> [self::reviewRank($b), -$sites[$b], $b]);

        return implode(' · ', array_map(fn ($key, $n) => $n.' '.self::site((string) $key), array_keys($sites), $sites));
    }

    private static function reviewRank(string $key): int
    {
        return ['google' => 0, 'tripadvisor' => 1][$key] ?? 2;
    }

    public static function target(string $target): string
    {
        [$kind, $detail] = array_pad(explode(':', $target, 2), 2, null);
        $site = $detail === null ? null : (self::SITES[$detail] ?? ucfirst(str_replace(['-', '_'], ' ', $detail)));

        return match ($kind) {
            'review' => 'Reseña '.$site,
            'social' => $site ?? 'Redes',
            'menu' => 'Menú',
            'menu_section' => 'Menú · '.($detail ? ucfirst(str_replace(['-', '_'], ' ', $detail)) : ''),
            'event' => 'Evento'.($detail ? ' · '.str_replace(['-', '_'], [' ', ' '], $detail) : ''),
            'directions' => 'Cómo llegar'.($site ? " ({$site})" : ''),
            'call', 'phone' => 'Llamar'.($site ? " ({$site})" : ''),
            'wifi' => 'Wi-Fi',
            'manager', 'manager_open' => 'Abrió «Avisar al gerente»',
            default => ucfirst(str_replace(['_', ':'], [' ', ' · '], $target)),
        };
    }
}
