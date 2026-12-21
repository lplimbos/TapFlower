<?php

namespace Tests\Feature;

use App\Http\Middleware\AdminKey;
use App\Models\Card;
use App\Models\CardAssignment;
use App\Models\Event;
use App\Models\ManagerMessage;
use App\Models\Restaurant;
use App\Models\Waiter;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTeamTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'test-admin-key-0123456789';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function restaurant(): Restaurant
    {
        return Restaurant::where('slug', 'tunaazul')->firstOrFail();
    }

    private function admin(): static
    {
        config(['tapflower.admin_key' => self::KEY]);

        return $this->withSession([AdminKey::SESSION => hash('sha256', self::KEY)]);
    }

    private function card(string $code = 'K7Q2MX'): Card
    {
        $card = Card::create(['code' => $code, 'batch' => 'test-1']);
        $card->assignTo($this->restaurant());

        return $card->refresh();
    }

    private function waiter(string $name, string $branch = 'versalles'): Waiter
    {
        $r = $this->restaurant();

        return Waiter::create(['restaurant_id' => $r->id, 'branch_id' => $r->branches()->where('slug', $branch)->value('id'), 'name' => $name]);
    }

    private function recordView(string $code, string $type, int $daysAgo): void
    {
        $card = Card::where('code', $code)->firstOrFail();
        Event::create(['type' => $type, 'restaurant_id' => $card->restaurant_id, 'card_id' => $card->id,
            'waiter_id' => $card->waiter_id, 'occurred_at' => now()->subDays($daysAgo)]);
    }

    public function test_waiters_page_shows_each_waiters_numbers_for_the_period(): void
    {
        $r = $this->restaurant();
        $ana = $this->waiter('Ana');
        $this->waiter('Beto');
        $this->card()->assignTo($r, $ana);

        $this->recordView('K7Q2MX', 'tap', 1);
        $this->recordView('K7Q2MX', 'tap', 2);
        $this->recordView('K7Q2MX', 'scan', 20);
        $this->recordView('K7Q2MX', 'tap', 200);
        foreach (['review:google', 'review:google', 'review:tripadvisor', 'menu'] as $target) {
            Event::create(['type' => 'click', 'target' => $target, 'restaurant_id' => $r->id, 'waiter_id' => $ana->id,
                'branch_id' => $ana->branch_id, 'occurred_at' => now()->subDay()]);
        }

        $rows = fn (string $query) => collect($this->admin()->get('/admin/r/tunaazul/equipo'.$query)->assertOk()->viewData('stats'))->keyBy('name');

        $month = $rows('');
        $this->assertSame([3, 2, 1], [$month['Ana']['visits'], $month['Ana']['tap'], $month['Ana']['scan']]);
        $this->assertSame(0, $month['Beto']['visits']); // listed even with nothing yet
        $this->assertSame('Ana', $month->keys()->first());
        $this->assertSame(3, $month['Ana']['review_clicks']);
        $this->assertSame(['google' => 2, 'tripadvisor' => 1], $month['Ana']['review_sites']);
        $this->assertSame([], $month['Beto']['review_sites']);

        $this->assertSame(2, $rows('?dias=7')['Ana']['visits']);
        $this->assertSame(3, $rows('?dias=90')['Ana']['visits']);
        $this->assertSame(3, $rows('?dias=999')['Ana']['visits']); // unknown period: 30 days

        $this->admin()->get('/admin/r/tunaazul/equipo')->assertSee('Cómo va cada mesero')->assertSee('2 NFC · 1 QR')->assertSee('2 Google · 1 TripAdvisor');
    }

    public function test_waiters_page_and_dashboard_flag_possible_self_scans(): void
    {
        $r = $this->restaurant();
        $ana = $this->waiter('Ana');
        $this->waiter('Beto');
        $this->card()->assignTo($r, $ana);
        $this->recordView('K7Q2MX', 'tap', 3);
        $this->recordView('K7Q2MX', 'tap', 2);
        foreach ([3, 2] as $i => $daysAgo) {   // the same phone opens Ana's card on two visits and clicks Google
            Event::create(['type' => 'click', 'target' => 'review:google', 'restaurant_id' => $r->id, 'waiter_id' => $ana->id,
                'branch_id' => $ana->branch_id, 'session_token' => "visit-{$i}", 'device_hash' => str_repeat('d', 64),
                'occurred_at' => now()->subDays($daysAgo)]);
        }

        $this->admin()->get('/admin/r/tunaazul/equipo')->assertOk()
            ->assertSee('2 por revisar')->assertSee('Clics a reseñas por revisar')
            ->assertSee('2 clics de un teléfono que repite en sus tarjetas');
    }

    public function test_waiters_page_says_so_when_there_is_nothing_yet(): void
    {
        $this->waiter('Ana');

        $this->admin()->get('/admin/r/tunaazul/equipo')->assertOk()->assertSee('Todavía no hay visitas');
    }

    public function test_admin_pages_need_the_key(): void
    {
        $this->get('/admin/r/tunaazul/equipo')->assertRedirect('/entrar');
        $this->get('/admin/r/tunaazul/tarjetas')->assertRedirect('/entrar');
        $this->get('/admin/r/tunaazul/mensajes')->assertRedirect('/entrar');
        $this->post('/admin/r/tunaazul/equipo', ['name' => 'Ana'])->assertRedirect('/entrar');
        $this->assertSame(0, Waiter::count());
    }

    public function test_add_waiter_and_list(): void
    {
        $olas = $this->restaurant()->branches()->where('slug', 'olas-altas')->first();
        $this->admin()->post('/admin/r/tunaazul/equipo', ['name' => '  Ana López ', 'branch_id' => $olas->id])
            ->assertRedirect()->assertSessionHas('status');
        $ana = Waiter::firstOrFail();
        $this->assertSame('Ana López', $ana->name);
        $this->assertSame($olas->id, (int) $ana->branch_id);

        // Same name twice is refused.
        $this->admin()->post('/admin/r/tunaazul/equipo', ['name' => 'Ana López'])->assertSessionHasErrors('name');
        $this->assertSame(1, Waiter::count());

        $this->admin()->get('/admin/equipo')->assertRedirect('/admin/r/tunaazul/equipo');
        $this->admin()->get('/admin/r/tunaazul/equipo')->assertOk()->assertSee('Ana López')->assertSee('Olas Altas');
    }

    public function test_assign_card_by_printed_code_keeps_history(): void
    {
        $card = $this->card();
        $ana = $this->waiter('Ana');
        $luis = $this->waiter('Luis', 'olas-altas');

        $this->admin()->post('/admin/r/tunaazul/tarjetas/asignar', ['code' => 'k7q2mx', 'holder' => "w:{$ana->id}"])
            ->assertSessionHas('status', 'Tarjeta K7Q2MX: ahora la tiene Ana.');
        $this->assertSame($ana->id, (int) $card->refresh()->waiter_id);

        // Re-saving the same holder doesn't split the history.
        $this->admin()->post('/admin/r/tunaazul/tarjetas/asignar', ['code' => 'K7Q2MX', 'holder' => "w:{$ana->id}"]);
        $this->assertSame(2, CardAssignment::where('card_id', $card->id)->count()); // batch + Ana

        $this->travel(1)->hours();
        $this->admin()->post('/admin/r/tunaazul/tarjetas/asignar', ['code' => 'K7Q2MX', 'holder' => "w:{$luis->id}"]);
        $card->refresh();
        $this->assertSame($luis->id, (int) $card->waiter_id);
        $this->assertSame($luis->branch_id, $card->branch_id);              // branch follows the waiter
        $this->assertSame($ana->id, (int) $card->holderAt(now()->subMinutes(30))->waiter_id);

        // Back to no waiter at a branch.
        $versalles = $this->restaurant()->defaultBranch();
        $this->admin()->post('/admin/r/tunaazul/tarjetas/asignar', ['code' => 'K7Q2MX', 'holder' => "b:{$versalles->id}"]);
        $card->refresh();
        $this->assertNull($card->waiter_id);
        $this->assertSame($versalles->id, (int) $card->branch_id);
        $this->assertSame(1, CardAssignment::where('card_id', $card->id)->whereNull('ends_at')->count());
    }

    public function test_assign_refuses_unknown_card_foreign_waiter_and_inactive_waiter(): void
    {
        $this->card();
        $other = Restaurant::create(['slug' => 'otro', 'name' => 'Otro']);
        $foreign = Waiter::create(['restaurant_id' => $other->id, 'name' => 'Ajeno']);
        $gone = $this->waiter('Ex');
        $gone->update(['active' => false]);

        $this->admin()->post('/admin/r/tunaazul/tarjetas/asignar', ['code' => 'ZZZZZZ', 'holder' => "w:{$gone->id}"])->assertSessionHasErrors();
        $this->admin()->post('/admin/r/tunaazul/tarjetas/asignar', ['code' => 'K7Q2MX', 'holder' => "w:{$foreign->id}"])->assertSessionHasErrors('holder');
        $this->admin()->post('/admin/r/tunaazul/tarjetas/asignar', ['code' => 'K7Q2MX', 'holder' => "w:{$gone->id}"])->assertSessionHasErrors('holder');

        // A card of another restaurant can't be assigned from this one.
        $theirs = Card::create(['code' => 'H4N7PQ']);
        $theirs->assignTo($other);
        $this->admin()->post('/admin/r/tunaazul/tarjetas/asignar', ['code' => 'H4N7PQ', 'holder' => 'b:'.$this->restaurant()->defaultBranch()->id])->assertSessionHasErrors('code');
        $this->assertSame($other->id, (int) $theirs->refresh()->restaurant_id);
    }

    public function test_moving_and_deactivating_a_waiter_updates_their_cards(): void
    {
        $card = $this->card();
        $ana = $this->waiter('Ana');
        $card->assignTo($this->restaurant(), $ana);
        $olas = $this->restaurant()->branches()->where('slug', 'olas-altas')->first();

        $this->travel(1)->hours();
        $this->admin()->post("/admin/r/tunaazul/equipo/{$ana->id}", ['name' => 'Ana', 'branch_id' => $olas->id, 'active' => 1]);
        $card->refresh();
        $this->assertSame($olas->id, (int) $card->branch_id);
        $this->assertSame($ana->id, (int) $card->waiter_id);
        $this->assertNotSame($olas->id, (int) $card->holderAt(now()->subMinutes(30))->branch_id); // history kept

        $this->travel(1)->hours();
        $this->admin()->post("/admin/r/tunaazul/equipo/{$ana->id}", ['name' => 'Ana', 'branch_id' => $olas->id, 'active' => 0])
            ->assertSessionHas('status', 'Ana: guardado. Sus 1 tarjeta(s) quedaron sin mesero.');
        $card->refresh();
        $this->assertFalse($ana->refresh()->active);
        $this->assertNull($card->waiter_id);
        $this->assertSame($olas->id, (int) $card->branch_id);   // stays at the waiter's branch
        $this->assertTrue($card->isLive());
    }

    public function test_disable_and_enable_a_card(): void
    {
        $card = $this->card();
        $ana = $this->waiter('Ana');
        $card->assignTo($this->restaurant(), $ana);

        $this->get('/c/K7Q2MX?n')->assertOk();
        $this->admin()->post('/admin/r/tunaazul/tarjetas/K7Q2MX/estado', ['action' => 'desactivar'])->assertSessionHas('status');
        $card->refresh();
        $this->assertSame('disabled', $card->status);
        $this->assertNull($card->waiter_id);
        $this->assertSame(0, CardAssignment::where('card_id', $card->id)->whereNull('ends_at')->count());
        $this->get('/c/K7Q2MX?n')->assertNotFound();

        $this->admin()->post('/admin/r/tunaazul/tarjetas/asignar', ['code' => 'K7Q2MX', 'holder' => "w:{$ana->id}"])->assertSessionHasErrors('code');

        $this->admin()->post('/admin/r/tunaazul/tarjetas/K7Q2MX/estado', ['action' => 'activar']);
        $this->assertTrue($card->refresh()->isLive());
        $this->get('/c/K7Q2MX?n')->assertOk();
    }

    public function test_cards_page_lists_and_filters(): void
    {
        $this->card('K7Q2MX');
        $b = $this->card('H4N7PQ');
        $ana = $this->waiter('Ana');
        $b->assignTo($this->restaurant(), $ana);

        $this->admin()->get('/admin/r/tunaazul/tarjetas')->assertOk()->assertSee('K7Q2MX')->assertSee('H4N7PQ')->assertSee('Sin mesero (1)');
        $this->admin()->get('/admin/r/tunaazul/tarjetas?ver=sin-mesero')->assertOk()->assertSee('K7Q2MX')->assertDontSee('<strong>H4N7PQ</strong>', false);
    }

    public function test_message_inbox_marks_handled(): void
    {
        $r = $this->restaurant();
        $m = ManagerMessage::create(['restaurant_id' => $r->id, 'message' => 'La sopa llegó fría', 'contact_name' => 'Pedro', 'contact_phone' => '+52 322 000 0000']);
        ManagerMessage::create(['restaurant_id' => $r->id, 'message' => 'Todo bien, gracias']);

        $this->admin()->get('/admin/mensajes')->assertRedirect('/admin/r/tunaazul/mensajes');
        $this->admin()->get('/admin/r/tunaazul/mensajes')->assertOk()
            ->assertSee('La sopa llegó fría')->assertSee('wa.me/523220000000', false)->assertSee('Pendientes (2)');

        $this->admin()->post("/admin/r/tunaazul/mensajes/{$m->id}", ['handled' => 1, 'note' => 'Llamamos, cupón'])->assertSessionHas('status');
        $m->refresh();
        $this->assertNotNull($m->handled_at);
        $this->assertSame('Llamamos, cupón', $m->handled_note);

        $this->admin()->get('/admin/r/tunaazul/mensajes')->assertOk()->assertDontSee('La sopa llegó fría')->assertSee('Pendientes (1)');
        $this->admin()->get('/admin/r/tunaazul/mensajes?ver=todos')->assertOk()->assertSee('La sopa llegó fría')->assertSee('Llamamos, cupón');

        $this->admin()->post("/admin/r/tunaazul/mensajes/{$m->id}", ['handled' => 0, 'note' => 'Llamamos, cupón']);
        $this->assertNull($m->refresh()->handled_at);

        // A message of another restaurant can't be touched from this one.
        $other = Restaurant::create(['slug' => 'otro', 'name' => 'Otro']);
        $theirs = ManagerMessage::create(['restaurant_id' => $other->id, 'message' => 'x']);
        $this->admin()->post("/admin/r/tunaazul/mensajes/{$theirs->id}", ['handled' => 1])->assertNotFound();
    }

    public function test_reseeding_keeps_admin_edits(): void
    {
        $r = $this->restaurant();
        $r->update(['name' => 'Tuna Azul PV']);
        $r->defaultBranch()->update(['phone' => '+523220000000']);

        $this->seed(DatabaseSeeder::class);
        $this->assertSame('Tuna Azul PV', $this->restaurant()->name);

        config(['tapflower.seed_overwrite' => true]);
        $this->seed(DatabaseSeeder::class);
        $this->assertSame('Tuna Azul', $this->restaurant()->name);
    }
}
