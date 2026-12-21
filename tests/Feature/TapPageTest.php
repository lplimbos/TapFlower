<?php

namespace Tests\Feature;

use App\Support\BrandAsset;
use App\Models\Branch;
use App\Models\Card;
use App\Models\Restaurant;
use App\Support\CardCode;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TapPageTest extends TestCase
{
    use RefreshDatabase;

    private const GOOGLE_VERSALLES = 'https://g.page/r/Ceb9uR15XGUEEAE/review';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function restaurant(): Restaurant
    {
        return Restaurant::where('slug', 'tunaazul')->firstOrFail();
    }

    private function branch(string $slug): Branch
    {
        return $this->restaurant()->branches()->where('slug', $slug)->firstOrFail();
    }

    private function cardAt(?Branch $branch): Card
    {
        $card = Card::create(['code' => CardCode::generate()]);
        $card->assignTo($this->restaurant(), null, null, $branch);

        return $card;
    }

    public function test_slug_page_shows_tuna_azul_with_the_default_branch(): void
    {
        $this->get('/tunaazul', ['Accept-Language' => 'es-MX,es;q=0.9'])
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<html lang="es"', false)
            ->assertSee('Ver menú')
            ->assertSee('https://menu.tunaazul.mx/', false)
            ->assertSee(self::GOOGLE_VERSALLES, false)
            ->assertSee('UserReviewEdit-g150793-d26724927', false)
            ->assertSee('Sucursal Versalles')
            ->assertSee('Olas Altas')
            ->assertSee('tel:+523221780657', false)
            ->assertSee(BrandAsset::url('/brand/tunaazul/mural.jpg'), false)
            ->assertSee('/privacidad?lang=es', false)
            ->assertSee('Aviso de privacidad')
            ->assertDontSee('Wi-Fi');  // disabled for Tuna Azul
    }

    public function test_language_comes_from_query_cookie_then_phone(): void
    {
        $this->get('/tunaazul', ['Accept-Language' => 'en-US,en;q=0.9'])->assertSee('<html lang="en"', false)->assertSee('See the menu');
        $this->get('/tunaazul', ['Accept-Language' => 'fr-FR'])->assertSee('<html lang="es"', false);
        // (Laravel test requests send "Accept-Language: en-us" unless told otherwise.)
        $this->get('/tunaazul', ['Accept-Language' => ''])->assertSee('<html lang="es"', false); // no header: restaurant default
        $this->get('/tunaazul?lang=en', ['Accept-Language' => 'es-MX'])->assertSee('See the menu');
        $this->get('/tunaazul?lang=de', ['Accept-Language' => 'es-MX'])->assertSee('<html lang="es"', false); // unsupported ?lang ignored

        // Both languages are in the page for the toggle.
        $this->get('/tunaazul')->assertSee('data-es="Ver menú" data-en="See the menu"', false);

        // Last: the cookie sticks to every later request in this test.
        $this->withUnencryptedCookie('tf_lang', 'en')->get('/tunaazul', ['Accept-Language' => 'es-MX'])->assertSee('See the menu');
    }

    public function test_card_opens_its_branch_and_falls_back_to_default_review_links(): void
    {
        $olas = $this->branch('olas-altas');
        $card = $this->cardAt($olas);
        $olas->update(['links' => ['directions' => $olas->directionsUrl()]]);   // a branch without its own review links

        $this->get("/c/{$card->code}?n")
            ->assertOk()
            ->assertSee('Sucursal Olas Altas')
            ->assertSee(self::GOOGLE_VERSALLES, false);  // falls back to the main branch's

        // Adding the branch's own links is a data change only.
        $olas->update(['links' => ['reviews' => ['google' => 'https://g.page/r/OLAS/review'], 'directions' => $olas->directionsUrl()]]);
        $this->get("/c/{$card->code}?q")
            ->assertSee('https://g.page/r/OLAS/review', false)
            ->assertDontSee(self::GOOGLE_VERSALLES, false);

        // Card without a branch opens the default branch.
        $this->get('/c/'.$this->cardAt(null)->code.'?n')->assertSee('Sucursal Versalles');

        // Inactive branch: fall back to the default.
        $olas->update(['active' => false]);
        $this->get("/c/{$card->code}?n")->assertOk()->assertDontSee('Sucursal Olas Altas');
    }

    public function test_review_links_are_always_rendered(): void
    {
        // No review gating: the review block doesn't depend on any survey answer or setting
        // other than the restaurant listing the block. (WP4 adds the survey-specific test.)
        $this->get('/tunaazul')->assertSee('data-review="google"', false)->assertSee('data-review="tripadvisor"', false);
    }

    public function test_wifi_block_only_when_enabled(): void
    {
        $r = $this->restaurant();
        $links = $r->links;
        $links['wifi'] = ['enabled' => true, 'ssid' => 'TunaAzul-Clientes', 'password' => 'atun2026'];
        $r->update(['links' => $links]);

        $this->get('/tunaazul')->assertSee('TunaAzul-Clientes')->assertSee('atun2026');
    }

    public function test_branding_values_cannot_inject_css_or_html(): void
    {
        $r = $this->restaurant();
        $branding = $r->branding;
        $branding['colors']['bg'] = 'red;}</style><script>alert(1)</script>';
        $branding['fonts']['display'] = 'x;}</style><script>alert(2)</script>';
        $r->update(['branding' => $branding]);

        $this->get('/tunaazul')->assertOk()->assertDontSee('alert(1)', false)->assertDontSee('alert(2)', false);
    }

    public function test_unknown_or_inactive_restaurant_is_404(): void
    {
        $this->get('/nope')->assertNotFound();
        $this->restaurant()->update(['active' => false]);
        $this->get('/tunaazul')->assertNotFound();
    }

    public function test_privacy_notice_in_both_languages(): void
    {
        $this->get('/privacidad')->assertOk()->assertSee('Aviso de privacidad integral')
            ->assertSee('Valle Del Nispero 265')->assertSee('lplimbos@gmail.com')->assertSee('No guardamos su dirección IP')
            ->assertSee('Un número al azar guardado en su navegador')->assertSee('Detectar clics repetidos');
        $this->get('/privacidad?lang=en')->assertOk()->assertSee('Privacy notice')->assertSee('We do not store your IP address')
            ->assertSee('A random number stored in your browser');
    }

    public function test_hero_layout_background_puts_the_photo_behind_the_page(): void
    {
        // Tuna Azul (seed): mural behind the whole page, compact header, no banner image.
        $this->get('/tunaazul')->assertOk()
            ->assertSee('class="edge-wave hero-bg"', false)
            ->assertSee('<div class="page-art" aria-hidden="true"><img src="'.BrandAsset::url('/brand/tunaazul/mural.jpg').'"', false)
            ->assertDontSee('<div class="hero-art"', false);

        // Default layout: the photo stays a banner at the top of the header.
        $r = $this->restaurant();
        $r->update(['branding' => array_diff_key($r->branding, ['hero_layout' => 1])]);
        $this->get('/tunaazul')->assertOk()
            ->assertSee('class="edge-wave"', false)
            ->assertSee('<div class="hero-art"', false)
            ->assertDontSee('<div class="page-art"', false);
    }
}
