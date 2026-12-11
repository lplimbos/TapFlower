<?php

namespace App\Services\Reports;

/** Spanish names for what diners click on the tap page (data-track targets). */
class ReportLabels
{
    private const SITES = [
        'google' => 'Google', 'tripadvisor' => 'TripAdvisor', 'facebook' => 'Facebook', 'instagram' => 'Instagram',
        'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'whatsapp' => 'WhatsApp', 'x' => 'X', 'yelp' => 'Yelp',
    ];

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
