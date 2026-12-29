<?php

namespace App\Http\Controllers\Admin;

use App\Console\Commands\SendAlerts;
use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Event;
use App\Models\ManagerMessage;
use App\Models\Restaurant;
use App\Services\Reports\WeeklyReport;
use App\Support\StatsFilter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Inicio: one restaurant at a glance, this week unless the filter bar says otherwise. */
class DashboardController extends Controller
{
    public const WEEKS = 8;

    public function home(Request $request)
    {
        $user = $request->user();
        $restaurant = $user->accessibleRestaurants()->first();
        abort_unless($restaurant, 404);
        if ($user->allows('manage', $restaurant)) {
            return redirect()->route('admin.dashboard', $restaurant);
        }

        // Editors (menu and events only) start on whichever of the two the restaurant has.
        foreach (['menu' => 'admin.menu', 'events' => 'admin.events'] as $module => $route) {
            if ($user->allows('edit', $restaurant) && $restaurant->hasModule($module)) {
                return redirect()->route($route, $restaurant);
            }
        }
        abort(404);
    }

    public function show(Request $request, Restaurant $restaurant, WeeklyReport $builder)
    {
        $filter = StatsFilter::from($request, $restaurant, 'semana', withWaiter: true);
        $d = $builder->summary($restaurant, $filter);
        $rhythm = $this->rhythm($restaurant, $filter);
        $messages = fn () => ManagerMessage::where('restaurant_id', $restaurant->id)->whereNull('handled_at')->tap($this->only($filter));

        return view('admin.dashboard', [
            'restaurant' => $restaurant,
            'filter' => $filter,
            'd' => $d,
            'rhythm' => $rhythm,
            'highlights' => $this->highlights($d, $rhythm),
            'trend' => $this->trend($restaurant, $filter),
            'pending' => $messages()->with(['waiter', 'branch'])->latest()->limit(3)->get(),
            'pendingCount' => $messages()->count(),
            // Alert emails that never went out (mail server down for many hours): the messages are
            // in the inbox, but nobody was told.
            'failedAlerts' => Alert::where('restaurant_id', $restaurant->id)->where('status', 'failed')
                ->where('attempts', '>=', SendAlerts::MAX_ATTEMPTS)->where('updated_at', '>=', now()->subDays(30))->count(),
        ]);
    }

    /** Narrows a query to the branch and waiter picked in the filter bar. */
    private function only(StatsFilter $filter): \Closure
    {
        return fn ($query) => $query
            ->when($filter->branch, fn ($q) => $q->where('branch_id', $filter->branch->id))
            ->when($filter->waiter, fn ($q) => $q->where('waiter_id', $filter->waiter->id));
    }

    /** When the visits between two moments happened, in the restaurant's time zone. @return Collection<int, CarbonImmutable> */
    private function visitTimes(Restaurant $restaurant, StatsFilter $filter, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return Event::where('restaurant_id', $restaurant->id)->tap($this->only($filter))
            ->whereIn('type', ['tap', 'scan', 'visit'])
            ->where('occurred_at', '>=', $from->utc())->where('occurred_at', '<', $to->utc())
            ->toBase()->pluck('occurred_at')
            ->map(fn ($t) => CarbonImmutable::parse($t, 'UTC')->setTimezone($from->getTimezone()));
    }

    /**
     * Visits per week for the last WEEKS weeks (current week last, possibly partial), whatever the
     * period picked: the background to read it against.
     */
    private function trend(Restaurant $restaurant, StatsFilter $filter): array
    {
        $week = WeeklyReport::weekStart($restaurant);
        $starts = [$week];
        while (count($starts) < self::WEEKS) {
            array_unshift($starts, WeeklyReport::previousWeekStart($restaurant, $starts[0]));
        }

        $counts = array_fill(0, self::WEEKS, 0);
        foreach ($this->visitTimes($restaurant, $filter, $starts[0], WeeklyReport::weekEnd($restaurant, $week)) as $t) {
            for ($i = self::WEEKS - 1; $i > 0 && $t->lessThan($starts[$i]); $i--);
            $counts[$i]++;
        }

        return collect($counts)->map(fn ($n, $i) => [
            'label' => $starts[$i]->locale('es')->isoFormat('D MMM'),
            'visits' => $n,
            'current' => $i === self::WEEKS - 1,
        ])->all();
    }

