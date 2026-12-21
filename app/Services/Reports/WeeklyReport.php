<?php

namespace App\Services\Reports;

use App\Models\Alert;
use App\Models\Branch;
use App\Models\Event;
use App\Models\ManagerMessage;
use App\Models\Restaurant;
use App\Models\SurveyAnswer;
use App\Models\SurveyQuestion;
use App\Models\Waiter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The numbers behind a restaurant's weekly report: visits (chip taps, QR scans, direct link),
 * clicks, survey results, per-waiter and per-branch rows, manager messages, and a short list of
 * pain points worked out from the numbers (so the report is useful even without the Claude summary).
 *
 * A week is Monday 00:00 to the next Monday 00:00 in the restaurant's time zone. Rows are loaded
 * and counted in PHP: one restaurant's week is a few thousand rows at most, and it keeps the
 * queries identical on SQLite (tests) and MariaDB (servers).
 */
class WeeklyReport
{
    /** Rating average below this is a pain point. */
    public const LOW_AVERAGE = 4.0;

    /** Share of 1–2 ratings at or above this is a pain point. */
    public const LOW_SHARE = 0.15;

    /** Waiter-introduction "yes" below this share is a pain point. */
    public const INTRO_MIN_YES = 0.8;

    /** Fewer answers than this: shown, but flagged as a small sample and never a pain point. */
    public const MIN_SAMPLE = 3;

    private const VIEW_TYPES = ['tap', 'scan', 'visit'];

    /** Monday 00:00 (restaurant time) of the week containing $day. */
    public static function weekStart(Restaurant $restaurant, CarbonImmutable|string|null $day = null): CarbonImmutable
    {
        $tz = $restaurant->timezone ?: 'America/Mexico_City';
        $day = $day === null ? CarbonImmutable::now($tz) : CarbonImmutable::parse($day, $tz);

        return $day->setTimezone($tz)->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
    }

    /** Monday of the last complete week. */
    public static function lastWeekStart(Restaurant $restaurant): CarbonImmutable
    {
        return self::weekStart($restaurant)->subWeek();
    }

    /** @return array<string, mixed> */
    public function build(Restaurant $restaurant, CarbonImmutable $weekStart): array
    {
        $tz = $restaurant->timezone ?: 'America/Mexico_City';
        $start = self::weekStart($restaurant, $weekStart);
        $end = $start->addWeek();

        $now = $this->period($restaurant, $start, $end);
        $before = $this->period($restaurant, $start->subWeek(), $start);

        $data = [
            'restaurant' => ['id' => $restaurant->id, 'name' => $restaurant->name, 'slug' => $restaurant->slug],
            'period' => [
                'start' => $start->toDateString(),
                'end' => $end->subDay()->toDateString(),
                'timezone' => $tz,
                'label' => self::label($start),
                'complete' => CarbonImmutable::now($tz)->greaterThanOrEqualTo($end),
            ],
            'previous' => [
                'start' => $start->subWeek()->toDateString(),
                'visits' => $before['visits']['total'],
                'responses' => $before['survey']['responses'],
                'rating_avg' => $before['survey']['rating_avg'],
                'review_clicks' => $before['clicks']['reviews'],
                'messages' => count($before['messages']),
            ],
        ] + $now;

        $data['pain_points'] = $this->painPoints($data);
        $data['generated_at'] = now()->toIso8601String();

        return $data;
    }

    /**
     * The per-waiter rows alone, for any stretch of days (Admin → Meseros). Same counting as the
     * weekly report. $start and $end are in the restaurant's time zone; $end is excluded.
     *
     * @return list<array<string, mixed>>
     */
    public function waiterRows(Restaurant $restaurant, CarbonImmutable $start, CarbonImmutable $end): array
    {
        return $this->period($restaurant, $start, $end)['waiters'];
    }

    /** "Semana del 23 al 29 de noviembre de 2026" */
    public static function label(CarbonImmutable $start): string
    {
        $end = $start->addDays(6);
        $s = $start->locale('es');
        $e = $end->locale('es');

        if ($start->month === $end->month) {
            return "Semana del {$s->day} al {$e->isoFormat('D [de] MMMM [de] YYYY')}";
        }
        if ($start->year === $end->year) {
            return "Semana del {$s->isoFormat('D [de] MMMM')} al {$e->isoFormat('D [de] MMMM [de] YYYY')}";
        }

        return "Semana del {$s->isoFormat('D [de] MMMM [de] YYYY')} al {$e->isoFormat('D [de] MMMM [de] YYYY')}";
    }

