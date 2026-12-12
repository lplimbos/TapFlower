<?php

namespace Tests\Feature;

use App\Support\BrandAsset;
use App\Http\Middleware\AdminKey;
use App\Models\Event;
use App\Models\Restaurant;
use App\Models\SurveyQuestion;
use App\Models\User;
use Database\Seeders\BraseroSeeder;
use Database\Seeders\CafeTopSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FoodParkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminDesignTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'test-admin-key-0123456789';

    private Restaurant $tuna;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['tapflower.admin_key' => self::KEY, 'tapflower.admin_email' => 'admin@example.test']);
        $this->tuna = Restaurant::where('slug', 'tunaazul')->firstOrFail();
    }

    private function owner(string $role = 'owner'): User
    {
        $u = User::create(['name' => 'Dueña', 'email' => "{$role}@example.test", 'active' => true]);
        $u->restaurants()->attach($this->tuna->id, ['role' => $role]);

        return $u;
    }

    private function admin(): static
    {
        return $this->withSession([AdminKey::SESSION => hash('sha256', self::KEY)]);
    }

    private function designForm(array $over = []): array
    {
        return array_replace(['color' => '#f6b33c', 'mode' => 'auto', 'edge' => 'wave', 'tagline' => 'TACOS | MARISQUERÍA | BAR'], $over);
    }

    public function test_seeded_restaurant_keeps_its_original_design(): void
    {
        // The seed file's designer version (branding_original when exported after admin edits).
        $cfg = require database_path('seed-data/tunaazul.php');
        $this->assertNotNull($this->tuna->branding_original);
        $this->assertEquals($cfg['branding_original'] ?? $cfg['branding'], $this->tuna->branding_original);
        $this->assertEquals($cfg['branding'], $this->tuna->branding);
    }

    public function test_design_page_and_preview_record_nothing(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner)->get('/admin/r/tunaazul/diseno')->assertOk()
            ->assertSee('Color principal')->assertSee('#ff8a5c')->assertSee('diseno/vista', false);

        $events = Event::count();
        $rotation = $this->tuna->fresh()->survey_rotation;
        $this->actingAs($owner)->get('/admin/r/tunaazul/diseno/vista')->assertOk()
            ->assertSee('var PREVIEW = true', false)->assertSee('<base target="_blank">', false)->assertSee('Tuna Azul');
        $this->assertSame($events, Event::count());
        $this->assertEquals($rotation, $this->tuna->fresh()->survey_rotation);

        // The diner page itself is unchanged: no preview flag, visit recorded.
        $this->get('/tunaazul')->assertOk()->assertSee('var PREVIEW = false', false)->assertDontSee('<base target', false);
    }

    public function test_hero_upload_is_resized_to_webp_and_replaces_the_previous_upload(): void
    {
        Storage::fake('public');
        $owner = $this->owner();

        $this->actingAs($owner)->post('/admin/r/tunaazul/diseno/imagen/hero', ['image' => UploadedFile::fake()->image('foto.jpg', 2400, 1600)])
            ->assertRedirect()->assertSessionHasNoErrors();
        $first = $this->tuna->fresh()->branding['hero_image'];
        $this->assertStringStartsWith('/storage/brand/tunaazul/hero-', $first);
        $path = substr($first, strlen('/storage/'));
        Storage::disk('public')->assertExists($path);
        $info = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([1200, 800, 'image/webp'], [$info[0], $info[1], $info['mime']]);
        $this->assertSame([1200, 800], $this->tuna->fresh()->branding['hero_size']);
        $this->get('/tunaazul')->assertSee($first);

        $this->actingAs($owner)->post('/admin/r/tunaazul/diseno/imagen/hero', ['image' => UploadedFile::fake()->image('otra.png', 900, 900)])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($path);

        // Too small, or not an image.
        $this->actingAs($owner)->post('/admin/r/tunaazul/diseno/imagen/hero', ['image' => UploadedFile::fake()->image('mini.jpg', 300, 200)])->assertSessionHasErrors('image');
        $this->actingAs($owner)->post('/admin/r/tunaazul/diseno/imagen/logo', ['image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertSessionHasErrors('image');
        // A huge picture is refused from its header, before it's decoded (memory).
        $huge = UploadedFile::fake()->createWithContent('huge.png', $this->pngHeader(9000, 6000));
        $this->actingAs($owner)->post('/admin/r/tunaazul/diseno/imagen/logo', ['image' => $huge])->assertSessionHasErrors('image');
        $this->assertStringContainsString('demasiado grande', session('errors')->first('image'));

        // Removing the photo: header without art.
        $this->actingAs($owner)->post('/admin/r/tunaazul/diseno/imagen/hero/quitar')->assertRedirect();
        $this->assertArrayNotHasKey('hero_image', $this->tuna->fresh()->branding);
        $this->get('/tunaazul')->assertSee('hero no-art', false);
    }

    /** A PNG that declares a size in its header but carries a tiny (invalid) body. */
    private function pngHeader(int $w, int $h): string
    {
        $ihdr = pack('NNCCCCC', $w, $h, 8, 6, 0, 0, 0);
        $chunk = fn ($type, $data) => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return "\x89PNG\r\n\x1a\n".$chunk('IHDR', $ihdr).$chunk('IDAT', gzcompress('x')).$chunk('IEND', '');
    }

    public function test_main_colour_choices_and_contrast_guard(): void
    {
        $owner = $this->owner();

        // One of the designer's shades.
        $this->actingAs($owner)->post('/admin/r/tunaazul/diseno', $this->designForm(['color' => '#ff8a5c']))->assertSessionHasNoErrors();
        $b = $this->tuna->fresh()->branding;
        $this->assertSame('#ff8a5c', $b['colors']['sun']);
        $this->assertSame('#ff8a5c', $b['colors_dark']['sun']);
        $this->assertSame('#1a1206', $b['colors']['sun-ink']);

        // A custom colour that disappears into the navy header is refused.
        $this->actingAs($owner)->post('/admin/r/tunaazul/diseno', $this->designForm(['color' => 'custom', 'custom_color' => '#1b3f6a']))
            ->assertSessionHasErrors('color');
        $this->assertSame('#ff8a5c', $this->tuna->fresh()->branding['colors']['sun']);

        // The designer's red is too close to the navy header: not offered.
        $this->actingAs($owner)->get('/admin/r/tunaazul/diseno')->assertDontSee('value="#c43f22"', false);

        // A readable custom colour gets black or white text automatically.
        $this->actingAs($owner)->post('/admin/r/tunaazul/diseno', $this->designForm(['color' => 'custom', 'custom_color' => '#FF6FB5']))->assertSessionHasNoErrors();
        $b = $this->tuna->fresh()->branding;
        $this->assertSame('#ff6fb5', $b['colors']['sun']);
        $this->assertSame('#1a1206', $b['colors']['sun-ink']);
        $this->get('/tunaazul')->assertSee('--sun:#ff6fb5;', false);
        $this->assertSame('#ffffff', \App\Support\Theme::inkFor('#163a63'));
    }

    public function test_mode_edge_and_restore(): void
    {
        $owner = $this->owner();
        $this->get('/tunaazul')->assertSee('prefers-color-scheme: dark', false)->assertSee('edge-wave', false);

        $this->actingAs($owner)->post('/admin/r/tunaazul/diseno', $this->designForm(['mode' => 'dark', 'edge' => 'check', 'tagline' => 'MARISCOS']))->assertSessionHasNoErrors();
        $this->get('/tunaazul')->assertOk()
            ->assertDontSee('prefers-color-scheme: dark', false)
            ->assertSee('--bg:#0b1b2c;', false)->assertSee('color-scheme: dark', false)
            ->assertSee('class="edge-check hero-bg"', false)->assertSee('MARISCOS');

        $this->actingAs($owner)->post('/admin/r/tunaazul/diseno', $this->designForm(['mode' => 'light']))->assertSessionHasNoErrors();
        $this->get('/tunaazul')->assertDontSee('prefers-color-scheme: dark', false)->assertSee('--bg:#f1f5f8;', false);

        $this->actingAs($owner)->post('/admin/r/tunaazul/diseno/restaurar')->assertRedirect();
        $fresh = $this->tuna->fresh();
        $this->assertEquals($fresh->branding_original, $fresh->branding);
        $this->get('/tunaazul')->assertSee('prefers-color-scheme: dark', false)->assertSee('TACOS | MARISQUERÍA | BAR');
    }

    public function test_managers_cannot_change_the_design(): void
    {
        $manager = $this->owner('manager');
        $this->actingAs($manager)->get('/admin/r/tunaazul/diseno')->assertNotFound();
        $this->actingAs($manager)->get('/admin/r/tunaazul/diseno/vista')->assertNotFound();
        $this->actingAs($manager)->post('/admin/r/tunaazul/diseno', $this->designForm(['color' => '#ff8a5c']))->assertNotFound();
        $this->assertSame('#f6b33c', $this->tuna->fresh()->branding['colors']['sun']);
    }

    public function test_food_park_sample_uses_its_own_theme(): void
    {
        $this->seed(FoodParkSeeder::class);
        $fp = Restaurant::where('slug', 'foodpark')->firstOrFail();
        $this->assertTrue(SurveyQuestion::where('restaurant_id', $fp->id)->where('active', true)->exists());

        $this->get('/foodpark')->assertOk()
            ->assertSee('class="edge-check"', false)->assertSee('logo-badge', false)->assertSee('FOOD')
            ->assertSee('hero no-art', false)->assertSee('--bg:#0b0b0b;', false)->assertDontSee('prefers-color-scheme: dark', false)
            ->assertSee('ChIJ2dMMRr9FIYQRjrf9toUhJzg', false)            // Google review link (no gating: always shown)
            ->assertSee('Abierto todos los días');
        $this->get('/tunaazul')->assertSee('class="edge-wave hero-bg"', false);   // other tenants untouched
    }

    public function test_brasero_uses_its_own_theme(): void
    {
        $this->seed(BraseroSeeder::class);
        $br = Restaurant::where('slug', 'brasero')->firstOrFail();
        $this->assertTrue(SurveyQuestion::where('restaurant_id', $br->id)->where('active', true)->exists());
        $this->assertSame($br->branding, $br->branding_original);

        $this->get('/brasero')->assertOk()
            ->assertSee('class="edge-none"', false)->assertSee(BrandAsset::url('/brand/brasero/logo-white.svg'), false)->assertSee('class="logo-wide"', false)
            ->assertSee('rel="icon" href="'.BrandAsset::url('/brand/brasero/icon.svg').'"', false)->assertSee('rel="apple-touch-icon" href="'.BrandAsset::url('/brand/brasero/apple-icon.png').'"', false)
            ->assertDontSee('class="logo-name"', false)->assertDontSee('class="logo-badge"', false)
            ->assertSee(BrandAsset::url('/brand/brasero/hero.webp'), false)->assertSee('GRILL &amp; WINE', false)
            ->assertSee('--bg:#120d0a;', false)->assertSee('Cinzel', false)
            ->assertSee('class="menu-cta" href="'.BrandAsset::url('/brand/brasero/menu.html').'"', false)->assertSee('tel:+523221334818', false)
            ->assertSee('instagram.com/brasero.pv', false)->assertSee('facebook.com/brasero.pv', false)
            ->assertSee('Las Americas 277')->assertSee('data-track="review:google"', false)->assertSee('d34082302', false)
            ->assertSee('google.com/maps/search/?api=1&amp;query=Brasero', false);
        $this->assertFileExists(public_path('brand/brasero/icon.svg'));
        $this->assertFileExists(public_path('brand/brasero/apple-icon.png'));
        $this->assertFileExists(public_path('brand/brasero/hero.webp'));
        $this->assertFileExists(public_path('brand/brasero/menu.html'));
        $this->assertStringContainsString('src="fotos/comedor.webp"', file_get_contents(public_path('brand/brasero/menu.html')));
        $this->assertFileExists(public_path('brand/brasero/fotos/comedor.webp'));
        foreach (['pulpo', 'camarones', 'coctel', 'tacos'] as $photo) {
            $this->assertStringContainsString("\"{$photo}\"", file_get_contents(public_path('brand/brasero/menu.html'))); // named in the menu data
            $this->assertFileExists(public_path("brand/brasero/fotos/{$photo}.webp"));
        }
        $this->assertFileExists(public_path('brand/brasero/logo-white.svg'));
        $this->get('/tunaazul')->assertSee('class="edge-wave hero-bg"', false)    // other tenants untouched
            ->assertDontSee('class="logo-wide"', false);                    // 360x292 logo keeps the normal size
    }

    public function test_cafetop_sample_uses_its_own_theme(): void
    {
        $this->assertFalse(Restaurant::where('slug', 'cafetop')->exists());   // staging sample: not in DatabaseSeeder
        $this->seed(CafeTopSeeder::class);
        $ct = Restaurant::where('slug', 'cafetop')->firstOrFail();
        $this->assertSame($ct->branding, $ct->branding_original);
        $this->assertTrue(SurveyQuestion::where('restaurant_id', $ct->id)->where('active', true)->exists());

        $this->get('/cafetop')->assertOk()
            ->assertSee('<body class="edge-wave">', false)->assertDontSee('hero-bg"', false)->assertSee(BrandAsset::url('/brand/cafetop/logo-cream.svg'), false)->assertSee('class="logo-wide"', false)
            ->assertSee('rel="icon" href="'.BrandAsset::url('/brand/cafetop/icon.png').'"', false)->assertSee('rel="apple-touch-icon" href="'.BrandAsset::url('/brand/cafetop/apple-icon.png').'"', false)
            ->assertSee(BrandAsset::url('/brand/cafetop/header.webp'), false)->assertSee('LOCAL COFFEE · FRESH FOOD')
            ->assertSee('--bg:#f4ece1;', false)->assertSee('Fraunces', false)
            ->assertSee('class="menu-cta" href="'.BrandAsset::url('/brand/cafetop/menu.html').'"', false)->assertSee('tel:+523221179435', false)
            ->assertSee('instagram.com/cafetopvallarta', false)->assertSee('facebook.com/Cafetopvallart', false)->assertSee('wa.me/523221179435', false)
            ->assertSee('data-track="review:google"', false)->assertDontSee('data-track="review:tripadvisor"', false)
            ->assertSee('google.com/maps/search/?api=1&amp;query=CAFETOP', false);

        $menu = file_get_contents(public_path('brand/cafetop/menu.html'));
        foreach (['logo-cream.svg', 'icon.png', 'apple-icon.png', 'header.webp', 'fotos/terraza.webp'] as $file) {
            $this->assertFileExists(public_path("brand/cafetop/{$file}"));
        }
        preg_match_all('/(?:photo|banner): "([a-z-]+)"/', $menu, $m);
        $this->assertNotEmpty($m[1]);
        foreach ($m[1] as $photo) {
            $this->assertFileExists(public_path("brand/cafetop/fotos/{$photo}.webp"));   // every photo the menu names exists
        }
    }

    public function test_super_admin_lists_and_creates_restaurants(): void
    {
        $this->seed(FoodParkSeeder::class);
        $this->admin()->get('/admin/restaurantes')->assertOk()->assertSee('Tuna Azul')->assertSee('Food Park PV')->assertSee('Nuevo restaurante');
        $this->admin()->get('/admin/r/foodpark')->assertOk()->assertSee('Food Park PV');

        $this->admin()->post('/admin/restaurantes', ['name' => 'Casa Girasol', 'slug' => 'casagirasol', 'alert_email' => 'alertas@example.test'])
            ->assertRedirect('/admin/r/casagirasol/pagina');
        $new = Restaurant::where('slug', 'casagirasol')->firstOrFail();
        $this->assertEquals($new->branding, $new->branding_original);
        $this->assertSame(1, $new->branches()->count());
        $this->assertTrue(SurveyQuestion::where('restaurant_id', $new->id)->exists());
        $this->get('/casagirasol')->assertOk()->assertSee('logo-badge', false)->assertSee('Girasol');

        $this->admin()->post('/admin/restaurantes', ['name' => 'Otra', 'slug' => 'casagirasol'])->assertSessionHasErrors('slug');
        $this->admin()->post('/admin/restaurantes', ['name' => 'Otra', 'slug' => 'admin'])->assertSessionHasErrors('slug');
        // A static folder in public/ (e.g. an old venue page) would hide the restaurant's page.
        @mkdir(public_path('zz-estatico'));
        try {
            $this->admin()->post('/admin/restaurantes', ['name' => 'Otra', 'slug' => 'zz-estatico'])->assertSessionHasErrors('slug');
        } finally {
            @rmdir(public_path('zz-estatico'));
        }
        $this->assertContains('foodpark', \App\Http\Controllers\Admin\RestaurantsController::RESERVED);
        $this->admin()->post('/admin/restaurantes', ['name' => 'Otra', 'slug' => 'Con Espacios'])->assertSessionHasErrors('slug');

        // Restaurant users never see the list.
        $this->flushSession();
        $this->actingAs($this->owner())->get('/admin/restaurantes')->assertNotFound();
        $this->actingAs($this->owner('manager'))->post('/admin/restaurantes', ['name' => 'X', 'slug' => 'equis'])->assertNotFound();
    }
}
