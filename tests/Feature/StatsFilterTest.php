<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Event;
use App\Models\ManagerMessage;
use App\Models\Restaurant;
use App\Models\SurveyAnswer;
use App\Models\User;
use App\Models\Waiter;
use App\Support\StatsFilter;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** The filter bar of Inicio and Meseros: branch, period, waiter, sort, and like-for-like comparisons. */
class StatsFilterTest extends TestCase
{
    use RefreshDatabase;

    private const TZ = 'America/Mexico_City';

    private Restaurant $r;
    private User $owner;
    private Waiter $ana;
    private Waiter $luis;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(CarbonImmutable::parse('2026-11-18 14:00', self::TZ));   // a Wednesday
        $this->r = Restaurant::where('slug', 'tunaazul')->firstOrFail();
        $this->owner = User::create(['name' => 'Dueño', 'email' => 'owner@example.test', 'active' => true]);
        $this->owner->restaurants()->attach($this->r->id, ['role' => 'owner']);
        $this->ana = $this->waiter('Ana', 'versalles');
        $this->luis = $this->waiter('Luis', 'olas-altas');
    }

    private function branch(string $slug): Branch
    {
        return Branch::where('restaurant_id', $this->r->id)->where('slug', $slug)->firstOrFail();
    }

    private function waiter(string $name, string $branch): Waiter
    {
        return Waiter::create(['restaurant_id' => $this->r->id, 'branch_id' => $this->branch($branch)->id, 'name' => $name, 'active' => true]);
    }

    /** $n visits by a waiter's card (at their branch, or another one), each clicking $review if given. */
    private function visits(int $n, string $local, Waiter $w, ?string $review = null, ?string $branch = null): void
    {
        for ($i = 0; $i < $n; $i++) {
            $row = ['restaurant_id' => $this->r->id, 'waiter_id' => $w->id, 'branch_id' => $branch ? $this->branch($branch)->id : $w->branch_id,
                'session_token' => Str::random(20), 'occurred_at' => CarbonImmutable::parse($local, self::TZ)->utc()];
            Event::create($row + ['type' => 'tap']);
            if ($review) {
                Event::create($row + ['type' => 'click', 'target' => "review:{$review}"]);
            }
        }
    }

    private function rate(int $stars, string $local, Waiter $w): void
    {
        SurveyAnswer::create(['restaurant_id' => $this->r->id, 'branch_id' => $w->branch_id, 'waiter_id' => $w->id,
            'question_id' => $this->r->questions()->where('key', 'food_taste')->value('id'), 'session_token' => Str::random(20),
            'value_int' => $stars, 'locale' => 'es', 'answered_at' => CarbonImmutable::parse($local, self::TZ)->utc()]);
    }

    private function open(string $path): TestResponse
    {
        return $this->actingAs($this->owner)->get('/admin/r/tunaazul'.$path)->assertOk();
    }

    private function filter(string $query, string $default = 'semana'): StatsFilter
    {
        return StatsFilter::from(Request::create('/x?'.$query), $this->r, $default, withWaiter: true);
    }

    public function test_meseros_filters_by_the_branch_where_the_visit_happened(): void
    {
        $this->visits(3, '2026-11-17 14:00', $this->ana);
        $this->visits(2, '2026-11-17 14:00', $this->luis);
        $this->visits(1, '2026-11-10 14:00', $this->luis, branch: 'versalles');   // Luis covered a shift there

        $rows = fn (string $q) => collect($this->open('/equipo'.$q)->viewData('stats'))->pluck('visits', 'name')->all();
        $this->assertSame(['Ana' => 3, 'Luis' => 3], $rows(''));
        $this->assertSame(['Ana' => 3, 'Luis' => 1], $rows('?sucursal=versalles'));
        $this->assertSame(['Luis' => 2], $rows('?sucursal=olas-altas'));
        $this->assertSame(['Ana' => 3, 'Luis' => 3], $rows('?sucursal=no-existe'));

        $page = $this->open('/equipo?sucursal=olas-altas');
        $page->assertSee('Todas las sucursales')->assertSee('Total Olas Altas')->assertSee('Editar meseros de Olas Altas');
        $this->assertSame(['Luis'], $page->viewData('waiters')->pluck('name')->all());   // the edit list follows too
    }

    public function test_meseros_sorts_and_puts_small_samples_last(): void
    {
        $this->visits(5, '2026-11-17 14:00', $this->ana);
        $this->visits(2, '2026-11-17 14:00', $this->luis, 'google');
        $eva = $this->waiter('Eva', 'versalles');
        $this->rate(5, '2026-11-17 14:00', $eva);                       // one perfect answer isn't a ranking
        foreach ([4, 4, 5] as $s) {
            $this->rate($s, '2026-11-17 14:00', $this->luis);
        }

        $order = fn (string $q) => collect($this->open('/equipo'.$q)->viewData('stats'))->pluck('name')->all();
        $this->assertSame(['Ana', 'Luis', 'Eva'], $order(''));
        $this->assertSame('Luis', $order('?orden=resenas')[0]);
        $this->assertSame(['Luis', 'Eva', 'Ana'], $order('?orden=calificacion'));
        $this->assertSame(['Ana', 'Eva', 'Luis'], $order('?orden=nombre'));
        $this->assertSame(['Ana', 'Luis', 'Eva'], $order('?orden=drop'));
        $this->open('/equipo')->assertSee('100% de sus visitas');
        $this->open('/equipo?orden=nombre')->assertSee('orden=nombre', false);     // the branch tabs keep the order
    }

    public function test_dashboard_filters_by_branch_and_waiter(): void
    {
        $this->visits(3, '2026-11-17 14:00', $this->ana, 'google');
        $this->visits(2, '2026-11-17 20:00', $this->luis);
        foreach ([[$this->ana, 'La sopa llegó fría'], [$this->luis, 'Muy ruidoso']] as [$w, $text]) {
            ManagerMessage::create(['restaurant_id' => $this->r->id, 'branch_id' => $w->branch_id, 'waiter_id' => $w->id, 'message' => $text, 'created_at' => now()]);
        }

        $all = $this->open('');
        $this->assertSame(5, $all->viewData('d')['visits']['total']);
        $all->assertSee('Comparar sucursales')->assertSee('60% de las visitas')->assertSee('La sopa llegó fría')->assertSee('Muy ruidoso')->assertSee('Cuándo hay más visitas');

        $olas = $this->open('?sucursal=olas-altas');
        $this->assertSame(2, $olas->viewData('d')['visits']['total']);
        $this->assertSame(1, $olas->viewData('pendingCount'));
        $this->assertSame(2, collect($olas->viewData('trend'))->sum('visits'));
        $olas->assertDontSee('Comparar sucursales')->assertDontSee('La sopa llegó fría');

        $ana = $this->open("?mesero={$this->ana->id}");
        $this->assertSame(3, $ana->viewData('d')['visits']['total']);
        $this->assertSame(3, $ana->viewData('d')['clicks']['review_visits']);
        $ana->assertSee('<h1>Ana</h1>', false)->assertDontSee('Muy ruidoso');

        // A waiter of another restaurant is not a filter (nor a way to learn their name).
        $other = Restaurant::create(['slug' => 'otro', 'name' => 'Otro', 'enabled_blocks' => ['menu'], 'modules' => ['menu', 'waiters']]);
        $pepe = Waiter::create(['restaurant_id' => $other->id, 'name' => 'Pepe Ajeno', 'active' => true]);
        $this->assertSame(5, $this->open("?mesero={$pepe->id}")->assertDontSee('Pepe Ajeno')->viewData('d')['visits']['total']);
        $this->open('?mesero[]=1&sucursal[]=x&periodo[]=y&desde[]=z');   // junk: the default view
    }

    public function test_a_running_week_is_compared_with_the_same_stretch_of_the_last_one(): void
    {
        $this->visits(4, '2026-11-17 14:00', $this->ana);
        $this->visits(3, '2026-11-10 14:00', $this->ana);     // last Tuesday: counts
        $this->visits(9, '2026-11-13 21:00', $this->ana);     // last Friday: this week hasn't got there yet

        $page = $this->open('');
        $this->assertSame(3, $page->viewData('d')['previous']['visits']);
        $page->assertSee('▲ 1')->assertSee('vs. la semana pasada a estas alturas');

        // Last week, finished: whole week against whole week; nothing before it, so no arrow.
        $last = $this->open('?periodo=pasada');
        $this->assertSame([12, 0], [$last->viewData('d')['visits']['total'], $last->viewData('d')['previous']['visits']]);
        $last->assertDontSee('vs. la semana anterior');
    }

    public function test_periods(): void
    {
        $span = fn (string $q) => [($f = $this->filter($q))->start->toDateString(), $f->end->subDay()->toDateString()];
        $this->assertSame(['2026-11-16', '2026-11-22'], $span(''));
        $this->assertSame(['2026-11-18', '2026-11-18'], $span('periodo=hoy'));
        $this->assertSame(['2026-11-09', '2026-11-15'], $span('periodo=pasada'));
        $this->assertSame(['2026-10-20', '2026-11-18'], $span('periodo=30d'));
        $this->assertSame(['2026-10-20', '2026-11-18'], $span('dias=30'));                                   // old links
        $this->assertSame(['2026-11-01', '2026-11-05'], $span('periodo=fechas&desde=2026-11-01&hasta=2026-11-05'));
        $this->assertSame(['2026-11-01', '2026-11-05'], $span('periodo=fechas&desde=2026-11-05&hasta=2026-11-01'));   // swapped
        $this->assertSame(['2026-11-12', '2026-11-18'], $span('periodo=fechas&desde=2026-02-31&hasta=hoy'));  // not dates
        $this->assertSame(['2026-11-10', '2026-11-18'], $span('periodo=fechas&desde=2026-11-10&hasta=2027-01-01')); // no future
        $this->assertSame(StatsFilter::MAX_DAYS, $this->filter('periodo=fechas&desde=1999-01-01')->days());

        $this->assertSame('2026-11-11 14:00', $this->filter('periodo=hoy')->previous()[1]->format('Y-m-d H:i'));   // a Wednesday against a Wednesday
        $this->assertSame('vs. el miércoles pasado a esta hora', $this->filter('periodo=hoy')->versus());
        $this->assertSame('16 al 22 de noviembre de 2026', $this->filter('')->dates());
        $this->assertSame('20 de octubre al 18 de noviembre de 2026', $this->filter('periodo=30d')->dates());
        $this->assertSame(['sucursal' => 'versalles', 'periodo' => 'hoy'], $this->filter('sucursal=versalles&periodo=hoy')->query());
    }

    public function test_highlights_and_busy_hours(): void
    {
        $this->visits(9, '2026-11-17 20:00', $this->ana, 'google');
        $this->visits(1, '2026-11-17 01:00', $this->ana);                    // 1 am: still Monday night
        $this->visits(4, '2026-11-17 13:00', $this->luis);

        $page = $this->open('?periodo=30d');
        $rhythm = $page->viewData('rhythm');
        $this->assertSame(['lunes' => 1, 'martes' => 13], array_filter(array_column($rhythm['days'], 'visits', 'label')));
        $this->assertSame([0, 4, 0, 9, 1], array_column($rhythm['hours'], 'visits'));
        $page->assertSee('Lo más destacado')->assertSee('Ana es quien más comparte su tarjeta: 10 visitas.')
            ->assertSee('De cada 100 visitas, 64 abrieron una página de reseñas.')
            ->assertSee('Las horas con más movimiento: 6 a 9 pm, con 64% de las visitas.');
        $this->open('?periodo=hoy')->assertDontSee('Lo más destacado');       // nothing today: nothing to say
    }

    public function test_a_restaurant_with_one_branch_and_no_waiters_gets_only_the_period(): void
    {
        $one = Restaurant::create(['slug' => 'uno', 'name' => 'Uno', 'enabled_blocks' => ['menu'], 'modules' => ['menu']]);
        Branch::create(['restaurant_id' => $one->id, 'slug' => 'centro', 'name' => 'Centro', 'is_default' => true]);
        $this->owner->restaurants()->attach($one->id, ['role' => 'owner']);

        $this->actingAs($this->owner->fresh())->get('/admin/r/uno')->assertOk()
            ->assertSee('id="f-periodo"', false)->assertDontSee('Todas las sucursales')->assertDontSee('id="f-mesero"', false)->assertDontSee('Comparar sucursales');
    }
}
