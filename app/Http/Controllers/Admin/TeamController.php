<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Card;
use App\Models\Event;
use App\Models\Restaurant;
use App\Models\Waiter;
use App\Services\Reports\WeeklyReport;
use App\Services\Team;
use App\Support\CardCode;
use App\Support\Modules;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Waiters (Meseros, waiters module) and the restaurant's cards (Tarjetas, Marketing Sunflower only):
 * who holds which card. Owners and managers see each waiter's card codes but no card options.
 * Without the waiters module a card belongs to a branch only.
 */
class TeamController extends Controller
{
    public function __construct(private Team $team) {}

    // ---- Waiters ---------------------------------------------------------------------

    /** Choices for the stats at the top of Meseros, in days; the middle one is the default. */
    public const STAT_DAYS = [7, 30, 90];

    public function waiters(Request $request, Restaurant $restaurant, WeeklyReport $report)
    {
        $days = (int) $request->query('dias', 30);
        $days = in_array($days, self::STAT_DAYS, true) ? $days : 30;

        $waiters = Waiter::where('restaurant_id', $restaurant->id)->with('branch')
            ->orderByDesc('active')->orderBy('name')->get();
        $cards = Card::where('restaurant_id', $restaurant->id)->where('status', 'active')->whereNotNull('waiter_id')
            ->orderBy('code')->get()->groupBy('waiter_id');

        return view('admin.team.waiters', [
            'restaurant' => $restaurant,
            'days' => $days,
            'periods' => self::STAT_DAYS,
            'stats' => $this->stats($report, $restaurant, $waiters, $days),
            'waiters' => $waiters,
            'cards' => $cards,
            'branches' => $restaurant->branches()->where('active', true)->get(),
            'spares' => Card::where('restaurant_id', $restaurant->id)->spare()->orderBy('batch')->orderBy('code')->pluck('code'),
        ]);
    }

