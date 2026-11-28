<?php

namespace App\Services;

use App\Models\Event;
use App\Support\BotDetector;
use Illuminate\Http\Request;

/**
 * Writes tap/scan/visit and click events. Bots and prefetches are never recorded; the same phone
 * opening the same card (or restaurant link) again within a minute is collapsed into one event.
 * Only salted hashes of the IP are stored.
 */
class EventRecorder
{
    public const COLLAPSE_SECONDS = 60;
    public const CLICK_COLLAPSE_SECONDS = 10;

    /**
     * Record a page view. $source: nfc (chip tap) => "tap", qr => "scan", null => "visit".
     *
     * @param array{r: int, b: ?int, c: ?int, w: ?int, l: string, sid: string} $visit
     */
    public function view(Request $request, array $visit, ?string $source): ?Event
    {
        if (BotDetector::isBot($request)) {
            return null;
        }

        $type = match ($source) { 'nfc' => 'tap', 'qr' => 'scan', default => 'visit' };
        $visitor = Event::hashVisitor($request->ip(), $request->userAgent());

        $duplicate = $visitor && Event::query()
            ->where('visitor_hash', $visitor)
            ->where('restaurant_id', $visit['r'])
            ->where('card_id', $visit['c'])   // null-safe: whereNull when there's no card
            ->whereIn('type', ['tap', 'scan', 'visit'])
            ->where('occurred_at', '>=', now()->subSeconds(self::COLLAPSE_SECONDS))
            ->exists();
        if ($duplicate) {
            return null;
        }

        return $this->write($request, $visit, $type, $source, null, $visitor);
    }

    /**
     * Record a click on the page (review link, menu, social, directions, ...).
     *
     * @param array{r: int, b: ?int, c: ?int, w: ?int, l: string, sid: string} $visit
     */
    public function click(Request $request, array $visit, string $target): ?Event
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

        return $this->write($request, $visit, 'click', null, $target, Event::hashVisitor($request->ip(), $request->userAgent()));
    }

    private function write(Request $request, array $visit, string $type, ?string $source, ?string $target, ?string $visitor): Event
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
            'meta' => ['device' => BotDetector::device($request)],
            'occurred_at' => now(),
        ]);
    }
}