    /** @return array<string, mixed> */
    private function period(Restaurant $restaurant, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $tz = $start->getTimezone();
        $from = $start->utc();
        $to = $end->utc();

        $events = Event::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('occurred_at', '>=', $from)->where('occurred_at', '<', $to)
            ->get(['type', 'source', 'target', 'waiter_id', 'branch_id', 'locale', 'visitor_hash', 'session_token', 'occurred_at']);
        $views = $events->whereIn('type', self::VIEW_TYPES);
        $clicks = $events->where('type', 'click');

        $answers = SurveyAnswer::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('answered_at', '>=', $from)->where('answered_at', '<', $to)
            ->get(['question_id', 'waiter_id', 'branch_id', 'session_token', 'value_int', 'value_text', 'value_other']);

        $messages = ManagerMessage::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('created_at', '>=', $from)->where('created_at', '<', $to)
            ->orderBy('created_at')
            ->get();

        $questions = SurveyQuestion::query()
            ->where('restaurant_id', $restaurant->id)
            ->orderBy('position')->orderBy('id')
            ->get()->keyBy('id');
        $ratingIds = $questions->where('type', 'rating')->keys()->all();
        $introIds = $questions->where('type', 'yesno')->keys()->all();

        $waiters = Waiter::where('restaurant_id', $restaurant->id)->get()->keyBy('id');
        $branches = Branch::where('restaurant_id', $restaurant->id)->get()->keyBy('id');

        // ---- Visits ----------------------------------------------------------------------
        $byDay = [];
        for ($d = $start; $d->lessThan($end); $d = $d->addDay()) {
            $byDay[$d->toDateString()] = 0;
        }
        foreach ($views as $v) {
            $day = CarbonImmutable::parse($v->occurred_at)->setTimezone($tz)->toDateString();
            if (isset($byDay[$day])) {
                $byDay[$day]++;
            }
        }

        $visits = [
            'total' => $views->count(),
            'tap' => $views->where('type', 'tap')->count(),
            'scan' => $views->where('type', 'scan')->count(),
            'link' => $views->where('type', 'visit')->count(),
            'unique_phones' => $views->pluck('visitor_hash')->filter()->unique()->count(),
            'english' => $views->where('locale', 'en')->count(),
            'by_day' => collect($byDay)->map(fn ($n, $date) => [
                'date' => $date,
                'weekday' => ucfirst(CarbonImmutable::parse($date, $tz)->locale('es')->isoFormat('ddd D')),
                'visits' => $n,
            ])->values()->all(),
        ];

        // ---- Clicks ----------------------------------------------------------------------
        $byTarget = $clicks->countBy('target')->sortDesc();
        $reviewSites = [];
        foreach ($byTarget as $target => $n) {
            if (str_starts_with((string) $target, 'review:')) {
                $reviewSites[substr($target, 7)] = $n;
            }
        }
        $clickData = [
            'total' => $clicks->count(),
            'reviews' => array_sum($reviewSites),
            'review_sites' => $reviewSites,
            'menu' => $byTarget->filter(fn ($n, $t) => str_starts_with((string) $t, 'menu'))->sum(),
            'by_target' => $byTarget->all(),
        ];

        // ---- Survey ----------------------------------------------------------------------
        $byQuestion = $answers->groupBy('question_id');
        $questionRows = [];
        foreach ($questions as $q) {
            $qa = $byQuestion->get($q->id, collect());
            if ($qa->isEmpty() && ! $q->active) {
                continue; // retired question with nothing to show
            }
            $questionRows[] = $this->questionRow($q, $qa);
        }

        $ratings = $answers->whereIn('question_id', $ratingIds)->whereNotNull('value_int');
        $survey = [
            'responses' => $answers->pluck('session_token')->filter()->unique()->count(),
            // Visits that answered / visits. Only answers from this week's visits count, so a
            // visit begun last Sunday night and answered on Monday can't push it past 100%.
            'response_rate' => $views->count() ? min(1, round($answers->pluck('session_token')->filter()->unique()->intersect($views->pluck('session_token'))->count() / $views->count(), 3)) : null,
            'ratings' => $ratings->count(),
            'rating_avg' => $ratings->count() ? round($ratings->avg('value_int'), 2) : null,
            'low_ratings' => $ratings->where('value_int', '<=', 2)->count(),
            'questions' => $questionRows,
        ];

        // ---- Per waiter / per branch -----------------------------------------------------
        $rows = fn (string $key, Collection $names, string $none) => $this->groupRows(
            $key, $names, $none, $views, $clicks, $answers, $messages, $ratingIds, $introIds,
        );

        $messageRows = $messages->map(fn (ManagerMessage $m) => [
            'at' => CarbonImmutable::parse($m->created_at)->setTimezone($tz)->locale('es')->isoFormat('ddd D MMM, HH:mm'),
            'branch' => $branches->get($m->branch_id)?->name,
            'waiter' => $waiters->get($m->waiter_id)?->name,
            'message' => $m->message,
            'has_contact' => (bool) ($m->contact_name || $m->contact_phone || $m->contact_email),
        ])->all();

        return [
            'visits' => $visits,
            'clicks' => $clickData,
            'survey' => $survey,
            // Per waiter only with the waiters module; otherwise every visit is the branch's.
            'waiters' => $restaurant->hasModule('waiters') ? $rows('waiter_id', $waiters->map->name, 'Sin mesero asignado') : [],
            'branches' => $branches->count() > 1 ? $rows('branch_id', $branches->map->name, 'Sin sucursal') : [],
            'messages' => $messageRows,
            'alerts_sent' => Alert::where('restaurant_id', $restaurant->id)->where('status', 'sent')
                ->where('sent_at', '>=', $from)->where('sent_at', '<', $to)
                ->distinct()->count('session_token'),
        ];
    }

