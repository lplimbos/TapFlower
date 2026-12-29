<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\Restaurant;
use App\Models\Waiter;
use App\Services\Reports\WeeklyReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The filter bar of Inicio and Meseros, read from the address so a view can be bookmarked or
 * shared: ?sucursal=slug, ?periodo=key (with ?desde / ?hasta for "fechas") and, on Inicio, ?mesero=id.
 * Anything unknown, or belonging to another restaurant, falls back to "all" / the default period.
 *
 * Comparisons are like for like: a period still running is compared with the same stretch of the
 * one before (Tuesday noon against last Tuesday noon), never with a whole week.
 */
final class StatsFilter
{
    public const PERIODS = [
        'hoy' => 'Hoy',
        'semana' => 'Esta semana',
        'pasada' => 'Semana pasada',
        '7d' => 'Últimos 7 días',
        '30d' => 'Últimos 30 días',
        '90d' => 'Últimos 90 días',
        'fechas' => 'Elegir fechas…',
    ];

    /** Longest custom range: rows are counted in PHP. */
    public const MAX_DAYS = 184;

    /**
     * @param  Collection<int, Branch>  $branches  active branches
     * @param  Collection<int, Waiter>  $waiters  choices for the waiter filter (empty = no such filter)
     * @param  CarbonImmutable  $start  first day, 00:00 in the restaurant's time zone
     * @param  CarbonImmutable  $end  the day after the last one, 00:00
     */
    private function __construct(
        public readonly string $period,
        public readonly CarbonImmutable $start,
        public readonly CarbonImmutable $end,
        public readonly ?Branch $branch,
        public readonly ?Waiter $waiter,
        public readonly Collection $branches,
        public readonly Collection $waiters,
        private readonly CarbonImmutable $now,
    ) {}

    public static function from(Request $request, Restaurant $restaurant, string $default, bool $withWaiter = false): self
    {
        $q = fn (string $key) => is_string($v = $request->query($key)) ? $v : null;
        $now = CarbonImmutable::now($restaurant->timezone ?: 'America/Mexico_City');
        $today = $now->startOfDay();
        $tomorrow = $today->addDay();

        $period = $q('periodo') ?? ($q('dias') !== null ? $q('dias').'d' : $default);   // ?dias= : links from before 2026-12-22
        $period = isset(self::PERIODS[$period]) ? $period : $default;
        $week = WeeklyReport::weekStart($restaurant, $now);   // the same weeks as the weekly report

        [$start, $end] = match ($period) {
            'hoy' => [$today, $tomorrow],
            'semana' => [$week, WeeklyReport::weekEnd($restaurant, $week)],
            'pasada' => [WeeklyReport::previousWeekStart($restaurant, $week), $week],
            '7d', '30d', '90d' => [$tomorrow->subDays((int) $period), $tomorrow],
            'fechas' => self::range($q('desde'), $q('hasta'), $today),
        };

        $branches = $restaurant->branches()->where('active', true)->get();
        $branch = $branches->count() > 1 ? $branches->firstWhere('slug', $q('sucursal')) : null;

        $waiters = $withWaiter && $restaurant->hasModule('waiters')
            ? Waiter::where('restaurant_id', $restaurant->id)->orderByDesc('active')->orderBy('name')->get()
            : collect();
        $waiter = ctype_digit((string) $q('mesero')) ? $waiters->firstWhere('id', (int) $q('mesero')) : null;
        if ($branch) {
            $waiters = $waiters->filter(fn ($w) => (int) $w->branch_id === (int) $branch->id || $w->id === $waiter?->id)->values();
        }

        return new self($period, $start, $end, $branch, $waiter, $branches, $waiters, $now);
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    private static function range(?string $from, ?string $to, CarbonImmutable $today): array
    {
        $day = fn (?string $d) => $d !== null && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            ? $today->setDate((int) $m[1], (int) $m[2], (int) $m[3]) : null;
        $b = $day($to) ?? $today;
        $a = $day($from) ?? $b->subDays(6);
        [$a, $b] = $a->lessThanOrEqualTo($b) ? [$a, $b] : [$b, $a];
        $b = $b->min($today);
        $a = $a->min($b)->max($b->subDays(self::MAX_DAYS - 1));

        return [$a, $b->addDay()];
    }

    public function days(): int
    {
        return (int) round($this->start->diffInDays($this->end));
    }

    /** Still running: more visits can arrive. */
    public function running(): bool
    {
        return $this->now->lessThan($this->end);
    }

    /** The stretch to compare with. @return array{CarbonImmutable, CarbonImmutable} */
    public function previous(): array
    {
        $back = $this->period === 'hoy' ? 7 : $this->days();   // a Monday against last Monday, not against Sunday

        return [$this->start->subDays($back), $this->now->min($this->end)->subDays($back)];
    }

    /** Reads after a number: "▲ 3 vs. …". */
    public function versus(): string
    {
        return 'vs. '.match ($this->period) {
            'hoy' => 'el '.$this->start->locale('es')->isoFormat('dddd').' pasado a esta hora',
            'semana' => 'la semana pasada a estas alturas',
            'pasada' => 'la semana anterior',
            default => $this->days() === 1 ? 'el día anterior' : "los {$this->days()} días anteriores",
        };
    }

    public function title(): string
    {
        return $this->period === 'fechas' ? 'Fechas elegidas' : self::PERIODS[$this->period];
    }

    /** "21 al 27 de diciembre de 2026" */
    public function dates(): string
    {
        $s = $this->start->locale('es');
        $e = $this->end->subDay()->locale('es');
        if ($s->isSameDay($e)) {
            return $s->isoFormat('D [de] MMMM [de] YYYY');
        }

        return $s->isoFormat(match (true) {
            $s->year !== $e->year => 'D [de] MMMM [de] YYYY',
            $s->month !== $e->month => 'D [de] MMMM',
            default => 'D',
        }).' al '.$e->isoFormat('D [de] MMMM [de] YYYY');
    }

    public function filtered(): bool
    {
        return $this->branch !== null || $this->waiter !== null;
    }

    /** This view's address parameters, with some changed (null removes one). */
    public function query(array $change = []): array
    {
        $custom = $this->period === 'fechas';

        return array_filter(array_merge([
            'sucursal' => $this->branch?->slug,
            'mesero' => $this->waiter?->id,
            'periodo' => $this->period,
            'desde' => $custom ? $this->start->toDateString() : null,
            'hasta' => $custom ? $this->end->subDay()->toDateString() : null,
        ], $change), fn ($v) => $v !== null);
    }
}