    /** Hours of the day, as a restaurant thinks of them. */
    private const HOURS = ['Antes de las 12' => [5, 12], '12 a 3 pm' => [12, 15], '3 a 6 pm' => [15, 18], '6 a 9 pm' => [18, 21], '9 pm en adelante' => [21, 29]];

    /**
     * Which weekdays and hours the period's visits came at. A visit after midnight belongs to the
     * night before (until 5 am), as the restaurant would say it.
     *
     * @return array{total: int, days: list<array{label: string, visits: int}>, hours: list<array{label: string, visits: int}>}
     */
    private function rhythm(Restaurant $restaurant, StatsFilter $filter): array
    {
        $days = array_fill_keys(['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'], 0);
        $hours = array_fill_keys(array_keys(self::HOURS), 0);
        $times = $this->visitTimes($restaurant, $filter, $filter->start, $filter->end);
        foreach ($times as $t) {
            $h = $t->hour < 5 ? $t->hour + 24 : $t->hour;
            $days[array_keys($days)[($h >= 24 ? $t->subDay() : $t)->isoWeekday() - 1]]++;
            foreach (self::HOURS as $label => [$a, $b]) {
                if ($h >= $a && $h < $b) {
                    $hours[$label]++;
                }
            }
        }
        $rows = fn (array $counts) => collect($counts)->map(fn ($n, $label) => ['label' => $label, 'visits' => $n])->values()->all();

        return ['total' => $times->count(), 'days' => $rows($days), 'hours' => $rows($hours)];
    }

    /**
     * What stands out for the better or is simply useful to know, one plain sentence each. The
     * counterpart of the pain points; the same rule about small samples.
     *
     * @return list<string>
     */
    private function highlights(array $d, array $rhythm): array
    {
        $out = [];
        $min = WeeklyReport::MIN_SAMPLE;
        $visits = $d['visits']['total'];
        $times = fn (int $n) => $n === 1 ? '1 visita' : "{$n} visitas";

        $s = $d['survey'];
        if ($s['ratings'] >= $min && $s['rating_avg'] >= 4.5) {
            $out[] = 'Los clientes están contentos: '.WeeklyReport::num($s['rating_avg'])." de 5 en promedio, con {$s['ratings']} calificaciones.";
        }

        $team = collect($d['waiters'])->whereNotNull('id');
        if ($team->where('visits', '>', 0)->count() > 1) {
            $top = $team->sortByDesc('visits')->values();
            if ($top[0]['visits'] >= $min && $top[0]['visits'] > $top[1]['visits']) {
                $out[] = "{$top[0]['name']} es quien más comparte su tarjeta: ".$times($top[0]['visits']).'.';
            }
            $best = $team->where('ratings', '>=', $min)->sortByDesc('rating_avg')->values();
            if ($best->count() > 1 && $best[0]['rating_avg'] > $best[1]['rating_avg']) {
                $out[] = "{$best[0]['name']} tiene la mejor calificación: ".WeeklyReport::num($best[0]['rating_avg'])." de 5 con {$best[0]['ratings']} calificaciones.";
            }
        }

        if ($visits >= 10 && $d['clicks']['review_visits'] > 0) {
            $out[] = 'De cada 100 visitas, '.round(100 * $d['clicks']['review_visits'] / $visits).' abrieron una página de reseñas.';
        }

        // Busiest hours: only with enough visits and a clear winner.
        $hours = collect($rhythm['hours'])->sortByDesc('visits')->values();
        if ($rhythm['total'] >= 10 && $hours[0]['visits'] > $hours[1]['visits']) {
            $out[] = 'Las horas con más movimiento: '.mb_strtolower($hours[0]['label']).', con '.round(100 * $hours[0]['visits'] / $rhythm['total']).'% de las visitas.';
        }

        return $out;
    }
}