    public function storeWaiter(Request $request, Restaurant $restaurant)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'branch_id' => ['nullable', 'integer'],
            'card' => ['nullable', 'string', 'max:12'],
        ], [], ['name' => 'nombre', 'card' => 'tarjeta']);

        $exists = Waiter::where('restaurant_id', $restaurant->id)->where('name', trim($data['name']))->exists();
        if ($exists) {
            return back()->withErrors(['name' => 'Ya hay un mesero con ese nombre.'])->withInput();
        }

        $card = null;
        if (! empty($data['card']) && $request->user()->is_admin) {
            $card = Card::where('restaurant_id', $restaurant->id)->spare()->where('code', CardCode::normalize($data['card']))->first();
            if (! $card) {
                return back()->withErrors(['card' => 'Esa tarjeta ya no está libre. Elija otra.'])->withInput();
            }
        }

        try {
            $waiter = DB::transaction(function () use ($restaurant, $data, $card) {
                $waiter = $this->team->addWaiter($restaurant, $data['name'], $this->branch($restaurant, $data['branch_id'] ?? null));
                if ($card) {
                    $this->team->assignCard($card, $restaurant, $waiter);
                }

                return $waiter;
            });
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['branch_id' => $e->getMessage()])->withInput();
        }

        return $card
            ? back()->with('status', "{$waiter->name} agregado con la tarjeta {$card->code}.")->with('new_card', ['code' => $card->code, 'name' => $waiter->name])
            : back()->with('status', $request->user()->is_admin
                ? "{$waiter->name} agregado. Puede darle una tarjeta en «Tarjetas»."
                : "{$waiter->name} agregado. Marketing Sunflower le asigna su tarjeta.");
    }

    public function updateWaiter(Request $request, Restaurant $restaurant, Waiter $waiter)
    {
        abort_unless((int) $waiter->restaurant_id === (int) $restaurant->id, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'branch_id' => ['nullable', 'integer'],
            'active' => ['nullable', 'boolean'],
        ], [], ['name' => 'nombre']);

        $held = $this->team->cardsHeldBy($waiter)->count();
        $active = $request->boolean('active');

        try {
            $this->team->updateWaiter($waiter, $data['name'], $this->branch($restaurant, $data['branch_id'] ?? null), $active);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['branch_id' => $e->getMessage()]);
        }

        $status = "{$waiter->name}: guardado.";
        if (! $active && $held) {
            $status .= " Sus {$held} tarjeta(s) quedaron sin mesero.";
        }

        return back()->with('status', $status);
    }

    // ---- Cards -----------------------------------------------------------------------

    public function cards(Request $request, Restaurant $restaurant)
    {
        $filter = (string) $request->query('ver', 'todas');
        $cards = Card::where('restaurant_id', $restaurant->id)
            ->when($filter === 'sin-mesero', fn ($q) => $q->where('status', 'active')->whereNull('waiter_id'))
            ->when($filter === 'desactivadas', fn ($q) => $q->where('status', 'disabled'))
            ->with(['waiter', 'branch'])
            ->orderBy('batch')->orderBy('code')->get();

        $use = Event::query()
            ->whereIn('card_id', $cards->pluck('id'))
            ->whereIn('type', ['tap', 'scan', 'visit'])
            ->selectRaw('card_id, count(*) as uses, max(occurred_at) as last_use')
            ->groupBy('card_id')->get()->keyBy('card_id');

        return view('admin.team.cards', [
            'restaurant' => $restaurant,
            'cards' => $cards,
            'use' => $use,
            'filter' => $filter,
            'waiters' => Modules::has($restaurant, 'waiters')
                ? Waiter::where('restaurant_id', $restaurant->id)->where('active', true)->with('branch')->orderBy('name')->get()
                : collect(),
            'perWaiter' => Modules::has($restaurant, 'waiters'),
            'branches' => $restaurant->branches()->where('active', true)->get(),
            'counts' => [
                'todas' => Card::where('restaurant_id', $restaurant->id)->count(),
                'sin-mesero' => Card::where('restaurant_id', $restaurant->id)->where('status', 'active')->whereNull('waiter_id')->count(),
                'desactivadas' => Card::where('restaurant_id', $restaurant->id)->where('status', 'disabled')->count(),
            ],
        ]);
    }

    /** Assign one card: holder "w:<id>" (waiter) or "b:<id>" (no waiter, at that branch). Also used by the quick form (any code). */
    public function assign(Request $request, Restaurant $restaurant)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:12'],
            'holder' => ['required', 'string', Rule::in($this->holderOptions($restaurant))],
        ], [], ['code' => 'código', 'holder' => 'mesero']);

        $card = $this->card($restaurant, $data['code']);
        if (! $card) {
            return back()->withErrors(['code' => 'No hay una tarjeta '.strtoupper(trim($data['code'])).' en '.$restaurant->name.'.'])->withInput();
        }
        if ($card->status === 'disabled') {
            return back()->withErrors(['code' => "La tarjeta {$card->code} está desactivada. Actívela primero."])->withInput();
        }

        [$kind, $id] = explode(':', $data['holder']);
        $waiter = $kind === 'w' ? Waiter::find($id) : null;
        $branch = $kind === 'b' ? Branch::find($id) : null;

        try {
            $this->team->assignCard($card, $restaurant, $waiter, $branch);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['holder' => $e->getMessage()])->withInput();
        }

        return back()->with('status', $waiter
            ? "Tarjeta {$card->code}: ahora la tiene {$waiter->name}."
            : "Tarjeta {$card->code}: ".(Modules::has($restaurant, 'waiters') ? 'sin mesero, ' : '').($branch?->name ?? 'sucursal principal').'.');
    }

    public function status(Request $request, Restaurant $restaurant, string $code)
    {
        $card = $this->card($restaurant, $code);
        abort_unless($card, 404);
        $enable = $request->input('action') === 'activar';

        $enable ? $this->team->enableCard($card, $restaurant) : $this->team->disableCard($card, $restaurant);

        return back()->with('status', $enable
            ? "Tarjeta {$card->code} activada".(Modules::has($restaurant, 'waiters') ? ', sin mesero.' : '.')
            : "Tarjeta {$card->code} desactivada: ya no abre la página. Su historial se conserva.");
    }

    // ---- Helpers ---------------------------------------------------------------------

    /**
     * One row per active waiter (zeros included: who isn't getting taps matters), plus anyone
     * else with activity in the period, most visits first, "no waiter" last.
     *
     * @return list<array<string, mixed>>
     */
    private function stats(WeeklyReport $report, Restaurant $restaurant, Collection $waiters, int $days): array
    {
        $end = CarbonImmutable::now($restaurant->timezone ?: 'America/Mexico_City')->addDay()->startOfDay();
        $found = collect($report->waiterRows($restaurant, $end->subDays($days), $end))->keyBy(fn ($r) => $r['id'] ?? 0);

        $empty = ['visits' => 0, 'tap' => 0, 'scan' => 0, 'review_clicks' => 0, 'review_sites' => [], 'responses' => 0, 'ratings' => 0,
            'rating_avg' => null, 'low_ratings' => 0, 'intro_answers' => 0, 'intro_yes_share' => null, 'messages' => 0];

        return $waiters->filter(fn ($w) => $w->active || $found->has($w->id))
            ->map(fn ($w) => ['id' => $w->id, 'name' => $w->name, 'branch' => $w->branch?->name] + ($found->get($w->id) ?? $empty))
            ->sortBy([['visits', 'desc'], ['name', 'asc']])
            ->when($found->has(0), fn ($rows) => $rows->push(['branch' => null] + $found->get(0)))
            ->values()->all();
    }

    private function card(Restaurant $restaurant, string $code): ?Card
    {
        $normalized = CardCode::normalize($code);

        return $normalized ? Card::where('restaurant_id', $restaurant->id)->where('code', $normalized)->first() : null;
    }

    private function branch(Restaurant $restaurant, mixed $id): ?Branch
    {
        return $id ? Branch::where('restaurant_id', $restaurant->id)->find($id) : null;
    }

    /** Waiters only with the waiters module; otherwise a card goes to a branch. @return list<string> */
    private function holderOptions(Restaurant $restaurant): array
    {
        $waiters = Modules::has($restaurant, 'waiters')
            ? Waiter::where('restaurant_id', $restaurant->id)->where('active', true)->pluck('id')->map(fn ($id) => "w:{$id}")
            : [];

        return [
            ...$waiters,
            ...$restaurant->branches()->where('active', true)->pluck('id')->map(fn ($id) => "b:{$id}"),
        ];
    }
}
