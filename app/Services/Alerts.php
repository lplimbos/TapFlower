<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Restaurant;

/**
 * Queues same-day alerts: any 1 or 2 rating, and any "tell the manager" message.
 * A "No" to the waiter-introduction question is NOT an alert (it goes in the report).
 * Sending happens in `tapflower:send-alerts`, one email per diner visit.
 */
class Alerts
{
    public const LOW_SCORE_MAX = 2;

    public function lowScore(array $visit): void
    {
        $this->queue('low_score', $visit);
    }

    public function managerMessage(array $visit): void
    {
        $this->queue('complaint', $visit);
    }

    private function queue(string $kind, array $visit): void
    {
        $restaurant = Restaurant::find($visit['r']);
        if (! $restaurant) {
            return;
        }

        $open = Alert::where('restaurant_id', $restaurant->id)
            ->where('session_token', $visit['sid'])
            ->where('kind', $kind)
            ->whereIn('status', ['pending', 'failed', 'cancelled'])
            ->first();

        if ($open) {
            // Restart the grace period so related answers/messages go out together.
            $open->forceFill(['status' => 'pending', 'attempts' => 0, 'error' => null, 'updated_at' => now()])->save();

            return;
        }

        Alert::create([
            'restaurant_id' => $restaurant->id,
            'kind' => $kind,
            'session_token' => $visit['sid'],
            'recipient' => $restaurant->alert_email ?: config('tapflower.alert_email'),
            'subject' => '(pendiente)',
            'status' => 'pending',
        ]);
    }
}
