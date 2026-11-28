<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Models\SurveyQuestion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Decides which survey questions a visit sees, per the restaurant's mode:
 *   off      no survey
 *   percent  the full survey for N% of visits (random)
 *   rotate   one "main" question per visit, round robin across visits
 *   full     every "main" question
 * The optional follow-up step (and comment box, if enabled) follows whenever a survey is shown.
 * Nothing here looks at answers: what a diner sees never depends on how they rated (no gating).
 */
class SurveyPlanner
{
    public const MODES = ['off', 'percent', 'rotate', 'full'];

    /** @return array{main: Collection, followup: Collection}|null */
    /** $advance = false (admin preview): show the next rotation question without moving the rotation. */
    public function plan(Restaurant $restaurant, bool $advance = true): ?array
    {
        $settings = $this->settings($restaurant);
        if ($settings['mode'] === 'off') {
            return null;
        }
        if ($settings['mode'] === 'percent' && $advance && random_int(1, 100) > $settings['percent']) {
            return null;
        }

        $questions = $restaurant->questions()->where('active', true)->orderBy('position')->orderBy('id')->get()
            ->filter(fn (SurveyQuestion $q) => in_array($q->type, SurveyQuestion::TYPES, true));
        $main = $questions->where('group', 'main')->values();
        $followup = $questions->where('group', 'followup')->values();
        if ($settings['comment']) {
            $followup = $followup->concat($questions->where('group', 'comment')->values());
        }
        if ($main->isEmpty() && $followup->isEmpty()) {
            return null;
        }

        if ($settings['mode'] === 'rotate' && $main->count() > 1) {
            $main = collect([$main[($advance ? $this->nextRotation($restaurant) : 0) % $main->count()]]);
        }

        return ['main' => $main, 'followup' => $followup];
    }

    /** @return array{mode: string, percent: int, comment: bool} */
    public function settings(Restaurant $restaurant): array
    {
        $s = (array) $restaurant->survey_settings;

        return [
            'mode' => in_array($s['mode'] ?? null, self::MODES, true) ? $s['mode'] : 'full',
            'percent' => max(0, min(100, (int) ($s['percent'] ?? 100))),
            'comment' => (bool) ($s['comment'] ?? true),
        ];
    }

    /** Atomic increment; returns the slot for this visit (0-based). */
    private function nextRotation(Restaurant $restaurant): int
    {
        DB::table('restaurants')->where('id', $restaurant->id)->increment('survey_rotation');

        return (int) DB::table('restaurants')->where('id', $restaurant->id)->value('survey_rotation') - 1;
    }
}