    /** @return array<string, mixed> */
    private function questionRow(SurveyQuestion $q, Collection $qa): array
    {
        $row = [
            'key' => $q->key,
            'prompt' => (string) ($q->prompt['es'] ?? $q->key),
            'type' => $q->type,
            'group' => $q->group,
            'answers' => $qa->count(),
        ];

        if ($q->type === 'rating') {
            $vals = $qa->pluck('value_int')->filter(fn ($v) => $v !== null);
            $dist = [];
            foreach ([1, 2, 3, 4, 5] as $s) {
                $dist[$s] = $vals->filter(fn ($v) => (int) $v === $s)->count();
            }
            $row += [
                'avg' => $vals->count() ? round($vals->avg(), 2) : null,
                'distribution' => $dist,
                'low' => $dist[1] + $dist[2],
                'low_share' => $vals->count() ? round(($dist[1] + $dist[2]) / $vals->count(), 3) : null,
            ];
        } elseif ($q->type === 'yesno') {
            $yes = $qa->filter(fn ($a) => (int) $a->value_int === 1)->count();
            $row += [
                'yes' => $yes,
                'no' => $qa->count() - $yes,
                'yes_share' => $qa->count() ? round($yes / $qa->count(), 3) : null,
            ];
        } elseif ($q->type === 'choice') {
            $choices = $q->choices(withHidden: true);
            $counts = $qa->countBy('value_text');
            $row['choices'] = collect($choices)->map(fn ($c, $key) => ['key' => $key, 'label' => $c['es'], 'count' => (int) ($counts[$key] ?? 0), 'hidden' => $c['hidden']])
                ->reject(fn ($c) => $c['hidden'] && $c['count'] === 0)
                ->map(fn ($c) => array_diff_key($c, ['hidden' => 1]))
                ->sortByDesc('count')->values()->all();
            $row['other_texts'] = $qa->pluck('value_other')->filter()->map(fn ($t) => mb_substr(trim($t), 0, 200))->values()->all();
        } else {
            $row['texts'] = $qa->pluck('value_text')->filter()->map(fn ($t) => mb_substr(trim($t), 0, 500))->values()->all();
        }

        return $row;
    }

