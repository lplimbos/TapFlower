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
 *   rotate   one "main" question per visit, then one optional ("followup") question, both round robin
 *   full     every "main" question
 * The optional follow-up step (and comment box, if enabled) follows whenever a survey is shown;
 * outside "rotate" it holds every follow-up question.
 * Nothing here looks at answers: what a diner sees never depends on how they rated (no gating).
 */
class SurveyPlanner
{
    public const MODES = ['off', 'percent', 'rotate', 'full'];

    /**
     * $advance = false (admin preview, reloads): don't move the rotation. $slot: the rotation slot
     * a visit already got (a reload shows the same question again).
     *
     * @return array{main: Collection, followup: Collection, slot: ?int}|null
     */
    public function plan(Restaurant $restaurant, bool $advance = true, ?int $slot = null): ?array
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
        $comment = $settings['comment'] ? $questions->where('group', 'comment')->values() : collect();
        if ($main->isEmpty() && $followup->isEmpty() && $comment->isEmpty()) {
            return null;
        }

        if ($settings['mode'] === 'rotate' && ($main->count() > 1 || $followup->count() > 1)) {
            $slot ??= $advance ? $this->nextRotation($restaurant) : 0;
            // The optional question moves on once per full round of main questions. Using the slot
            // for both would tie them together (6 main, 2 optional: always the same pairs).
            $followup = $this->pick($followup, intdiv($slot, max(1, $main->count())));
            $main = $this->pick($main, $slot);
        } else {
            $slot = null;
        }
        $followup = $followup->concat($comment);

        return ['main' => $main, 'followup' => $followup, 'slot' => $slot];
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

    /** The one question at this turn (wraps around); an empty group stays empty. */
    private function pick(Collection $questions, int $turn): Collection
    {
        return $questions->isEmpty() ? $questions : collect([$questions[$turn % $questions->count()]]);
    }

    /** Atomic increment; returns the slot for this visit (0-based). */
    private function nextRotation(Restaurant $restaurant): int
    {
        DB::table('restaurants')->where('id', $restaurant->id)->increment('survey_rotation');

        return (int) DB::table('restaurants')->where('id', $restaurant->id)->value('survey_rotation') - 1;
    }
}
