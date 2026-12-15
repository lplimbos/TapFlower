<?php

namespace Tests\Feature;

use App\Http\Middleware\AdminKey;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\RestaurantImporter;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Modules per restaurant (Agencia → Módulos), the Menú / Eventos / Wi-Fi screens and the editor role. */
class ModulesTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'test-admin-key-0123456789';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);   // Tuna Azul
        $importer = app(RestaurantImporter::class);
        foreach (['santahamburguesa', 'brasero', 'foodpark'] as $slug) {
            $importer->import($importer->load($slug));
        }
    }

    private function r(string $slug = 'santahamburguesa'): Restaurant
    {
        return Restaurant::where('slug', $slug)->firstOrFail();
    }

    private function admin(): static
    {
        config(['tapflower.admin_key' => self::KEY]);

        return $this->withSession([AdminKey::SESSION => hash('sha256', self::KEY)]);
    }

    private function user(string $role, string $slug = 'santahamburguesa'): User
    {
        $u = User::create(['name' => ucfirst($role), 'email' => $role.'.'.$slug.'@example.test', 'active' => true]);
        $u->restaurants()->attach($this->r($slug)->id, ['role' => $role]);

        return $u;
    }

    public function test_seeded_modules_match_what_each_page_shows_and_only_tuna_has_reports(): void
    {
        $this->assertSame(['menu', 'events', 'survey', 'reviews', 'branches'], $this->r()->modules);
        $this->assertContains('reports', $this->r('tunaazul')->modules);
        foreach (['brasero', 'foodpark', 'santahamburguesa'] as $slug) {
            $this->assertFalse($this->r($slug)->hasModule('reports'), $slug);
        }
    }

    public function test_only_the_agency_manages_modules(): void
    {
        $owner = $this->user('owner');
        $this->actingAs($owner)->get('/admin/modulos')->assertNotFound();
        $this->actingAs($owner)->post('/admin/modulos/santahamburguesa', ['modules' => ['reports']])->assertNotFound();
        $this->assertFalse($this->r()->hasModule('reports'));

        $this->admin()->get('/admin/modulos')->assertOk()->assertSee('Santa Hamburguesa')->assertSee('De pago');
    }

    public function test_granting_and_removing_modules_changes_page_and_admin(): void
    {
        $this->admin()->post('/admin/modulos/santahamburguesa', ['modules' => ['menu', 'survey', 'reviews', 'branches', 'wifi', 'reports']])->assertSessionHasNoErrors();
        $r = $this->r();
        $this->assertSame(['menu', 'survey', 'reviews', 'branches', 'wifi', 'reports'], $r->modules);
        $this->assertNotContains('events', $r->enabled_blocks);
        $this->assertSame('wifi', last($r->enabled_blocks));   // newly granted: at the end of the page

        $this->admin()->get('/admin/r/santahamburguesa/eventos')->assertNotFound();
        $this->admin()->get('/admin/r/santahamburguesa/wifi')->assertOk();
        $this->admin()->get('/admin/r/santahamburguesa/pagina')->assertOk()->assertSee('Wi-Fi')->assertDontSee('Eventos (p. ej. chef invitado)');
        $this->get('/santahamburguesa')->assertOk()->assertDontSee('aria-labelledby="h-ev"', false);

        $this->admin()->post('/admin/modulos/santahamburguesa', ['modules' => ['nope']])->assertSessionHasErrors('modules.0');
    }

    public function test_a_block_the_restaurant_lacks_is_not_shown_even_if_listed(): void
    {
        $r = $this->r();
        $this->get('/santahamburguesa')->assertSee('aria-labelledby="h-ev"', false);
        $r->update(['modules' => ['menu', 'survey', 'reviews', 'branches']]);   // events still in enabled_blocks
        $this->get('/santahamburguesa')->assertOk()->assertDontSee('aria-labelledby="h-ev"', false);
    }

    public function test_each_module_has_its_own_entry_in_the_admin_menu(): void
    {
        $owner = $this->user('owner');
        $this->actingAs($owner)->get('/admin/r/santahamburguesa/pagina')->assertOk()
            ->assertSee('/admin/r/santahamburguesa/menu')->assertSee('/admin/r/santahamburguesa/eventos')
            ->assertSee('/admin/r/santahamburguesa/encuesta')->assertDontSee('/admin/r/santahamburguesa/wifi');
        $this->actingAs($owner)->get('/admin/r/santahamburguesa/wifi')->assertNotFound();
    }

    public function test_menu_sections_and_dishes_can_be_edited(): void
    {
        $this->admin()->get('/admin/r/santahamburguesa/menu')->assertOk();
        $this->admin()->post('/admin/r/santahamburguesa/menu/secciones', ['title_es' => 'Postres', 'title_en' => 'Desserts'])->assertSessionHasNoErrors();
        $sec = collect($this->r()->content['menu'])->firstWhere('title.es', 'Postres');
        $this->assertNotNull($sec);

        $this->admin()->post("/admin/r/santahamburguesa/menu/secciones/{$sec['id']}/platillos", [
            'name_es' => 'Pay de queso', 'price' => '$95', 'desc_es' => 'Con frutos rojos', 'sold_out' => 1,
        ])->assertSessionHasNoErrors();
        $item = collect($this->r()->content['menu'])->firstWhere('id', $sec['id'])['items'][0];
        $this->assertSame('95', $item['price']);
        $this->assertNotNull($this->r()->content_edited_at);

        $this->get('/santahamburguesa')->assertSee('Pay de queso')->assertSee('Agotado');

        $this->admin()->post("/admin/r/santahamburguesa/menu/platillos/{$item['uid']}", ['name_es' => 'Pay de queso', 'price' => '99', 'hidden' => 1])->assertSessionHasNoErrors();
        $this->get('/santahamburguesa')->assertDontSee('Pay de queso');

        $this->admin()->post("/admin/r/santahamburguesa/menu/platillos/{$item['uid']}/borrar")->assertSessionHasNoErrors();
        $this->assertSame([], collect($this->r()->content['menu'])->firstWhere('id', $sec['id'])['items']);
        $this->admin()->post("/admin/r/santahamburguesa/menu/platillos/{$item['uid']}/borrar")->assertSessionHasErrors();
    }

    public function test_menu_can_be_an_external_link_instead(): void
    {
        $this->admin()->post('/admin/r/santahamburguesa/menu/modo', ['mode' => 'link'])->assertSessionHasErrors('menu');
        $this->admin()->post('/admin/r/santahamburguesa/menu/modo', ['mode' => 'link', 'menu' => 'https://example.test/menu.pdf'])->assertSessionHasNoErrors();
        $this->get('/santahamburguesa')->assertOk()->assertSee('class="menu-cta"', false)->assertDontSee('id="menu"', false);
        $this->admin()->post('/admin/r/santahamburguesa/menu/modo', ['mode' => 'page', 'menu' => ''])->assertSessionHasNoErrors();
        $this->get('/santahamburguesa')->assertSee('id="menu"', false);
    }

    public function test_events_can_be_added_edited_and_removed(): void
    {
        $this->admin()->get('/admin/r/santahamburguesa/eventos')->assertOk();
        $this->admin()->post('/admin/r/santahamburguesa/eventos/fechas', [
            'date' => '2027-01-20', 'title_es' => 'La Gringa Suprema', 'guest' => 'Chef Invitada', 'guest_url' => 'https://example.test/chef',
            'tags_es' => 'Picante, Nuevo', 'tags_en' => 'Spicy, New',
        ])->assertSessionHasNoErrors();
        $ed = collect($this->r()->content['events']['editions'])->firstWhere('date', '2027-01-20');
        $this->assertSame('La Gringa Suprema', $ed['burger']['es']);
        $this->assertSame([['es' => 'Picante', 'en' => 'Spicy'], ['es' => 'Nuevo', 'en' => 'New']], $ed['tags']);

        $this->admin()->post("/admin/r/santahamburguesa/eventos/fechas/{$ed['uid']}", ['date' => '2027-01-21', 'title_es' => 'La Gringa', 'guest_url' => 'javascript:x'])->assertSessionHasErrors('guest_url');
        $this->admin()->post("/admin/r/santahamburguesa/eventos/fechas/{$ed['uid']}", ['date' => '2027-01-21', 'title_es' => 'La Gringa'])->assertSessionHasNoErrors();
        $this->assertNotNull(collect($this->r()->content['events']['editions'])->firstWhere('date', '2027-01-21'));

        $this->admin()->post("/admin/r/santahamburguesa/eventos/fechas/{$ed['uid']}/borrar")->assertSessionHasNoErrors();
        $this->assertNull(collect($this->r()->content['events']['editions'])->firstWhere('uid', $ed['uid']));
    }

    public function test_editor_edits_only_menu_and_events(): void
    {
        $editor = $this->user('editor');
        $this->actingAs($editor)->get('/admin')->assertRedirect('/admin/r/santahamburguesa/menu');
        $this->actingAs($editor)->get('/admin/r/santahamburguesa/menu')->assertOk()->assertDontSee('/admin/r/santahamburguesa/pagina');
        $this->actingAs($editor)->get('/admin/r/santahamburguesa/eventos')->assertOk();
        foreach (['pagina', 'diseno', 'sucursales', 'encuesta', 'equipo', 'mensajes', ''] as $page) {
            $this->actingAs($editor)->get('/admin/r/santahamburguesa/'.$page)->assertNotFound();
        }
        $this->actingAs($editor)->get('/admin/reportes')->assertNotFound();
        // Another restaurant: nothing.
        $this->actingAs($editor)->get('/admin/r/tunaazul/menu')->assertNotFound();
    }

    public function test_reports_need_the_paid_module(): void
    {
        $owner = $this->user('owner');
        $this->actingAs($owner)->get('/admin/reportes/santahamburguesa/2026-11-16')->assertNotFound();
        $this->artisan('tapflower:weekly-report', ['slug' => 'santahamburguesa'])->assertFailed();

        $tuna = $this->user('owner', 'tunaazul');
        $tuna->restaurants()->attach($this->r()->id, ['role' => 'owner']);
        $this->actingAs($tuna)->get('/admin/reportes')->assertOk()->assertSee('/admin/reportes/tunaazul/')->assertDontSee('/admin/reportes/santahamburguesa/');
    }

    public function test_wifi_has_its_own_screen(): void
    {
        $this->admin()->post('/admin/r/tunaazul/wifi', ['wifi_enabled' => 1, 'wifi_ssid' => 'Red-Clientes', 'wifi_password' => 'atun'])->assertSessionHasNoErrors();
        $this->get('/tunaazul')->assertSee('Red-Clientes');
        $this->admin()->get('/admin/r/tunaazul/pagina')->assertDontSee('wifi_ssid', false);
    }

    public function test_import_update_keeps_menu_edited_in_the_admin(): void
    {
        $this->admin()->post('/admin/r/santahamburguesa/menu/secciones', ['title_es' => 'Postres'])->assertSessionHasNoErrors();
        $importer = app(RestaurantImporter::class);

        $changes = $importer->import($importer->load('santahamburguesa'), update: true);
        $this->assertNotNull(collect($this->r()->content['menu'])->firstWhere('title.es', 'Postres'));
        $this->assertStringContainsString('se conserva lo editado', implode("\n", $changes));

        $importer->import($importer->load('santahamburguesa'), update: true, overwriteContent: true);
        $this->assertNull(collect($this->r()->content['menu'])->firstWhere('title.es', 'Postres'));
        $this->assertNull($this->r()->content_edited_at);
    }
}
