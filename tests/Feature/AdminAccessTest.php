<?php

namespace Tests\Feature;

use App\Http\Middleware\AdminKey;
use App\Mail\LoginLinkMail;
use App\Models\Branch;
use App\Models\Card;
use App\Models\ManagerMessage;
use App\Models\Restaurant;
use App\Models\SurveyQuestion;
use App\Models\User;
use App\Models\Waiter;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'test-admin-key-0123456789';

    private Restaurant $tuna;
    private Restaurant $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['tapflower.admin_key' => self::KEY, 'tapflower.admin_email' => 'admin@example.test']);
        $this->tuna = Restaurant::where('slug', 'tunaazul')->firstOrFail();
        $this->other = Restaurant::create(['slug' => 'otro', 'name' => 'Otro Lugar', 'enabled_blocks' => ['menu']]);
        Branch::create(['restaurant_id' => $this->other->id, 'slug' => 'centro', 'name' => 'Centro', 'is_default' => true]);
    }

    private function user(string $role, ?Restaurant $r = null, string $email = 'persona@example.test'): User
    {
        $u = User::create(['name' => ucfirst($role), 'email' => $email, 'active' => true]);
        $u->restaurants()->attach(($r ?? $this->tuna)->id, ['role' => $role]);

        return $u;
    }

    /** Every per-restaurant GET page, by the ability it needs. */
    private function pages(string $slug): array
    {
        return [
            "/admin/r/{$slug}/equipo" => 'manage', "/admin/r/{$slug}/tarjetas" => 'manage', "/admin/r/{$slug}/mensajes" => 'manage',
            "/admin/reportes/{$slug}/2026-11-16" => 'manage', "/admin/reportes/{$slug}/2026-11-16/csv" => 'manage',
            "/admin/r/{$slug}/pagina" => 'content', "/admin/r/{$slug}/sucursales" => 'content', "/admin/r/{$slug}/diseno" => 'content', "/admin/r/{$slug}/encuesta" => 'content',
        ];
    }

    public function test_nobody_signed_in_gets_404_everywhere(): void
    {
        foreach ([...array_keys($this->pages('tunaazul')), '/admin', '/admin/reportes', '/admin/usuarios', '/admin/tarjetas', '/admin/revisar'] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->get('/admin?key=wrong-key-0123456789')->assertNotFound();
    }

    public function test_key_link_signs_in_the_super_admin(): void
    {
        $this->get('/admin?key='.self::KEY)->assertRedirect('/admin');
        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $this->assertTrue($admin->is_admin);
        $this->assertAuthenticatedAs($admin);
        foreach (array_keys($this->pages('otro')) as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin/usuarios')->assertOk();

        // Changing the key signs key sessions out.
        config(['tapflower.admin_key' => 'a-brand-new-key-0123456789']);
        $this->get('/admin/usuarios')->assertNotFound();
        $this->assertGuest();
        $this->assertSame(1, User::where('is_admin', true)->count());
    }

    public function test_owner_sees_only_their_restaurant(): void
    {
        $owner = $this->user('owner');
        foreach (array_keys($this->pages('tunaazul')) as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }
        foreach (array_keys($this->pages('otro')) as $url) {
            $this->actingAs($owner)->get($url)->assertNotFound();
        }
        foreach (['/admin/usuarios', '/admin/tarjetas', '/admin/revisar', '/admin/revisar/K7Q2MX'] as $url) {
            $this->actingAs($owner)->get($url)->assertNotFound();
        }

        // Reports list: a foreign ?r= falls back to their own restaurant, and the switcher lists only theirs.
        $this->actingAs($owner)->get('/admin/reportes?r=otro')->assertOk()->assertSee('Tuna Azul')->assertDontSee('Otro Lugar');
        $this->actingAs($owner)->get('/admin/pagina')->assertRedirect('/admin/r/tunaazul/pagina');
        $this->actingAs($owner)->get('/admin/r/tunaazul/equipo')->assertDontSee('Usuarios')->assertDontSee('Lotes')->assertSee('Encuesta');
    }

    public function test_owner_cannot_write_to_another_restaurant(): void
    {
        $owner = $this->user('owner');
        $theirWaiter = Waiter::create(['restaurant_id' => $this->other->id, 'name' => 'Ajeno']);
        $theirMsg = ManagerMessage::create(['restaurant_id' => $this->other->id, 'message' => 'privado']);
        $theirQ = SurveyQuestion::create(['restaurant_id' => $this->other->id, 'key' => 'x', 'type' => 'rating', 'prompt' => ['es' => 'X']]);
        $card = Card::create(['code' => 'H4N7PQ']);
        $card->assignTo($this->other);

        $this->actingAs($owner)->post('/admin/r/otro/equipo', ['name' => 'Intruso'])->assertNotFound();
        $this->actingAs($owner)->post("/admin/r/otro/equipo/{$theirWaiter->id}", ['name' => 'X', 'active' => 1])->assertNotFound();
        $this->actingAs($owner)->post('/admin/r/otro/tarjetas/H4N7PQ/estado', ['action' => 'desactivar'])->assertNotFound();
        $this->actingAs($owner)->post("/admin/r/otro/mensajes/{$theirMsg->id}", ['handled' => 1])->assertNotFound();
        $this->actingAs($owner)->post('/admin/r/otro/pagina', ['name' => 'Hackeado', 'blocks' => ['menu']])->assertNotFound();
        $this->actingAs($owner)->post("/admin/r/otro/encuesta/preguntas/{$theirQ->id}", ['group' => 'main', 'prompt_es' => 'Hack'])->assertNotFound();
        $this->actingAs($owner)->post('/admin/reportes/otro/2026-11-16/enviar')->assertNotFound();
        $this->actingAs($owner)->post('/admin/reportes/otro/destinatarios', ['report_email' => 'x@example.test'])->assertNotFound();
        // Through their own restaurant's URL, with another restaurant's ids.
        $this->actingAs($owner)->post("/admin/r/tunaazul/mensajes/{$theirMsg->id}", ['handled' => 1])->assertNotFound();
        $this->actingAs($owner)->post('/admin/r/tunaazul/tarjetas/asignar', ['code' => 'H4N7PQ', 'holder' => 'b:'.$this->tuna->defaultBranch()->id])->assertSessionHasErrors('code');

        $this->assertSame('Otro Lugar', $this->other->refresh()->name);
        $this->assertSame('active', $card->refresh()->status);
        $this->assertNull($theirMsg->refresh()->handled_at);
        $this->assertSame(0, Waiter::where('name', 'Intruso')->count());
    }

    public function test_manager_cannot_edit_content(): void
    {
        $manager = $this->user('manager');
        foreach ($this->pages('tunaazul') as $url => $ability) {
            $res = $this->actingAs($manager)->get($url);
            $ability === 'manage' ? $res->assertOk() : $res->assertNotFound();
        }
        $this->actingAs($manager)->post('/admin/r/tunaazul/encuesta/ajustes', ['mode' => 'off'])->assertNotFound();
        $this->actingAs($manager)->post('/admin/reportes/tunaazul/destinatarios', ['report_email' => 'x@example.test'])->assertNotFound();
        $this->actingAs($manager)->get('/admin/reportes')->assertOk()->assertDontSee('name="report_email"', false);
        $this->actingAs($manager)->get('/admin/r/tunaazul/equipo')->assertDontSee('>Encuesta<', false);
    }

    public function test_personal_link_signs_in_and_new_link_replaces_it(): void
    {
        $owner = $this->user('owner');
        $link = $owner->issueLoginLink();
        $path = parse_url($link, PHP_URL_PATH);

        $this->get($path)->assertRedirect('/admin');
        $this->assertAuthenticatedAs($owner);
        $this->assertNotNull($owner->refresh()->last_login_at);
        $this->assertNotSame(substr($path, 8), $owner->login_token_hash);   // only the hash is stored
        $this->get('/admin/r/tunaazul/equipo')->assertOk();

        $this->post('/admin/salir')->assertRedirect('/');
        $this->assertGuest();
        $this->get('/admin/r/tunaazul/equipo')->assertNotFound();

        $owner->issueLoginLink();
        $this->get($path)->assertNotFound();
        $this->get('/entrar/'.str_repeat('a', 48))->assertNotFound();
    }

    public function test_new_link_ends_open_sessions_and_links_expire(): void
    {
        $owner = $this->user('owner');
        $path = parse_url($owner->issueLoginLink(), PHP_URL_PATH);
        $this->get($path);
        $this->get('/admin/r/tunaazul/equipo')->assertOk();

        // "Nuevo enlace" (e.g. the old one was forwarded): the session opened with the old link ends.
        $fresh = parse_url($owner->issueLoginLink(), PHP_URL_PATH);
        $this->get('/admin/r/tunaazul/equipo')->assertNotFound();
        $this->assertGuest();

        $this->get($fresh)->assertRedirect('/admin');
        $this->get('/admin/r/tunaazul/equipo')->assertOk();

        // Links stop working after LOGIN_LINK_DAYS; an open session isn't affected by that.
        $this->travel(User::LOGIN_LINK_DAYS + 1)->days();
        $this->post('/admin/salir');
        $this->get($fresh)->assertNotFound();
    }

    public function test_deactivated_user_is_signed_out(): void
    {
        $owner = $this->user('owner');
        $path = parse_url($owner->issueLoginLink(), PHP_URL_PATH);
        $this->get($path);
        $this->get('/admin/r/tunaazul/equipo')->assertOk();

        $owner->update(['active' => false]);
        $this->get('/admin/r/tunaazul/equipo')->assertNotFound();
        $this->assertGuest();
        $this->get($path)->assertNotFound();
    }

    public function test_super_admin_manages_users(): void
    {
        Mail::fake();
        $admin = $this->withSession([AdminKey::SESSION => hash('sha256', self::KEY)]);

        $admin->post('/admin/usuarios', ['name' => 'Dueña Tuna', 'email' => 'Duena@Example.test', 'restaurant_id' => $this->tuna->id, 'role' => 'owner'])
            ->assertSessionHas('login_link');
        $u = User::where('email', 'duena@example.test')->firstOrFail();
        $this->assertSame('owner', $u->roleFor($this->tuna));
        $this->assertNull($u->roleFor($this->other));

        $admin->post('/admin/usuarios', ['name' => 'Otra', 'email' => 'duena@example.test', 'restaurant_id' => $this->tuna->id, 'role' => 'owner'])->assertSessionHasErrors('email');

        $admin->post("/admin/usuarios/{$u->id}/acceso", ['restaurant_id' => $this->other->id, 'role' => 'manager']);
        $this->assertSame('manager', $u->roleFor($this->other));
        $admin->post("/admin/usuarios/{$u->id}/acceso", ['restaurant_id' => $this->tuna->id, 'role' => 'none']);
        $this->assertNull($u->roleFor($this->tuna));

        $old = $u->refresh()->login_token_hash;
        $admin->post("/admin/usuarios/{$u->id}/enlace", ['send' => 1])->assertSessionHas('status');
        Mail::assertSent(LoginLinkMail::class, fn ($m) => $m->hasTo('duena@example.test') && str_contains($m->link, '/entrar/'));
        $this->assertNotSame($old, $u->refresh()->login_token_hash);

        $admin->post("/admin/usuarios/{$u->id}", ['name' => 'Dueña Tuna', 'email' => 'duena@example.test', 'active' => 0]);
        $this->assertFalse($u->refresh()->active);
        $this->assertNull($u->login_token_hash);

        $admin->get('/admin/usuarios')->assertOk()->assertSee('Dueña Tuna')->assertSee('Desactivado');

        // The super-admin account itself isn't editable from here.
        $super = User::where('is_admin', true)->firstOrFail();
        $admin->post("/admin/usuarios/{$super->id}", ['name' => 'X', 'email' => 'x@example.test', 'active' => 0])->assertNotFound();
        $this->assertTrue($super->refresh()->active);
    }

    public function test_dashboard_shows_this_week_and_is_gated(): void
    {
        $owner = $this->user('owner');
        $ana = Waiter::create(['restaurant_id' => $this->tuna->id, 'branch_id' => $this->tuna->defaultBranch()->id, 'name' => 'Ana Dashboard']);
        $card = Card::create(['code' => 'K7Q2MX']);
        $card->assignTo($this->tuna, $ana);
        $this->get('/c/K7Q2MX?n', ['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1']);
        ManagerMessage::create(['restaurant_id' => $this->tuna->id, 'message' => 'Mensaje pendiente de prueba']);

        $this->actingAs($owner)->get('/admin')->assertRedirect('/admin/r/tunaazul');
        $this->actingAs($owner)->get('/admin/r/tunaazul')->assertOk()
            ->assertSee('Mensajes pendientes')->assertSee('Mensaje pendiente de prueba')
            ->assertSee('Ana Dashboard')->assertSee('id="petals"', false)->assertSee('Visitas por semana');
        $this->actingAs($owner)->get('/admin/r/otro')->assertNotFound();
        $this->get('/admin/r/tunaazul')->assertOk();   // same session, still signed in
    }

    public function test_login_link_email_renders(): void
    {
        $owner = $this->user('owner');
        $text = (new LoginLinkMail($owner, 'https://example.test/entrar/abc'))->render();
        $this->assertStringContainsString('https://example.test/entrar/abc', $text);
        $this->assertStringContainsString('Tuna Azul', $text);
    }
}
