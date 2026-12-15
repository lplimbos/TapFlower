<?php

namespace App\Http\Controllers\Admin;

use App\Console\Commands\SendAlerts;
use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Event;
use App\Models\ManagerMessage;
use App\Models\Restaurant;
use App\Services\Reports\WeeklyReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Inicio: this week at a glance for one restaurant. */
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

    public function show(Restaurant $restaurant, WeeklyReport $builder)
    {
        $tz = $restaurant->timezone ?: 'America/Mexico_City';
        $week = WeeklyReport::weekStart($restaurant);
        $d = $builder->build($restaurant, $week);

        return view('admin.dashboard', [
            'restaurant' => $restaurant,
            'd' => $d,
            'week' => $week,
            'trend' => $this->trend($restaurant, $week, $tz),
            'pending' => ManagerMessage::where('restaurant_id', $restaurant->id)->whereNull('handled_at')
                ->with(['waiter', 'branch'])->latest()->limit(3)->get(),
            'pendingCount' => ManagerMessage::where('restaurant_id', $restaurant->id)->whereNull('handled_at')->count(),
            'greeting' => $this->greeting(CarbonImmutable::now($tz)),
            // Alert emails that never went out (mail server down for many hours): the messages are
            // in the inbox, but nobody was told.
            'failedAlerts' => Alert::where('restaurant_id', $restaurant->id)->where('status', 'failed')
                ->where('attempts', '>=', SendAlerts::MAX_ATTEMPTS)->where('updated_at', '>=', now()->subDays(30))->count(),
        ]);
    }

    /** Visits per week for the last WEEKS weeks (current week last, possibly partial). */
    private function trend(Restaurant $restaurant, CarbonImmutable $week, string $tz): array
    {
        $from = $week->subWeeks(self::WEEKS - 1);
        $times = Event::where('restaurant_id', $restaurant->id)
            ->whereIn('type', ['tap', 'scan', 'visit'])
            ->where('occurred_at', '>=', $from->utc())
            ->pluck('occurred_at');

        $counts = array_fill(0, self::WEEKS, 0);
        foreach ($times as $t) {
            $i = (int) floor($from->diffInDays(CarbonImmutable::parse($t, 'UTC')->setTimezone($tz)) / 7);
            if ($i >= 0 && $i < self::WEEKS) {
                $counts[$i]++;
            }
        }

        return collect($counts)->map(fn ($n, $i) => [
            'label' => $from->addWeeks($i)->locale('es')->isoFormat('D MMM'),
            'visits' => $n,
            'current' => $i === self::WEEKS - 1,
        ])->all();
    }

    private function greeting(CarbonImmutable $now): string
    {
        return match (true) {
            $now->hour < 12 => 'Buenos días',
            $now->hour < 19 => 'Buenas tardes',
            default => 'Buenas noches',
        };
    }
}
