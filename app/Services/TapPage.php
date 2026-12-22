<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Card;
use App\Models\Restaurant;
use App\Models\Waiter;
use App\Support\BotDetector;
use App\Support\BrandAsset;
use App\Support\Modules;
use App\Support\RestaurantContent;
use App\Support\Theme;
use App\Support\TapLocale;
use App\Support\VisitToken;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Builds the diner tap page for a restaurant, optionally reached through a card. */
class TapPage
{
    public function __construct(
        private readonly SurveyPlanner $planner,
        private readonly EventRecorder $events,
    ) {}

    public const BLOCKS = ['menu', 'events', 'survey', 'reviews', 'branches', 'wifi'];

    /**
     * $preview (Admin → Diseño): the same page, but nothing is recorded, the survey rotation doesn't
     * move and the page's survey / message / click posts are switched off.
     */
    public function response(Request $request, Restaurant $restaurant, ?Card $card = null, ?string $source = null, bool $preview = false): Response
    {
        $locale = TapLocale::detect($request, $restaurant);
        app()->setLocale($locale);

        $branches = $restaurant->branches()->where('active', true)->get();
        $branch = ($card?->branch_id ? $branches->firstWhere('id', $card->branch_id) : null)
            ?? $branches->firstWhere('is_default', true)
            ?? $branches->first();

        // Blocks the owner turned on, in their order, among the modules the restaurant has.
        $blocks = array_values(array_intersect($restaurant->enabled_blocks ?: self::BLOCKS, self::BLOCKS, Modules::granted($restaurant)));
        $branding = (array) $restaurant->branding;

        // Survey questions for this visit, and the token that ties answers / manager messages to
        // the restaurant, branch, card and the waiter holding the card at tap time.
        // Bots and link previews get the page without a survey, so they don't move the rotation.
        // A reload (or a double tap) continues the earlier visit: same visit id, same question,
        // no new event, rotation not moved.
        $isBot = BotDetector::isBot($request);
        $previous = $preview ? null : $this->events->previousView($request, $restaurant->id, $card?->id);
        $surveyOn = in_array('survey', $blocks, true) && ! $isBot;
        if ($previous) {
            $had = ($previous->meta ?? [])['survey'] ?? null;
            $survey = $surveyOn && $had !== false ? $this->planner->plan($restaurant, advance: false, slot: is_int($had) ? $had : null) : null;
        } else {
            $survey = $surveyOn ? $this->planner->plan($restaurant, advance: ! $preview) : null;
        }
        $holder = $card?->holderAt();
        // "Te atendió Ana" under the branch: only with the waiters module and a card a waiter holds.
        $servedBy = $holder?->waiter_id && $restaurant->hasModule('waiters')
            ? Waiter::where('restaurant_id', $restaurant->id)->where('active', true)->find($holder->waiter_id)?->name
            : null;
        $visit = [
            'r' => $restaurant->id,
            'b' => $branch?->id,
            'c' => $card?->id,
            'w' => $holder?->waiter_id,
            'l' => $locale,
            'sid' => $previous?->session_token ?? VisitToken::newSessionId(),
        ];
        $token = $preview ? '' : VisitToken::issue($visit + [
            'q' => $survey ? $survey['main']->concat($survey['followup'])->pluck('id')->all() : [],
        ]);
        if (! $preview && ! $previous) {
            $this->events->view($request, $visit, $source, ['survey' => $survey ? $survey['slot'] : false]);
        }

        // Theme: auto = light palette + dark palette by the phone's setting; light / dark = one palette.
        $mode = Theme::mode($branding);
        $light = (array) ($branding['colors'] ?? []);
        $dark = (array) ($branding['colors_dark'] ?? []);
        $base = $mode === 'dark' ? ($dark ?: $light) : $light;

        $response = response()->view('tap.page', [
            'restaurant' => $restaurant,
            'branding' => BrandAsset::urls($branding),   // versioned /brand/ URLs (Hostinger's CDN)
            'locale' => $locale,
            'locales' => array_values(array_intersect($restaurant->locales ?: ['es', 'en'], ['es', 'en'])),
            'branch' => $branch,
            'branches' => $branches,
            'servedBy' => $servedBy,
            'blocks' => $blocks,
            'reviews' => $restaurant->reviewLinksFor($branch),
            'social' => $this->social($restaurant),
            'menuUrl' => BrandAsset::url($restaurant->links['menu'] ?? null),
            'menuSections' => RestaurantContent::menuMode($restaurant) === 'page' ? BrandAsset::urls(RestaurantContent::menu($restaurant)) : [],
            'series' => BrandAsset::urls(RestaurantContent::series($restaurant)),
            'wifi' => $this->wifi($restaurant),
            'cssVars' => $this->cssVars($base),
            'cssVarsDark' => $mode === 'auto' ? $this->cssVars($dark) : '',
            'mode' => $mode,
            'themeColor' => Theme::isHex($base['band'] ?? null) ? $base['band'] : '#163a63',
            'edge' => Theme::edge($branding),
            'style' => Theme::style($branding),
            'preview' => $preview,
            'fonts' => $this->fonts((array) ($branding['fonts'] ?? [])),
            'card' => $card,
            'source' => $source,
            'survey' => $survey,
            'token' => $token,
            'visitId' => $preview || $isBot ? null : $visit['sid'],
        ]);

        // Per-visit page (taps are recorded server-side in WP5): never serve it from a cache.
        return $response
            ->header('Cache-Control', 'no-cache, private')
            ->header('Vary', 'Accept-Language, Cookie')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /** @return list<array{id: string, url: string, handle: ?string}> */
    private function social(Restaurant $restaurant): array
    {
        $out = [];
        foreach ((array) ($restaurant->links['social'] ?? []) as $item) {
            if (is_array($item) && ! empty($item['url']) && in_array($item['id'] ?? null, ['instagram', 'facebook', 'tiktok', 'youtube', 'x', 'whatsapp'], true)) {
                $out[] = ['id' => $item['id'], 'url' => $item['url'], 'handle' => $item['handle'] ?? null];
            }
        }

        return $out;
    }

    private function wifi(Restaurant $restaurant): ?array
    {
        $wifi = (array) ($restaurant->links['wifi'] ?? []);

        return ! empty($wifi['enabled']) && ! empty($wifi['ssid'])
            ? ['ssid' => (string) $wifi['ssid'], 'password' => (string) ($wifi['password'] ?? '')]
            : null;
    }

    /** "--name:value;" for safe-looking colour values only (branding is data, keep CSS injection out). */
    private function cssVars(array $colors): string
    {
        $css = '';
        foreach ($colors as $name => $value) {
            if (preg_match('/^[a-z][a-z0-9-]{0,30}$/', (string) $name) && preg_match('/^(#[0-9a-fA-F]{3,8}|(rgb|hsl)a?\([0-9.,% \/]+\))$/', (string) $value)) {
                $css .= "--{$name}:{$value};";
            }
        }

        return $css;
    }

    /** Font stacks: letters, digits, spaces, quotes, commas and hyphens only. */
    private function fonts(array $fonts): array
    {
        $defaults = [
            'display' => 'system-ui, -apple-system, "Segoe UI", sans-serif',
            'body' => 'system-ui, -apple-system, "Segoe UI", sans-serif',
            'script' => 'cursive',
        ];
        foreach ($defaults as $key => $fallback) {
            $value = (string) ($fonts[$key] ?? '');
            $defaults[$key] = preg_match('/^[A-Za-z0-9 ",\-]{1,200}$/', $value) ? $value : $fallback;
        }
        // Optional label font (names, prices, tabs); the body font when the design doesn't set one.
        $label = (string) ($fonts['label'] ?? '');
        $defaults['label'] = preg_match('/^[A-Za-z0-9 ",\-]{1,200}$/', $label) ? $label : $defaults['body'];

        return $defaults;
    }
}
