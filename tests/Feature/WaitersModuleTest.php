<?php

namespace Tests\Feature;

use App\Http\Middleware\AdminKey;
use App\Models\Card;
use App\Models\CardAssignment;
use App\Models\Restaurant;
use App\Models\User;
use App\Models\Waiter;
use App\Services\RestaurantImporter;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Waiters as a module (only Tuna Azul for now). Without it a restaurant's cards belong to a branch;
 * owners never see card options, only each waiter's card code.
 */
class WaitersModuleTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'test-admin-key-0123456789';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);   // Tuna Azul
        $importer = app(RestaurantImporter::class);
        foreach (['santahamburguesa', 'brasero'] as $slug) {
            $importer->import($importer->load($slug));
        }
    }

    private function r(string $slug): Restaurant
    {
        return Restaurant::where('slug', $slug)->firstOrFail();
    }

    private function admin(): static
    {
        config(['tapflower.admin_key' => self::KEY]);

        return $this->withSession([AdminKey::SESSION => hash('sha256', self::KEY)]);
    }

    private function owner(string $slug): User
    {
        $u = User::create(['name' => 'Dueño', 'email' => 'owner.'.$slug.'@example.test', 'active' => true]);
        $u->restaurants()->attach($this->r($slug)->id, ['role' => 'owner']);

        return $u;
    }

    /** A card held by a waiter, set up directly (as older data would be). */
    private function heldCard(Restaurant $r, string $code, string $name): Card
    {
        $waiter = Waiter::create(['restaurant_id' => $r->id, 'branch_id' => $r->defaultBranch()?->id, 'name' => $name, 'active' => true]);
        $card = Card::create(['code' => $code, 'batch' => 'test-1']);
        $card->assignTo($r, $waiter, now()->subWeek());

        return $card->refresh();
    }

    public function test_only_tuna_azul_has_the_waiters_module(): void
    {
        $this->assertTrue($this->r('tunaazul')->hasModule('waiters'));
        $this->assertFalse($this->r('santahamburguesa')->hasModule('waiters'));
        $this->assertFalse($this->r('brasero')->hasModule('waiters'));
    }

    public function test_tap_page_names_the_waiter_only_with_the_module(): void
    {
        $tuna = $this->heldCard($this->r('tunaazul'), 'K7Q2MX', 'Ana <b>');
        $this->heldCard($this->r('brasero'), 'H4N7PQ', 'Pepe');

        $this->get('/c/K7Q2MX?n')->assertOk()->assertSee('class="served-by"', false)
            ->assertSee('data-es="Te atendió" data-en="Served by"', false)->assertSee('Ana <b>');   // escaped
        $this->get('/c/H4N7PQ?n')->assertOk()->assertDontSee('class="served-by"', false)->assertDontSee('Pepe');
        $this->get('/tunaazul')->assertOk()->assertDontSee('class="served-by"', false);              // no card, no waiter

        Waiter::whereKey($tuna->waiter_id)->update(['active' => false]);
        $this->get('/c/K7Q2MX?n')->assertOk()->assertDontSee('class="served-by"', false);
    }

    public function test_without_the_module_there_is_no_meseros_screen(): void
    {
        $owner = $this->owner('santahamburguesa');
        $this->actingAs($owner)->get('/admin/r/santahamburguesa/equipo')->assertNotFound();
        $this->actingAs($owner)->post('/admin/r/santahamburguesa/equipo', ['name' => 'Ana'])->assertNotFound();
        $this->actingAs($owner)->get('/admin/r/santahamburguesa')->assertOk()
            ->assertDontSee('href="'.route('admin.team', 'santahamburguesa').'"', false)
            ->assertDontSee('Meseros esta semana');
        $this->admin()->get('/admin/r/santahamburguesa/equipo')->assertNotFound();
    }

    public function test_owner_sees_waiter_codes_but_no_card_options(): void
    {
        $tuna = $this->r('tunaazul');
        $this->heldCard($tuna, 'K7Q2MX', 'Ana');
        Card::create(['code' => 'H4N7PQ', 'batch' => 'test-1'])->assignTo($tuna);   // a spare card
        $owner = $this->owner('tunaazul');

        $this->actingAs($owner)->get('/admin/r/tunaazul/equipo')->assertOk()
            ->assertSee('Ana')->assertSee('K7Q2MX')->assertSee('Código de su tarjeta')
            ->assertDontSee('name="card"', false)->assertDontSee('H4N7PQ (libre)')
            ->assertDontSee('href="'.route('admin.rcards', 'tunaazul').'"', false);
        $this->actingAs($owner)->get('/admin/r/tunaazul/tarjetas')->assertNotFound();

        // Adding a waiter: a card in the form is ignored for the owner.
        $this->actingAs($owner)->post('/admin/r/tunaazul/equipo', ['name' => 'Luis', 'card' => 'H4N7PQ'])
            ->assertSessionHas('status', 'Luis agregado. Marketing Sunflower le asigna su tarjeta.');
        $this->assertNull(Card::where('code', 'H4N7PQ')->value('waiter_id'));

        // The agency still has every option.
        $this->admin()->get('/admin/r/tunaazul/equipo')->assertOk()->assertSee('name="card"', false)->assertSee('H4N7PQ (libre)');
        $this->admin()->get('/admin/r/tunaazul/tarjetas')->assertOk()->assertSee('Quién la tiene');
    }

    public function test_without_the_module_cards_go_to_a_branch_only(): void
    {
        $brasero = $this->r('brasero');
        Card::create(['code' => 'K7Q2MX', 'batch' => 'test-1'])->assignTo($brasero);
        $stray = Waiter::create(['restaurant_id' => $brasero->id, 'name' => 'Viejo', 'active' => true]);

        $this->admin()->get('/admin/r/brasero/tarjetas')->assertOk()
            ->assertSee('no tiene el módulo Meseros')->assertDontSee('Sin mesero (')->assertDontSee('Viejo');
        $this->admin()->post('/admin/r/brasero/tarjetas/asignar', ['code' => 'K7Q2MX', 'holder' => "w:{$stray->id}"])
            ->assertSessionHasErrors('holder');
        $this->admin()->post('/admin/r/brasero/tarjetas/asignar', ['code' => 'K7Q2MX', 'holder' => 'b:'.$brasero->defaultBranch()->id])
            ->assertSessionHasNoErrors();
        $this->assertNull(Card::where('code', 'K7Q2MX')->value('waiter_id'));
    }

    public function test_removing_the_module_moves_cards_to_their_branch_and_keeps_history(): void
    {
        $tuna = $this->r('tunaazul');
        $card = $this->heldCard($tuna, 'K7Q2MX', 'Ana');
        $ana = $card->waiter_id;
        $modules = array_values(array_diff($tuna->modules, ['waiters']));

        $this->admin()->post('/admin/modulos/tunaazul', ['modules' => $modules])
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'quitado: Meseros') && str_contains($s, '1 tarjeta(s)'));

        $card->refresh();
        $this->assertNull($card->waiter_id);
        $this->assertSame('active', $card->status);
        $this->assertSame((int) $tuna->defaultBranch()->id, (int) $card->branch_id);
        // Last week's taps are still Ana's; from now on the card is the branch's.
        $this->assertSame((int) $ana, (int) $card->holderAt(now()->subDays(3))->waiter_id);
        $this->assertNull($card->holderAt()->waiter_id);
        $this->assertTrue(Waiter::whereKey($ana)->exists());
    }

    public function test_migration_moves_waiter_cards_of_restaurants_without_the_module(): void
    {
        $brasero = $this->r('brasero');
        $card = $this->heldCard($brasero, 'K7Q2MX', 'Pepe');
        $tunaCard = $this->heldCard($this->r('tunaazul'), 'H4N7PQ', 'Ana');
        $pepe = $card->waiter_id;

        (require database_path('migrations/2026_12_15_100000_waiters_module.php'))->up();

        $this->assertNull($card->refresh()->waiter_id);
        $this->assertSame(2, CardAssignment::where('card_id', $card->id)->count());
        $this->assertSame((int) $pepe, (int) $card->holderAt(now()->subDays(3))->waiter_id);
        $this->assertNull($card->holderAt()->waiter_id);
        $this->assertNotNull($tunaCard->refresh()->waiter_id);   // Tuna Azul has the module
        $this->assertTrue($this->r('tunaazul')->hasModule('waiters'));
    }

    public function test_reports_and_alerts_leave_waiters_out_without_the_module(): void
    {
        $this->heldCard($this->r('tunaazul'), 'K7Q2MX', 'Ana');
        $this->heldCard($this->r('brasero'), 'H4N7PQ', 'Pepe');   // older data: a waiter at a restaurant without the module
        foreach (['K7Q2MX', 'H4N7PQ'] as $code) {
            $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)')->get("/c/{$code}?n");
        }
        $report = app(\App\Services\Reports\WeeklyReport::class);
        $end = \Carbon\CarbonImmutable::now()->addDay()->startOfDay();
        $build = fn (Restaurant $r) => (new \ReflectionMethod($report, 'period'))->invoke($report, $r, $end->subDays(7), $end);

        $this->assertSame([], $build($this->r('brasero'))['waiters']);
        $this->assertNotSame([], $build($this->r('tunaazul'))['waiters']);
    }
}
