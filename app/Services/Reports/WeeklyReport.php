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
use App\Support\StatsFilter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The numbers behind a restaurant's weekly report: visits (chip taps, QR scans, direct link),
 * clicks, survey results, per-waiter and per-branch rows, manager messages, and a short list of
 * pain points worked out from the numbers (so the report is useful even without the Claude summary).
 *
 * A week is Monday 00:00 to the next Monday 00:00 in the restaurant's time zone, unless the
 * restaurant has its own (restaurants.report_weeks_from; see weekStart()). Rows are loaded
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

    /** Self-scan checks: how far back to look for the same phone on the same waiter. */
    public const REPEAT_LOOKBACK_DAYS = 30;

    /** A review click this many seconds after the page opened, with nothing else done, is "quick". */
    public const QUICK_SECONDS = 8;

    /** Review-click rate at least this many times the rest of the team's is an outlier. */
    public const RATE_RATIO = 3.0;

    /** Minimum review clicks / visits for the outlier check (and team visits to compare with). */
    public const RATE_MIN_CLICKS = 5;

    public const RATE_MIN_TEAM_VISITS = 10;

    /**
     * First day, 00:00 restaurant time, of the week containing $day: its Monday or, from
     * restaurants.report_weeks_from on, the first day of a 7-day run counted from that date (a
     * Tuesday there = Tuesday-to-Monday weeks). The days left over between the last whole
     * Monday-to-Sunday week and that date belong to that last week, so none goes unreported.
     */
    public static function weekStart(Restaurant $restaurant, CarbonImmutable|string|null $day = null): CarbonImmutable
    {
        $tz = $restaurant->timezone ?: 'America/Mexico_City';
        $day = $day === null ? CarbonImmutable::now($tz) : CarbonImmutable::parse($day, $tz);

        $day = $day->setTimezone($tz)->startOfDay();
        $monday = $day->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
        $from = self::ownWeeksFrom($restaurant);
        if ($from === null) {
            return $monday;
        }
        if ($day->greaterThanOrEqualTo($from)) {
            return $from->addWeeks(intdiv((int) round($from->diffInDays($day)), 7));
        }

        return $monday->min($from->subWeek()->startOfWeek(CarbonImmutable::MONDAY)->startOfDay());
    }

    /** The day after the last one, 00:00, of the week that starts on $start (from weekStart()). */
    public static function weekEnd(Restaurant $restaurant, CarbonImmutable $start): CarbonImmutable
    {
        $end = $start->addWeek();
        $from = self::ownWeeksFrom($restaurant);

        // The last week before the restaurant's own weeks begin runs up to them (7 to 13 days).
        return $from && $start->lessThan($from) && $end->addWeek()->greaterThan($from) ? $from : $end;
    }

    /** Start of the week before the one that starts on $start. */
    public static function previousWeekStart(Restaurant $restaurant, CarbonImmutable $start): CarbonImmutable
    {
        return self::weekStart($restaurant, $start->subDay());
    }

    /** Start of the last complete week. */
    public static function lastWeekStart(Restaurant $restaurant): CarbonImmutable
    {
        return self::previousWeekStart($restaurant, self::weekStart($restaurant));
    }

    /** "lunes": the weekday the current week began on, when the report of the one before goes out. */
    public static function sendDay(Restaurant $restaurant): string
    {
        return self::weekStart($restaurant)->locale('es')->isoFormat('dddd');
    }

    private static function ownWeeksFrom(Restaurant $restaurant): ?CarbonImmutable
    {
        $from = $restaurant->report_weeks_from;

        return $from ? CarbonImmutable::parse($from->toDateString(), $restaurant->timezone ?: 'America/Mexico_City') : null;
    }

    /** @return array<string, mixed> */
    public function build(Restaurant $restaurant, CarbonImmutable $weekStart): array
    {
        $tz = $restaurant->timezone ?: 'America/Mexico_City';
        $start = self::weekStart($restaurant, $weekStart);
        $end = self::weekEnd($restaurant, $start);
        // Compared with as many days just before it (the week before, except around a change of weeks).
        $prev = $start->subDays((int) round($start->diffInDays($end)));

        $now = $this->period($restaurant, $start, $end);
        $before = $this->period($restaurant, $prev, $start);

        $data = [
            'restaurant' => ['id' => $restaurant->id, 'name' => $restaurant->name, 'slug' => $restaurant->slug],
            'period' => [
                'start' => $start->toDateString(),
                'end' => $end->subDay()->toDateString(),
                'timezone' => $tz,
                'label' => self::label($start, $end->subDay()),
                'complete' => CarbonImmutable::now($tz)->greaterThanOrEqualTo($end),
            ],
            'previous' => [
                'start' => $prev->toDateString(),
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
     * The same numbers for any stretch of days, one branch or one waiter (Admin → Inicio, Meseros),
     * with those of the stretch to compare with and the pain points.
     *
     * @return array<string, mixed>
     */
    public function summary(Restaurant $restaurant, StatsFilter $filter): array
    {
        [$from, $to] = $filter->previous();
        $only = [$filter->branch?->id, $filter->waiter?->id];
        $before = $this->period($restaurant, $from, $to, ...$only);

        $data = [
            'previous' => [
                'visits' => $before['visits']['total'],
                'responses' => $before['survey']['responses'],
                'ratings' => $before['survey']['ratings'],
                'rating_avg' => $before['survey']['rating_avg'],
                'review_clicks' => $before['clicks']['reviews'],
                'waiters' => collect($before['waiters'])->keyBy(fn ($w) => $w['id'] ?? 0)->all(),
            ],
        ] + $this->period($restaurant, $filter->start, $filter->end, ...$only);
        $data['pain_points'] = $this->painPoints($data);

        return $data;
    }

    /** "Semana del 23 al 29 de noviembre de 2026"; $end = its last day (default: 7 days in all) */
    public static function label(CarbonImmutable $start, ?CarbonImmutable $end = null): string
    {
        $end ??= $start->addDays(6);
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
    private function period(Restaurant $restaurant, CarbonImmutable $start, CarbonImmutable $end, ?int $branchId = null, ?int $waiterId = null): array
    {
        // One branch / one waiter: by who and where the card was at tap time, like everything else.
        $only = fn ($query) => $query
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($waiterId, fn ($q) => $q->where('waiter_id', $waiterId));
        $tz = $start->getTimezone();
        $from = $start->utc();
        $to = $end->utc();

        $events = Event::query()
            ->where('restaurant_id', $restaurant->id)->tap($only)
            ->where('occurred_at', '>=', $from)->where('occurred_at', '<', $to)
            ->get(['id', 'type', 'source', 'target', 'waiter_id', 'branch_id', 'locale', 'visitor_hash', 'device_hash', 'session_token', 'occurred_at']);
        $views = $events->whereIn('type', self::VIEW_TYPES);
        $clicks = $events->where('type', 'click');

        $answers = SurveyAnswer::query()
            ->where('restaurant_id', $restaurant->id)->tap($only)
            ->where('answered_at', '>=', $from)->where('answered_at', '<', $to)
            ->get(['question_id', 'waiter_id', 'branch_id', 'session_token', 'value_int', 'value_text', 'value_other']);

        $messages = ManagerMessage::query()
            ->where('restaurant_id', $restaurant->id)->tap($only)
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
            'review_visits' => $this->reviewVisits($views, $clicks),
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
            'waiters' => $restaurant->hasModule('waiters')
                ? $this->reviewChecks($rows('waiter_id', $waiters->map->name, 'Sin mesero asignado'), $restaurant, $from, $to, $tz, $views, $clicks, $answers, $messages)
                : [],
            'branches' => $branches->count() > 1 ? $rows('branch_id', $branches->map->name, 'Sin sucursal') : [],
            'messages' => $messageRows,
            'alerts_sent' => Alert::where('restaurant_id', $restaurant->id)->where('status', 'sent')
                ->where('sent_at', '>=', $from)->where('sent_at', '<', $to)
                ->distinct()->count('session_token'),
        ];
    }

    /** How many of these visits opened a review page (one visit can click Google and TripAdvisor). */
    private function reviewVisits(Collection $views, Collection $clicks): int
    {
        return $clicks->filter(fn ($c) => str_starts_with((string) $c->target, 'review:'))->pluck('session_token')->filter()->unique()
            ->intersect($views->pluck('session_token'))->count();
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
                'review_visits' => $this->reviewVisits($v, $clicks->filter($match)),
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
     * Possible self-scans: a waiter scanning their own card and pressing a review button (they get
     * incentives for reviews). Never blocked or removed from the counts, only flagged for the owner:
     *
     * - repeat: the same phone clicked a review button on this waiter's cards on 2+ visits within
     *   REPEAT_LOOKBACK_DAYS (phone = the anonymous browser id; without one, the IP + browser hash
     *   on 3+ different days, since phones of the same model on the restaurant's Wi-Fi share it);
     * - quick: a review click within QUICK_SECONDS of the page opening, as the visit's first click,
     *   with no survey answer and no message;
     * - rate: the waiter's review clicks per visit are RATE_RATIO× the rest of the team's.
     *
     * Adds 'review_flags' => [repeat, quick, flagged (distinct clicks)] and 'review_rate' =>
     * [rate, team_rate, ratio, outlier] to each waiter row.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function reviewChecks(array $rows, Restaurant $restaurant, CarbonImmutable $from, CarbonImmutable $to, mixed $tz,
        Collection $views, Collection $clicks, Collection $answers, Collection $messages): array
    {
        $isReview = fn ($c) => str_starts_with((string) $c->target, 'review:');
        $reviews = $clicks->filter($isReview)->filter(fn ($c) => $c->waiter_id !== null);

        // repeat: phone key per click, over the lookback window plus this period.
        $history = Event::query()
            ->where('restaurant_id', $restaurant->id)->where('type', 'click')->whereNotNull('waiter_id')
            ->where('target', 'like', 'review:%')
            ->where('occurred_at', '>=', $from->subDays(self::REPEAT_LOOKBACK_DAYS))->where('occurred_at', '<', $to)
            ->get(['id', 'waiter_id', 'visitor_hash', 'device_hash', 'session_token', 'occurred_at']);
        $repeatGroups = [];
        foreach ($history->groupBy(fn ($c) => $c->waiter_id.'|'.($c->device_hash ? 'd:'.$c->device_hash : 'v:'.$c->visitor_hash)) as $group) {
            $first = $group->first();
            if (! $first->device_hash && ! $first->visitor_hash) {
                continue;
            }
            $repeated = $first->device_hash
                ? $group->pluck('session_token')->filter()->unique()->count() >= 2
                : $group->map(fn ($c) => CarbonImmutable::parse($c->occurred_at)->setTimezone($tz)->toDateString())->unique()->count() >= 3;
            if ($repeated) {
                foreach ($group as $c) {
                    $repeatGroups[$c->id] = true;
                }
            }
        }

        // quick: when each visit opened, which visits did anything else.
        $opened = [];
        foreach ($views as $v) {
            $t = CarbonImmutable::parse($v->occurred_at);
            if ($v->session_token && (! isset($opened[$v->session_token]) || $t->lessThan($opened[$v->session_token]))) {
                $opened[$v->session_token] = $t;
            }
        }
        $engaged = $answers->pluck('session_token')->merge($messages->pluck('session_token'))->filter()->flip();
        $firstClick = [];
        foreach ($clicks->sortBy('occurred_at') as $c) {
            $firstClick[$c->session_token] ??= $c->id;
        }

        $flags = [];
        foreach ($reviews as $c) {
            $w = (int) $c->waiter_id;
            $flags[$w] ??= ['repeat' => 0, 'quick' => 0, 'flagged' => 0];
            $repeat = isset($repeatGroups[$c->id]);
            $open = $opened[$c->session_token] ?? null;
            $quick = $open !== null && ! isset($engaged[$c->session_token]) && ($firstClick[$c->session_token] ?? null) === $c->id
                && CarbonImmutable::parse($c->occurred_at)->diffInSeconds($open, true) <= self::QUICK_SECONDS;
            $flags[$w]['repeat'] += (int) $repeat;
            $flags[$w]['quick'] += (int) $quick;
            $flags[$w]['flagged'] += (int) ($repeat || $quick);
        }

        // rate: each named waiter against the rest of the named team.
        $named = array_filter($rows, fn ($r) => $r['id'] !== null);
        $teamClicks = array_sum(array_column($named, 'review_clicks'));
        $teamVisits = array_sum(array_column($named, 'visits'));

        foreach ($rows as &$r) {
            $r['review_flags'] = $flags[$r['id']] ?? ['repeat' => 0, 'quick' => 0, 'flagged' => 0];
            $rate = $r['visits'] ? $r['review_clicks'] / $r['visits'] : null;
            $outlier = false;
            $teamRate = $ratio = null;
            if ($r['id'] !== null) {
                $otherVisits = $teamVisits - $r['visits'];
                $teamRate = $otherVisits ? ($teamClicks - $r['review_clicks']) / $otherVisits : null;
                $ratio = $rate !== null && $teamRate ? $rate / $teamRate : null;
                $outlier = $r['review_clicks'] >= self::RATE_MIN_CLICKS && $r['visits'] >= self::RATE_MIN_CLICKS
                    && $otherVisits >= self::RATE_MIN_TEAM_VISITS
                    && ($teamRate == 0 || $ratio >= self::RATE_RATIO);
            }
            $r['review_rate'] = [
                'rate' => $rate === null ? null : round($rate, 3),
                'team_rate' => $teamRate === null ? null : round($teamRate, 3),
                'ratio' => $ratio === null ? null : round($ratio, 1),
                'outlier' => $outlier,
            ];
        }
        unset($r);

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

        foreach ($data['waiters'] as $w) {
            $why = self::reviewReasons($w);
            if ($w['id'] !== null && $why && (($w['review_flags']['flagged'] ?? 0) >= 2 || ($w['review_rate']['outlier'] ?? false))) {
                $points[] = ['kind' => 'review_check', 'sort' => 5.5, 'text' => sprintf(
                    '%s: clics a reseñas por revisar (%s). Puede ser el mesero escaneando su propia tarjeta.',
                    $w['name'], implode('; ', $why),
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

    /**
     * Why a waiter's review clicks need a look, in Spanish, for the admin and the report.
     *
     * @param  array<string, mixed>  $row  a waiter row
     * @return list<string>
     */
    public static function reviewReasons(array $row): array
    {
        $f = $row['review_flags'] ?? null;
        $r = $row['review_rate'] ?? null;
        $why = [];
        if ($f && $f['repeat'] > 0) {
            $why[] = $f['repeat'] === 1 ? '1 clic de un teléfono que repite en sus tarjetas' : "{$f['repeat']} clics de un teléfono que repite en sus tarjetas";
        }
        if ($f && $f['quick'] > 0) {
            $why[] = $f['quick'] === 1 ? '1 clic a los pocos segundos de abrir, sin encuesta' : "{$f['quick']} clics a los pocos segundos de abrir, sin encuesta";
        }
        if ($r && $r['outlier']) {
            $why[] = $r['ratio'] !== null
                ? sprintf('%s× más clics a reseñas por visita que el resto del equipo', self::num($r['ratio']))
                : 'clics a reseñas cuando el resto del equipo no tiene ninguno';
        }

        return $why;
    }

    /** 4.5 → "4.5", 4.25 → "4.25", null → "—" */
    public static function num(?float $n): string
    {
        return $n === null ? '—' : rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
    }
}
