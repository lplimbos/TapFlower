<?php

namespace Tests\Feature;

use App\Support\BrandAsset;
use App\Models\Restaurant;
use App\Services\Reports\ReportLabels;
use App\Support\RestaurantContent;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SantaHamburguesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Menu on the tap page and event series (restaurants.content), with the Santa Hamburguesa sample. */
class RestaurantContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_santahamburguesa_sample_shows_menu_and_palomazo(): void
    {
        $this->assertFalse(Restaurant::where('slug', 'santahamburguesa')->exists());   // staging sample: not in DatabaseSeeder
        $this->seed(SantaHamburguesaSeeder::class);
        $this->travelTo(new \DateTimeImmutable('2026-12-10 12:00', new \DateTimeZone('America/Mexico_City')));

        $this->get('/santahamburguesa')->assertOk()
            ->assertSee(BrandAsset::url('/brand/santahamburguesa/logo.webp'), false)->assertSee('class="logo-wide"', false)
            // menu on the page: tabs + items, no "see the menu" button
            ->assertSee('data-track="menu_section:hamburguesas"', false)->assertSee('data-track="menu_section:bebidas"', false)
            ->assertSee('San Pancho')->assertSee('$165')->assertSee(BrandAsset::url('/brand/santahamburguesa/menu/san-pancho.webp'), false)
            ->assertDontSee('class="menu-cta"', false)
            // Santo Palomazo: next edition (13, Sunday 13 Dec), 12 past editions newest first, sample note
            ->assertSee('Santo Palomazo')->assertSee('Próximo palomazo')->assertSee('La Chilanga')->assertSee('Domingo 13 de diciembre')
            ->assertSee('12 ediciones')->assertSee('Vista de ejemplo', false)
            ->assertSeeInOrder(['La Navideña', 'Tlayuda Burger', 'La Bendita Birria'])
            ->assertSee('data-track="event:no-12"', false)->assertDontSee('La Posada');   // only the next upcoming edition shows

        // After that Sunday the edition moves into the collection by itself.
        $this->travelTo(new \DateTimeImmutable('2026-12-14 09:00', new \DateTimeZone('America/Mexico_City')));
        $this->get('/santahamburguesa')->assertSee('La Posada')->assertSee('13 ediciones')->assertSee('Domingo 20 de diciembre');

        foreach (['logo.webp', 'icon.png', 'apple-icon.png'] as $file) {
            $this->assertFileExists(public_path("brand/santahamburguesa/{$file}"));
        }
        $r = Restaurant::where('slug', 'santahamburguesa')->firstOrFail();
        foreach (RestaurantContent::menu($r) as $sec) {
            foreach ($sec['items'] as $item) {
                if ($item['photo']) {
                    $this->assertFileExists(public_path(ltrim($item['photo'], '/')));   // every photo the menu names exists
                }
            }
        }
    }

    public function test_street_style_only_where_the_design_asks_for_it(): void
    {
        $this->seed(SantaHamburguesaSeeder::class);

        // Santa Hamburguesa (street redesign 2026-12-14): style class, its stylesheet, label font, stamp-card tones.
        $this->get('/santahamburguesa')->assertOk()
            ->assertSee('<body class="edge-check style-street">', false)
            ->assertSee('body.style-street', false)
            ->assertSee('--label: "Barlow Condensed"', false)
            ->assertSee('class="mn-sec mn-tone-0 on"', false)->assertSee('class="mn-sec mn-tone-1"', false)
            ->assertSee('Shrikhand', false)
            ->assertSee('href="'.url('/privacidad'), false);   // the privacy link stays

        // Everyone else keeps the classic look and doesn't download the street stylesheet.
        $this->get('/tunaazul')->assertOk()->assertDontSee('style-street', false)->assertDontSee('mn-tone', false);

        // An unknown style falls back to the classic look; the label font falls back to the body font.
        $r = Restaurant::where('slug', 'santahamburguesa')->firstOrFail();
        $branding = $r->branding;
        $branding['style'] = 'neon</style><script>';
        unset($branding['fonts']['label']);
        $r->update(['branding' => $branding]);
        $this->get('/santahamburguesa')->assertOk()
            ->assertSee('<body class="edge-check">', false)->assertDontSee('body.style-street', false)->assertDontSee('neon</style>', false)
            ->assertSee('--label: "Barlow", system-ui', false);
    }

    public function test_restaurants_without_content_keep_the_menu_button(): void
    {
        $r = Restaurant::where('slug', 'tunaazul')->firstOrFail();
        $this->assertSame([], RestaurantContent::menu($r));
        $this->assertNull(RestaurantContent::series($r));
        $this->get('/tunaazul')->assertOk()->assertSee('class="menu-cta"', false)->assertDontSee('class="ev-stage"', false)->assertDontSee('class="mn-item"', false);
    }

    public function test_content_is_cleaned(): void
    {
        $r = Restaurant::where('slug', 'tunaazul')->firstOrFail();
        $r->update(['content' => [
            'menu' => [
                ['id' => 'Bad Id!', 'title' => ['es' => 'Tacos'], 'items' => [
                    ['name' => 'Uno', 'price' => '85', 'photo' => 'javascript:alert(1)'],
                    ['name' => 'Dos', 'price' => 1250.5, 'photo' => '//evil.test/x.png'],
                    ['name' => '', 'price' => 10],
                    ['name' => ['en' => 'Three'], 'price' => 'Precio del día', 'photo' => '/brand/tunaazul/x.webp'],
                ]],
                ['title' => 'Empty', 'items' => []],
            ],
            'events' => ['title' => 'Noche', 'editions' => [
                ['no' => 1, 'date' => 'not-a-date', 'burger' => 'X'],
                ['no' => 2, 'date' => '2026-01-04', 'burger' => 'Y', 'chef_url' => 'http://insecure.test', 'color' => 'red;}', 'photo' => 'https://cdn.test/y.jpg'],
            ]],
        ]]);

        $menu = RestaurantContent::menu($r->fresh());
        $this->assertCount(1, $menu);
        $this->assertSame('sec-0', $menu[0]['id']);
        $this->assertSame(['$85', '$1,250.5', 'Precio del día'], array_column($menu[0]['items'], 'price'));
        $this->assertSame([null, null, '/brand/tunaazul/x.webp'], array_column($menu[0]['items'], 'photo'));
        $this->assertSame(['es' => 'Three', 'en' => 'Three'], $menu[0]['items'][2]['name']);

        $series = RestaurantContent::series($r->fresh(), new \Carbon\CarbonImmutable('2026-06-01'));
        $this->assertNull($series['next']);
        $this->assertCount(1, $series['past']);
        $this->assertNull($series['past'][0]['chef_url']);
        $this->assertNull($series['past'][0]['color']);
        $this->assertSame('https://cdn.test/y.jpg', $series['past'][0]['photo']);
    }

    public function test_new_click_targets_are_labelled(): void
    {
        $this->assertSame('Menú · Bebidas', ReportLabels::target('menu_section:bebidas'));
        $this->assertSame('Evento · no 7', ReportLabels::target('event:no-7'));
    }
}
