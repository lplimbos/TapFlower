<?php

namespace App\Services;

use App\Models\Event;
use App\Support\BotDetector;
use Illuminate\Http\Request;

/**
 * Writes tap/scan/visit and click events. Bots and prefetches are never recorded. Only salted
 * hashes of the IP are stored.
 *
 * One diner, one visit: a reload of the page (it carries its visit id in the URL, ?v=..., added
 * by the page itself) or a double read of the chip within a few seconds continues the earlier
 * visit instead of counting a new one. "Same phone" is IP + browser string, which every iPhone on
 * the restaurant's Wi-Fi shares, so the window without a visit id is kept short: two diners at one
 * table tapping the same card seconds apart are counted as two.
 */
class EventRecorder
{
    public const COLLAPSE_SECONDS = 10;
    public const RELOAD_SECONDS = 3 * 3600;
    public const CLICK_COLLAPSE_SECONDS = 10;

    /** The visit this page view continues (reload with ?v=, or a double tap seconds ago), if any. */
    public function previousView(Request $request, int $restaurantId, ?int $cardId): ?Event
    {
        $visitor = Event::hashVisitor($request->ip(), $request->userAgent());
        if (! $visitor || BotDetector::isBot($request)) {
            return null;
        }
        $base = fn () => Event::query()
            ->where('visitor_hash', $visitor)
            ->where('restaurant_id', $restaurantId)
            ->where('card_id', $cardId)   // null-safe: whereNull when there's no card
            ->whereIn('type', ['tap', 'scan', 'visit']);

        $v = $request->query('v');
        if (is_string($v) && preg_match('/^[a-f0-9]{32}$/', $v)) {
            $reload = $base()->where('session_token', $v)->where('occurred_at', '>=', now()->subSeconds(self::RELOAD_SECONDS))->first();
            if ($reload) {
                return $reload;
            }
        }

        return $base()->where('occurred_at', '>=', now()->subSeconds(self::COLLAPSE_SECONDS))->latest('id')->first();
    }

    /**
     * Record a page view. $source: nfc (chip tap) => "tap", qr => "scan", null (/{slug}) => "visit".
     *
     * Call previousView() first: a continued visit is not a new event.
     * $meta['survey']: which survey the visit got (false = none, int = rotation slot, null = all),
     * so a reload shows the same question.
     *
     * @param array{r: int, b: ?int, c: ?int, w: ?int, l: string, sid: string} $visit
     */
    public function view(Request $request, array $visit, ?string $source, array $meta = []): ?Event
    {
        if (BotDetector::isBot($request)) {
            return null;
        }

        $type = match ($source) { 'nfc' => 'tap', 'qr' => 'scan', default => 'visit' };

        return $this->write($request, $visit, $type, $source, null, Event::hashVisitor($request->ip(), $request->userAgent()), $meta);
    }

    /**
     * Record a click on the page (review link, menu, social, directions, ...).
     *
     * @param array{r: int, b: ?int, c: ?int, w: ?int, l: string, sid: string} $visit
     */
    public function click(Request $request, array $visit, string $target, ?string $device = null): ?Event
    {
        if (BotDetector::isBot($request)) {
            return null;
        }

        $recent = Event::query()
            ->where('session_token', $visit['sid'])
            ->where('type', 'click')
            ->where('target', $target)
            ->where('occurred_at', '>=', now()->subSeconds(self::CLICK_COLLAPSE_SECONDS))
            ->exists();
        if ($recent) {
            return null;
        }

        return $this->write($request, $visit, 'click', null, $target, Event::hashVisitor($request->ip(), $request->userAgent()), [], $device);
    }

    /**
     * The page reports its anonymous phone id once it has loaded (the first request can't carry
     * it): store its hash on this visit's page view. A view that already has one keeps it.
     */
    public function device(array $visit, string $device): int
    {
        return Event::query()
            ->where('session_token', $visit['sid'])
            ->where('restaurant_id', $visit['r'])
            ->whereIn('type', ['tap', 'scan', 'visit'])
            ->whereNull('device_hash')
            ->update(['device_hash' => $device]);
    }

    private function write(Request $request, array $visit, string $type, ?string $source, ?string $target, ?string $visitor, array $meta = [], ?string $device = null): Event
    {
        return Event::create([
            'type' => $type,
            'source' => $source,
            'restaurant_id' => $visit['r'],
            'branch_id' => $visit['b'] ?? null,
            'card_id' => $visit['c'] ?? null,
            'waiter_id' => $visit['w'] ?? null,
            'target' => $target,
            'locale' => $visit['l'] ?? null,
            'session_token' => $visit['sid'],
            'ip_hash' => Event::hashIp($request->ip()),
            'visitor_hash' => $visitor,
            'device_hash' => $device,
            'meta' => ['device' => BotDetector::device($request)] + $meta,
            'occurred_at' => now(),
        ]);
    }
}
