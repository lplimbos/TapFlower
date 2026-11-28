<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Requests that are not a diner looking at the page: link-preview crawlers (a waiter sending the
 * link on WhatsApp), search bots, scripts, and browser prefetches. They get the page but are not
 * counted and don't advance the survey rotation.
 */
final class BotDetector
{
    // Real in-app browsers (Instagram, Facebook "FBAN", LinkedInApp, TikTok) are diners and don't match.
    private const PATTERN = '/(?<!cu)bot\\b|bot\\/|crawl|spider|slurp|preview|facebookexternalhit|facebookcatalog|meta-externalagent'
        .'|whatsapp|embedly|quora link|vkshare|applebot|bingbot|googlebot|google-inspectiontool|googleother'
        .'|yandex|baidu|duckduck|petal|semrush|ahrefs|mj12|headlesschrome|phantomjs|lighthouse|pagespeed|gtmetrix'
        .'|pingdom|uptime|curl\\/|wget|python-|httpclient|okhttp|go-http|java\\/|libwww|node-fetch|axios|guzzle'
        .'|postman|insomnia|scrapy|feedfetcher|validator/i';

    public static function isBot(Request $request): bool
    {
        $ua = (string) $request->userAgent();
        if (trim($ua) === '' || preg_match(self::PATTERN, $ua)) {
            return true;
        }

        // Speculative loads (Chrome/Safari prefetch, prerender) are not views.
        $purpose = strtolower($request->header('Sec-Purpose', $request->header('Purpose', '')));

        return str_contains($purpose, 'prefetch') || str_contains($purpose, 'prerender');
    }

    /** Coarse device type for reports. Not stored with the user agent itself. */
    public static function device(Request $request): string
    {
        $ua = (string) $request->userAgent();

        return match (true) {
            (bool) preg_match('/iPhone|iPad|iPod/i', $ua) => 'ios',
            (bool) preg_match('/Android/i', $ua) => 'android',
            default => 'other',
        };
    }
}
