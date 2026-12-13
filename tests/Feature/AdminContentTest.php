<?php

namespace Tests\Feature;

use App\Support\BrandAsset;
use App\Http\Middleware\AdminKey;
use App\Models\Branch;
use App\Models\Restaurant;
use App\Models\SurveyAnswer;
use App\Models\SurveyQuestion;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminContentTest extends TestCase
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

    /** The page form as the browser would send it, with overrides. */
    private function pageForm(array $over = []): array
    {
        return array_replace([
            'name' => 'Tuna Azul',
            'menu' => 'https://menu.tunaazul.mx/',
            'alert_email' => 'alertas@example.test',
            'blocks' => ['menu', 'survey', 'reviews', 'branches'],
            'order' => ['menu' => 1, 'survey' => 2, 'reviews' => 3, 'branches' => 4, 'wifi' => 5],
            'social' => ['instagram' => ['url' => 'https://www.instagram.com/tunaazulpv/', 'handle' => '@tunaazulpv']],
            'wifi_enabled' => 0,
            'texts' => [],
        ], $over);
    }

    private function branchForm(Branch $b, array $over = []): array
    {
        return array_replace([
            'name' => $b->name, 'address_es' => $b->address['es'] ?? '', 'address_en' => $b->address['en'] ?? '',
            'phone' => $b->phone, 'directions' => $b->links['directions'] ?? '', 'position' => $b->position,
            'is_default' => $b->is_default ? 1 : 0, 'active' => 1,
            'reviews' => $b->links['reviews'] ?? [],
        ], $over);
    }

    public function test_pages_need_the_key(): void
    {
        foreach (['pagina', 'sucursales', 'encuesta'] as $p) {
            $this->get("/admin/r/tunaazul/{$p}")->assertRedirect('/entrar');
        }
        $this->post('/admin/r/tunaazul/pagina', $this->pageForm(['name' => 'Hackeado']))->assertRedirect('/entrar');
        $this->assertSame('Tuna Azul', $this->restaurant()->name);
    }

    public function test_pages_render(): void
    {
        $this->admin()->get('/admin/r/tunaazul/pagina')->assertOk()->assertSee('menu.tunaazul.mx')->assertSee('Te esperamos en Puerto Vallarta');
        $this->admin()->get('/admin/r/tunaazul/sucursales')->assertOk()->assertSee('Olas Altas')->assertSee('g.page/r/', false);
        $this->admin()->get('/admin/r/tunaazul/encuesta')->assertOk()->assertSee('¿Cómo nos conoció?')->assertSee('Boca en boca');
        $this->admin()->get('/admin/encuesta')->assertRedirect('/admin/r/tunaazul/encuesta');
    }

    public function test_page_edit_changes_the_tap_page(): void
    {
        $this->admin()->post('/admin/r/tunaazul/pagina', $this->pageForm([
            'blocks' => ['reviews', 'menu'],
            'order' => ['reviews' => 1, 'menu' => 2],
            'social' => ['instagram' => ['url' => 'https://www.instagram.com/tunaazulpv/', 'handle' => '@tunaazulpv'], 'tiktok' => ['url' => 'https://www.tiktok.com/@x', 'handle' => '']],
            'texts' => ['reviews_title' => ['es' => '¡Cuéntale al mundo!', 'en' => '']],
        ]))->assertSessionHasNoErrors();

        $r = $this->restaurant();
        $this->assertSame(['reviews', 'menu'], $r->enabled_blocks);
        $this->assertSame(['instagram', 'tiktok'], array_column($r->links['social'], 'id'));
        $this->assertNull($r->links['social'][1]['handle']);
        $page = $this->get('/tunaazul?lang=es')->assertOk()->assertSee('¡Cuéntale al mundo!')->assertSee('tunaazulpv')->getContent();
        $this->assertLessThan(strpos($page, 'class="menu-cta"'), strpos($page, 'id="reviews"'));
        $this->assertStringNotContainsString('id="h-survey"', $page);
        // English falls back to the Spanish override.
        $this->get('/tunaazul?lang=en')->assertSee('¡Cuéntale al mundo!');
    }

    public function test_page_rejects_unsafe_links_and_bad_emails(): void
    {
        $this->admin()->post('/admin/r/tunaazul/pagina', $this->pageForm(['menu' => 'javascript:alert(1)']))->assertSessionHasErrors('menu');
        $this->admin()->post('/admin/r/tunaazul/pagina', $this->pageForm(['social' => ['instagram' => ['url' => 'javascript:alert(1)']]]))->assertSessionHasErrors('social.instagram.url');
        $this->admin()->post('/admin/r/tunaazul/pagina', $this->pageForm(['alert_email' => 'a@example.test, nope']))->assertSessionHasErrors('alert_email');
        $this->admin()->post('/admin/r/tunaazul/pagina', $this->pageForm(['blocks' => []]))->assertSessionHasErrors('blocks');
        $this->admin()->post('/admin/r/tunaazul/pagina', $this->pageForm(['wifi_enabled' => 1, 'wifi_ssid' => '']))->assertSessionHasErrors('wifi_ssid');
        $this->assertSame('https://menu.tunaazul.mx/', $this->restaurant()->links['menu']);

        // A menu file kept in the restaurant's own brand folder is allowed; other paths are not.
        foreach (['/brand/foodpark/menu.pdf', '/brand/tunaazul/../.env', '/brand/tunaazul/sub/menu.pdf', '/etc/passwd', 'ftp://example.test/menu.pdf', 'menu.pdf'] as $bad) {
            $this->admin()->post('/admin/r/tunaazul/pagina', $this->pageForm(['menu' => $bad]))->assertSessionHasErrors('menu');
        }
        $this->admin()->post('/admin/r/tunaazul/pagina', $this->pageForm(['menu' => '/brand/tunaazul/menu.pdf']))->assertSessionHasNoErrors();
        $this->assertSame('/brand/tunaazul/menu.pdf', $this->restaurant()->links['menu']);
        $this->get('/tunaazul')->assertSee('class="menu-cta" href="'.BrandAsset::url('/brand/tunaazul/menu.pdf').'"', false);
        $this->admin()->post('/admin/r/tunaazul/pagina', $this->pageForm(['menu' => 'https://menu.tunaazul.mx/']))->assertSessionHasNoErrors();

        $this->admin()->post('/admin/r/tunaazul/pagina', $this->pageForm(['alert_email' => 'a@example.test,b@example.test']))->assertSessionHasNoErrors();
        $this->assertSame('a@example.test, b@example.test', $this->restaurant()->alert_email);
    }

    public function test_wifi_shows_when_enabled(): void
    {
        $this->admin()->post('/admin/r/tunaazul/pagina', $this->pageForm(['wifi_enabled' => 1, 'wifi_ssid' => 'TunaAzul-Clientes', 'wifi_password' => 'tacos2026']))->assertSessionHasNoErrors();
        $this->assertContains('wifi', $this->restaurant()->enabled_blocks);
        $this->get('/tunaazul')->assertSee('TunaAzul-Clientes')->assertSee('tacos2026');
    }

    public function test_branch_review_links_and_default(): void
    {
        $r = $this->restaurant();
        $olas = $r->branches()->where('slug', 'olas-altas')->first();
        $versalles = $r->defaultBranch();

        $this->admin()->post("/admin/r/tunaazul/sucursales/{$olas->id}", $this->branchForm($olas, [
            'reviews' => ['google' => 'https://g.page/r/OLAS/review', 'tripadvisor' => ''],
            'phone' => '+52 (322) 178-0657',
        ]))->assertSessionHasNoErrors();
        $olas->refresh();
        $this->assertSame(['google' => 'https://g.page/r/OLAS/review'], $olas->ownReviewLinks());
        $this->assertSame('+523221780657', $olas->phone);
        $this->assertSame(['google' => 'https://g.page/r/OLAS/review'], $r->reviewLinksFor($olas));

        $this->admin()->post("/admin/r/tunaazul/sucursales/{$olas->id}", $this->branchForm($olas, ['reviews' => ['google' => 'javascript:x']]))->assertSessionHasErrors('reviews.google');

        // There is always exactly one default branch, and it can't be deactivated.
        $this->admin()->post("/admin/r/tunaazul/sucursales/{$versalles->id}", $this->branchForm($versalles, ['is_default' => 0]))->assertSessionHasErrors('is_default');
        $this->admin()->post("/admin/r/tunaazul/sucursales/{$versalles->id}", $this->branchForm($versalles, ['active' => 0]))->assertSessionHasErrors('active');
        $this->admin()->post("/admin/r/tunaazul/sucursales/{$olas->id}", $this->branchForm($olas, ['is_default' => 1]))->assertSessionHasNoErrors();
        $this->assertSame('olas-altas', $r->defaultBranch()->slug);
        $this->assertSame(1, Branch::where('restaurant_id', $r->id)->where('is_default', true)->count());
    }

    public function test_add_branch(): void
    {
        $this->admin()->post('/admin/r/tunaazul/sucursales', ['name' => 'Marina Vallarta'])->assertSessionHasNoErrors();
        $b = Branch::where('slug', 'marina-vallarta')->firstOrFail();
        $this->assertFalse($b->is_default);
        $this->assertTrue($b->active);
        $this->admin()->post('/admin/r/tunaazul/sucursales', ['name' => 'Marina Vallarta']);
        $this->assertTrue(Branch::where('slug', 'marina-vallarta-2')->exists());
        $this->get('/tunaazul')->assertSee('Marina Vallarta');
    }

    public function test_survey_settings(): void
    {
        $this->admin()->post('/admin/r/tunaazul/encuesta/ajustes', ['mode' => 'percent', 'percent' => 30, 'comment' => 0])->assertSessionHasNoErrors();
        $this->assertSame(['mode' => 'percent', 'percent' => 30, 'comment' => false], $this->restaurant()->survey_settings);
        $this->admin()->post('/admin/r/tunaazul/encuesta/ajustes', ['mode' => 'loud'])->assertSessionHasErrors('mode');

        $this->admin()->post('/admin/r/tunaazul/encuesta/ajustes', ['mode' => 'off', 'percent' => 100]);
        $this->get('/tunaazul')->assertDontSee('id="h-survey"', false);
    }

    public function test_add_and_edit_questions(): void
    {
        $r = $this->restaurant();
        $this->admin()->post('/admin/r/tunaazul/encuesta/preguntas', [
            'type' => 'rating', 'group' => 'main', 'prompt_es' => '¿Qué tal la música?', 'prompt_en' => 'How was the music?',
        ])->assertSessionHasNoErrors();
        $music = $r->questions()->where('key', 'que_tal_la_musica')->firstOrFail();
        $this->assertSame('main', $music->group);

        $this->admin()->post('/admin/r/tunaazul/encuesta/preguntas', [
            'type' => 'choice', 'group' => 'followup', 'prompt_es' => '¿Con quién vino?', 'options' => "Familia | Family\nAmigos | Friends\n\nPareja", 'other' => 1,
        ])->assertSessionHasNoErrors();
        $who = $r->questions()->where('key', 'con_quien_vino')->firstOrFail();
        $this->assertSame(['familia', 'amigos', 'pareja', 'other'], array_keys($who->choices()));
        $this->assertSame('Pareja', $who->choices()['pareja']['en']);   // English falls back to Spanish
        $this->assertTrue($who->choices()['other']['other']);

        $this->admin()->post('/admin/r/tunaazul/encuesta/preguntas', ['type' => 'choice', 'group' => 'main', 'prompt_es' => 'Una', 'options' => 'Sola'])->assertSessionHasErrors('options');
        $this->admin()->post('/admin/r/tunaazul/encuesta/preguntas', ['type' => 'text', 'group' => 'main', 'prompt_es' => '¿Algo más?'])->assertSessionHasNoErrors();
        $this->assertSame('comment', $r->questions()->where('key', 'algo_mas')->value('group'));

        // Deactivate: no longer offered, still stored.
        $this->admin()->post("/admin/r/tunaazul/encuesta/preguntas/{$music->id}", ['group' => 'main', 'prompt_es' => '¿Qué tal la música?', 'active' => 0])->assertSessionHasNoErrors();
        $this->assertFalse($music->refresh()->active);
    }

    public function test_removed_option_is_hidden_but_keeps_past_answers_labeled(): void
    {
        $r = $this->restaurant();
        $q = $r->questions()->where('key', 'how_found')->firstOrFail();
        SurveyAnswer::create(['restaurant_id' => $r->id, 'question_id' => $q->id, 'value_text' => 'radio', 'session_token' => 's1']);

        $opt = [];
        foreach ($q->options as $i => $o) {
            $opt[$i] = ['key' => $o['key'], 'es' => $o['key'] === 'radio' ? '' : $o['es'], 'en' => $o['en'], 'other' => ! empty($o['other']) ? 1 : null];
        }
        $opt[] = ['es' => 'Hotel', 'en' => 'Hotel'];
        $opt[] = ['es' => '', 'en' => ''];

        $this->admin()->post("/admin/r/tunaazul/encuesta/preguntas/{$q->id}", [
            'group' => 'followup', 'prompt_es' => '¿Cómo nos conoció?', 'prompt_en' => 'How did you hear about us?', 'active' => 1, 'opt' => $opt,
        ])->assertSessionHasNoErrors();

        $q->refresh();
        $this->assertArrayNotHasKey('radio', $q->choices());
        $this->assertArrayHasKey('hotel', $q->choices());
        $this->assertSame('Radio', $q->choices(withHidden: true)['radio']['es']);
        $this->assertTrue($q->choices()['other']['other']);

        // Diners can't pick the hidden option anymore; the editor doesn't list it.
        $this->admin()->get('/admin/r/tunaazul/encuesta')->assertOk()->assertSee('Hotel');
    }

    public function test_question_of_another_restaurant_is_not_editable(): void
    {
        $other = Restaurant::create(['slug' => 'otro', 'name' => 'Otro']);
        $q = SurveyQuestion::create(['restaurant_id' => $other->id, 'key' => 'x', 'type' => 'rating', 'prompt' => ['es' => 'X']]);
        $this->admin()->post("/admin/r/tunaazul/encuesta/preguntas/{$q->id}", ['group' => 'main', 'prompt_es' => 'Hack', 'active' => 1])->assertNotFound();
        $this->assertSame('X', $q->refresh()->prompt['es']);
    }
}