    /** @return list<array<string, mixed>> */
    private function groupRows(string $key, Collection $names, string $none, Collection $views, Collection $clicks,
        Collection $answers, Collection $messages, array $ratingIds, array $introIds): array
    {
        $ids = collect([$views, $clicks, $answers, $messages])
            ->flatMap(fn (Collection $c) => $c->pluck($key))
            ->map(fn ($id) => $id === null ? null : (int) $id)
            ->unique();

        $rows = [];
        foreach ($ids as $id) {
            $match = fn ($item) => ($item->{$key} === null ? null : (int) $item->{$key}) === $id;
            $v = $views->filter($match);
            $a = $answers->filter($match);
            $ratings = $a->whereIn('question_id', $ratingIds)->whereNotNull('value_int');
            $intro = $a->whereIn('question_id', $introIds);
            $introYes = $intro->filter(fn ($x) => (int) $x->value_int === 1)->count();
            $reviewSites = $clicks->filter($match)->filter(fn ($c) => str_starts_with((string) $c->target, 'review:'))
                ->countBy(fn ($c) => substr((string) $c->target, 7))->all();

            $rows[] = [
                'id' => $id,
                'name' => $id === null ? $none : ($names[$id] ?? "#{$id}"),
                'visits' => $v->count(),
                'tap' => $v->where('type', 'tap')->count(),
                'scan' => $v->where('type', 'scan')->count(),
                'review_clicks' => array_sum($reviewSites),
                'review_sites' => $reviewSites,   // site key => clicks (google, tripadvisor, …)
                'responses' => $a->pluck('session_token')->filter()->unique()->count(),
                'ratings' => $ratings->count(),
                'rating_avg' => $ratings->count() ? round($ratings->avg('value_int'), 2) : null,
                'low_ratings' => $ratings->where('value_int', '<=', 2)->count(),
                'intro_answers' => $intro->count(),
                'intro_yes_share' => $intro->count() ? round($introYes / $intro->count(), 3) : null,
                'messages' => $messages->filter($match)->count(),
            ];
        }

        // Named rows by visits, the unassigned row last.
        usort($rows, fn ($x, $y) => [$x['id'] === null, -$x['visits'], $x['name']] <=> [$y['id'] === null, -$y['visits'], $y['name']]);

        return $rows;
    }

    /**
     * Pain points worked out from the numbers, worst first. Spanish, one sentence each.
     *
     * @return list<array{kind: string, text: string}>
     */
    private function painPoints(array $data): array
    {
        $points = [];

        foreach ($data['survey']['questions'] as $q) {
            if ($q['type'] !== 'rating' || $q['answers'] < self::MIN_SAMPLE) {
                continue;
            }
            if ($q['avg'] < self::LOW_AVERAGE || $q['low_share'] >= self::LOW_SHARE) {
                $points[] = ['kind' => 'rating', 'sort' => $q['avg'], 'text' => sprintf(
                    '«%s»: promedio %s/5 con %d de %d calificaciones en 1–2.',
                    $q['prompt'], self::num($q['avg']), $q['low'], $q['answers'],
                )];
            }
        }

        foreach ($data['survey']['questions'] as $q) {
            if ($q['type'] === 'yesno' && $q['answers'] >= self::MIN_SAMPLE && $q['yes_share'] < self::INTRO_MIN_YES) {
                $points[] = ['kind' => 'yesno', 'sort' => 5 * $q['yes_share'], 'text' => sprintf(
                    '«%s»: solo %d%% respondió que sí (%d de %d).',
                    $q['prompt'], round(100 * $q['yes_share']), $q['yes'], $q['answers'],
                )];
            }
        }

        $avg = $data['survey']['rating_avg'];
        foreach ($data['waiters'] as $w) {
            if ($w['id'] !== null && $avg !== null && $w['ratings'] >= self::MIN_SAMPLE && $w['rating_avg'] <= $avg - 0.5) {
                $points[] = ['kind' => 'waiter', 'sort' => $w['rating_avg'], 'text' => sprintf(
                    '%s: promedio %s/5, por debajo del promedio del restaurante (%s).',
                    $w['name'], self::num($w['rating_avg']), self::num($avg),
                )];
            }
        }

        $m = count($data['messages']);
        if ($m > 0) {
            $points[] = ['kind' => 'messages', 'sort' => 6, 'text' => $m === 1
                ? 'Un cliente dejó un mensaje para el gerente (ver abajo).'
                : "{$m} clientes dejaron mensajes para el gerente (ver abajo)."];
        }

        usort($points, fn ($a, $b) => $a['sort'] <=> $b['sort']);

        return array_map(fn ($p) => ['kind' => $p['kind'], 'text' => $p['text']], $points);
    }

    /** 4.5 → "4.5", 4.25 → "4.25", null → "—" */
    public static function num(?float $n): string
    {
        return $n === null ? '—' : rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
    }
}
