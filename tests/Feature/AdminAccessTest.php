<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\LoginController;
use App\Http\Middleware\AdminKey;
use App\Mail\LoginCodeMail;
use App\Mail\LoginLinkMail;
use App\Models\Branch;
use App\Models\Card;
use App\Models\Event;
use App\Models\ManagerMessage;
use App\Models\Restaurant;
use App\Models\SurveyQuestion;
use App\Models\User;
use App\Models\Waiter;
use App\Services\SignIn;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
        $this->other = Restaurant::create(['slug' => 'otro', 'name' => 'Otro Lugar', 'enabled_blocks' => ['menu'], 'modules' => ['menu', 'survey', 'waiters', 'reports']]);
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
            "/admin/r/{$slug}/equipo" => 'manage', "/admin/r/{$slug}/mensajes" => 'manage',
            "/admin/reportes/{$slug}/2026-11-16" => 'manage', "/admin/reportes/{$slug}/2026-11-16/csv" => 'manage',
            "/admin/r/{$slug}/pagina" => 'content', "/admin/r/{$slug}/sucursales" => 'content', "/admin/r/{$slug}/diseno" => 'content', "/admin/r/{$slug}/encuesta" => 'content',
        ];
    }

    public function test_nobody_signed_in_is_sent_to_the_sign_in_page(): void
    {
        foreach ([...array_keys($this->pages('tunaazul')), ...array_keys($this->pages('no-existe')), '/admin', '/admin/reportes', '/admin/usuarios', '/admin/tarjetas', '/admin/revisar'] as $url) {
            $this->get($url)->assertRedirect('/entrar');   // unknown restaurants look the same
        }
        $this->post('/admin/r/tunaazul/equipo', ['name' => 'X'])->assertRedirect('/entrar');
        $this->get('/admin?key=wrong-key-0123456789')->assertNotFound();
        $this->get('/entrar')->assertOk()->assertSee('Entrar')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('Referrer-Policy', 'same-origin');
    }

    public function test_key_link_needs_the_emailed_code(): void
    {
        Mail::fake();
        $this->get('/admin?key='.self::KEY)->assertRedirect('/entrar/codigo');
        $this->assertGuest();
        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $this->assertTrue($admin->is_admin);

        $code = null;
        Mail::assertSent(LoginCodeMail::class, function ($m) use (&$code) { $code = $m->code; return $m->hasTo('admin@example.test'); });
        $this->get('/entrar/codigo')->assertOk()->assertSee('a•••@example.test');
        $this->post('/entrar/codigo', ['code' => $code])->assertRedirect('/admin');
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
        // Card options are Marketing Sunflower's, even for the owner's own restaurant.
        $this->actingAs($owner)->get('/admin/r/tunaazul/tarjetas')->assertNotFound();
        $this->actingAs($owner)->post('/admin/r/tunaazul/tarjetas/asignar', ['code' => 'H4N7PQ', 'holder' => 'b:'.$this->tuna->defaultBranch()->id])->assertNotFound();
        $this->actingAs($owner)->post('/admin/r/tunaazul/tarjetas/H4N7PQ/estado', ['action' => 'desactivar'])->assertNotFound();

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

    public function test_invitation_link_sets_the_password_once(): void
    {
        $owner = $this->user('owner');
        $path = parse_url($owner->issueLoginLink(), PHP_URL_PATH);
        $this->assertNotSame(substr($path, 8), $owner->refresh()->login_token_hash);   // only the hash is stored

        // Opening it (or a mail scanner opening it) signs nobody in and uses nothing up.
        $this->get($path)->assertOk()->assertSee('Elija la contraseña')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->get($path)->assertOk();
        $this->assertGuest();

        $this->post($path, ['password' => 'corta1', 'password_confirmation' => 'corta1'])->assertSessionHasErrors('password');
        $this->post($path, ['password' => 'soloLetrasLargas', 'password_confirmation' => 'soloLetrasLargas'])->assertSessionHasErrors('password');
        $this->post($path, ['password' => 'persona12345', 'password_confirmation' => 'persona12345'])->assertSessionHasErrors('password');   // contains the email
        $this->post($path, ['password' => 'Girasol en 2027', 'password_confirmation' => 'otra cosa 2027'])->assertSessionHasErrors('password');
        $this->assertGuest();

        $this->post($path, ['password' => 'Girasol en 2027', 'password_confirmation' => 'Girasol en 2027'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($owner);
        $owner->refresh();
        $this->assertTrue(Hash::check('Girasol en 2027', $owner->password));
        $this->assertNull($owner->login_token_hash);
        $this->assertNotNull($owner->password_set_at);
        $this->get('/admin/r/tunaazul/equipo')->assertOk();

        $this->post('/admin/salir')->assertRedirect('/entrar?r=tunaazul');
        $this->assertGuest();
        $this->get($path)->assertStatus(410);   // used
        $this->get('/entrar/'.str_repeat('a', 48))->assertStatus(410);
    }

    public function test_password_then_code_then_trusted_device(): void
    {
        Mail::fake();
        $owner = $this->user('owner');
        $owner->forceFill(['password' => 'Girasol en 2027'])->save();

        $this->post('/entrar', ['email' => 'persona@example.test', 'password' => 'mala-clave-123'])->assertSessionHasErrors(['email' => 'Correo o contraseña incorrectos.']);
        $this->post('/entrar', ['email' => 'nadie@example.test', 'password' => 'Girasol en 2027'])->assertSessionHasErrors(['email' => 'Correo o contraseña incorrectos.']);
        Mail::assertNothingSent();

        $this->post('/entrar', ['email' => ' Persona@Example.test ', 'password' => 'Girasol en 2027'])->assertRedirect('/entrar/codigo');
        $this->assertGuest();
        $codes = [];
        Mail::assertSent(LoginCodeMail::class, function ($m) use (&$codes) { $codes[] = $m->code; return true; });
        $this->assertMatchesRegularExpression('/^\d{6}$/', $codes[0]);

        $wrong = $codes[0] === '000000' ? '111111' : '000000';
        $this->post('/entrar/codigo', ['code' => $wrong])->assertSessionHasErrors('code');
        $this->assertGuest();
        $res = $this->post('/entrar/codigo', ['code' => substr($codes[0], 0, 3).' '.substr($codes[0], 3), 'trust' => '1']);
        $res->assertRedirect('/admin')->assertCookie(SignIn::DEVICE_COOKIE);
        $this->assertAuthenticatedAs($owner);
        $cookie = $res->getCookie(SignIn::DEVICE_COOKIE)->getValue();
        $this->post('/entrar/codigo', ['code' => $codes[0]])->assertRedirect('/entrar');   // used once

        // Trusted device: the next sign-in on it skips the code.
        $this->post('/admin/salir');
        $this->withCookie(SignIn::DEVICE_COOKIE, $cookie);
        $this->post('/entrar', ['email' => 'persona@example.test', 'password' => 'Girasol en 2027'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($owner);
        Mail::assertSentCount(1);

        // "Cerrar sesiones" elsewhere: this session and that trusted device both end.
        $owner->refresh()->revokeSessions();
        $this->get('/admin/r/tunaazul/equipo')->assertRedirect('/entrar');
        $this->assertGuest();
        $this->post('/entrar', ['email' => 'persona@example.test', 'password' => 'Girasol en 2027'])->assertRedirect('/entrar/codigo');
    }

    public function test_code_allows_few_attempts_and_expires(): void
    {
        Mail::fake();
        $owner = $this->user('owner');
        $owner->forceFill(['password' => 'Girasol en 2027'])->save();

        $this->post('/entrar', ['email' => 'persona@example.test', 'password' => 'Girasol en 2027']);
        $code = null;
        Mail::assertSent(LoginCodeMail::class, function ($m) use (&$code) { $code = $m->code; return true; });
        $wrong = $code === '000000' ? '111111' : '000000';
        for ($i = 1; $i < SignIn::CODE_ATTEMPTS; $i++) {
            $this->post('/entrar/codigo', ['code' => $wrong])->assertSessionHasErrors('code');
        }
        $this->post('/entrar/codigo', ['code' => $wrong])->assertRedirect('/entrar');
        $this->post('/entrar/codigo', ['code' => $code])->assertRedirect('/entrar');   // too late, even the right one
        $this->assertGuest();

        $this->post('/entrar', ['email' => 'persona@example.test', 'password' => 'Girasol en 2027']);
        Mail::assertSent(LoginCodeMail::class, function ($m) use (&$code) { $code = $m->code; return true; });
        $this->travel(SignIn::CODE_MINUTES + 1)->minutes();
        $this->post('/entrar/codigo', ['code' => $code])->assertRedirect('/entrar');
        $this->assertGuest();
    }

    public function test_password_attempts_are_limited(): void
    {
        $owner = $this->user('owner');
        $owner->forceFill(['password' => 'Girasol en 2027'])->save();
        for ($i = 0; $i < LoginController::EMAIL_ATTEMPTS; $i++) {
            $this->post('/entrar', ['email' => 'persona@example.test', 'password' => 'intento-'.$i.'-malo']);
        }
        // Locked: even the right password is refused for now.
        $this->post('/entrar', ['email' => 'persona@example.test', 'password' => 'Girasol en 2027'])->assertSessionHasErrors('email');
        $this->assertStringContainsString('Demasiados intentos', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_forgot_password_answers_the_same_and_sends_a_short_link(): void
    {
        Mail::fake();
        $owner = $this->user('owner');
        $a = $this->post('/entrar/olvide', ['email' => 'persona@example.test']);
        $b = $this->post('/entrar/olvide', ['email' => 'nadie@example.test']);
        $a->assertRedirect('/entrar');
        $b->assertRedirect('/entrar')->assertSessionHas('status', fn ($m) => str_starts_with($m, 'Si ese correo tiene una cuenta'));
        Mail::assertSent(LoginLinkMail::class, 1);
        Mail::assertSent(LoginLinkMail::class, fn ($m) => $m->reset && $m->hasTo('persona@example.test'));
        $this->assertTrue($owner->refresh()->login_token_expires_at->lte(now()->addMinutes(User::RESET_MINUTES)));
    }

    public function test_reset_link_uses_app_url_not_the_request_host(): void
    {
        Mail::fake();
        config(['app.url' => 'https://tap.example.test']);
        $this->user('owner');
        $this->post('http://evil.test/entrar/olvide', ['email' => 'persona@example.test']);

        Mail::assertSent(LoginLinkMail::class, function (LoginLinkMail $m) {
            $body = $m->render();

            return str_starts_with($m->link, 'https://tap.example.test/entrar/')
                && ! str_contains($body, 'evil.test') && str_contains($body, 'https://tap.example.test/entrar');
        });
    }

    public function test_weekly_report_button_only_with_the_reports_module(): void
    {
        $owner = $this->user('owner');
        $this->actingAs($owner)->get('/admin/r/tunaazul')->assertOk()->assertSee('Reporte de la semana');

        $this->tuna->update(['modules' => array_values(array_diff($this->tuna->modules, ['reports']))]);
        $this->actingAs($owner)->get('/admin/r/tunaazul')->assertOk()
            ->assertDontSee('Reporte de la semana')->assertDontSee('/admin/reportes/tunaazul/', false);
    }

    public function test_new_link_ends_open_sessions_and_links_expire(): void
    {
        $owner = $this->user('owner');
        $this->actingAs($owner)->get('/admin/r/tunaazul/equipo')->assertOk();

        // "Nuevo enlace" from Usuarios (e.g. a phone was lost): their open sessions end.
        $this->withSession([AdminKey::SESSION => hash('sha256', self::KEY)])->post("/admin/usuarios/{$owner->id}/enlace");
        $this->assertNotSame(0, $owner->refresh()->auth_epoch);
        $this->post('/admin/salir');
        $this->actingAs($owner)->withSession([SignIn::EPOCH => 0])->get('/admin/r/tunaazul/equipo')->assertRedirect('/entrar');
        $this->assertGuest();

        // Invitations stop working after INVITE_HOURS.
        $path = parse_url($owner->issueLoginLink(), PHP_URL_PATH);
        $this->get($path)->assertOk();
        $this->travel(User::INVITE_HOURS + 1)->hours();
        $this->get($path)->assertStatus(410);
    }

    public function test_sessions_end_after_max_hours(): void
    {
        $owner = $this->user('owner');
        $this->actingAs($owner)->get('/admin/r/tunaazul/equipo')->assertOk();
        $this->travel(SignIn::MAX_HOURS + 1)->hours();
        $this->get('/admin/r/tunaazul/equipo')->assertRedirect('/entrar');
        $this->assertGuest();
    }

    public function test_old_link_sessions_are_signed_out(): void
    {
        // A session from the previous personal-link sign-in (no epoch): out, to sign in again.
        $owner = $this->user('owner');
        $this->be($owner);
        $this->withSession(['tapflower_link' => 'x'])->get('/admin/r/tunaazul/equipo')->assertRedirect('/entrar');
        $this->assertGuest();
    }

    public function test_deactivated_user_is_signed_out(): void
    {
        $owner = $this->user('owner');
        $owner->forceFill(['password' => 'Girasol en 2027'])->save();
        $this->actingAs($owner)->get('/admin/r/tunaazul/equipo')->assertOk();

        $owner->update(['active' => false]);
        $this->get('/admin/r/tunaazul/equipo')->assertRedirect('/entrar');
        $this->assertGuest();
        $this->post('/entrar', ['email' => 'persona@example.test', 'password' => 'Girasol en 2027'])->assertSessionHasErrors('email');
    }

    public function test_account_page_changes_password_and_keeps_this_session(): void
    {
        $owner = $this->user('owner');
        $owner->forceFill(['password' => 'Girasol en 2027'])->save();
        $this->actingAs($owner)->get('/admin/cuenta')->assertOk()->assertSee('Cambiar contraseña');

        $this->post('/admin/cuenta/contrasena', ['current_password' => 'mal', 'password' => 'Nueva clave 2028', 'password_confirmation' => 'Nueva clave 2028'])->assertSessionHasErrors('current_password');
        $this->post('/admin/cuenta/contrasena', ['current_password' => 'Girasol en 2027', 'password' => 'Nueva clave 2028', 'password_confirmation' => 'Nueva clave 2028'])->assertSessionHas('status');
        $this->assertTrue(Hash::check('Nueva clave 2028', $owner->refresh()->password));
        $this->assertSame(1, $owner->auth_epoch);
        $this->get('/admin/r/tunaazul/equipo')->assertOk();   // this session carries on

        $this->post('/admin/cuenta/sesiones')->assertSessionHas('status');
        $this->assertSame(2, $owner->refresh()->auth_epoch);
        $this->get('/admin/r/tunaazul/equipo')->assertOk();
    }

    public function test_admin_takes_the_restaurant_theme(): void
    {
        $this->get('/entrar?r=tunaazul')->assertOk()->assertSee('/brand/tunaazul/logo-color.png', false);
        $this->get('/entrar?r=<script>')->assertOk()->assertDontSee('<script>alert', false);
        $owner = $this->user('owner');
        $this->actingAs($owner)->get('/admin/r/tunaazul/equipo')->assertOk()
            ->assertSee('/brand/tunaazul/logo-color.png', false)->assertSee('--seed:#163a63', false)
            // The page and cards are calmed to near-neutral; the brand colour stays in the band.
            ->assertSee('--cream:#f3f5f6;', false)->assertSee('--link:#163a63;', false);

        // Marketing Sunflower's own pages keep the sunflower (no falling petals any more).
        $this->withSession([AdminKey::SESSION => hash('sha256', self::KEY)])->get('/admin/usuarios')->assertOk()
            ->assertSee('--seed:#3a2716;', false)->assertDontSee('id="petals"', false);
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
        foreach (['review:google', 'review:tripadvisor', 'review:google'] as $target) {
            Event::create(['type' => 'click', 'target' => $target, 'restaurant_id' => $this->tuna->id, 'waiter_id' => $ana->id,
                'branch_id' => $ana->branch_id, 'occurred_at' => now()]);
        }

        $this->actingAs($owner)->get('/admin')->assertRedirect('/admin/r/tunaazul');
        $this->actingAs($owner)->get('/admin/r/tunaazul')->assertOk()
            ->assertSee('Mensajes pendientes')->assertSee('Mensaje pendiente de prueba')
            ->assertSee('Ana Dashboard')->assertSee('Visitas por semana')
            ->assertSee('2 Google · 1 TripAdvisor');   // review clicks split by site (tile and waiter row)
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
