<?php

namespace Tests\Feature;

use App\Http\Middleware\AdminKey;
use App\Models\Card;
use App\Models\Restaurant;
use App\Services\CardBatches;
use App\Support\CardCode;
use App\Support\QrCode;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class CardsTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'test-admin-key-0123456789';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/private/cards'));
        parent::tearDown();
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

    // ---- Codes and URLs ------------------------------------------------------------

    public function test_codes_use_the_unambiguous_alphabet(): void
    {
        for ($i = 0; $i < 500; $i++) {
            $code = CardCode::generate();
            $this->assertTrue(CardCode::isValid($code), $code);
            $this->assertDoesNotMatchRegularExpression('/[0O1IL]/', $code);
        }
        $this->assertSame('K7Q2MX', CardCode::normalize(' k7q2mx '));
        $this->assertNull(CardCode::normalize('K7Q2M0'));
        $this->assertNull(CardCode::normalize('K7Q2M'));
    }

    public function test_chip_and_qr_urls_share_the_code_and_differ_by_marker(): void
    {
        $this->assertSame('https://tap.marketingsunflower.com/c/K7Q2MX?n', CardCode::nfcUrl('K7Q2MX'));
        $this->assertSame('https://tap.marketingsunflower.com/c/K7Q2MX?q', CardCode::qrUrl('K7Q2MX'));
        $this->assertSame('nfc', CardCode::sourceFromQuery(['n' => '']));
        $this->assertSame('qr', CardCode::sourceFromQuery(['q' => '']));
        // No marker: a chip written without the ?n. ?q stays a scan whatever else the link carries.
        $this->assertSame('nfc', CardCode::sourceFromQuery([]));
        $this->assertSame('nfc', CardCode::sourceFromQuery(['v' => 'x']));
        $this->assertSame('qr', CardCode::sourceFromQuery(['v' => 'x', 'q' => '']));
    }

    public function test_card_qr_is_a_small_level_q_symbol(): void
    {
        $qr = QrCode::encode(CardCode::qrUrl('K7Q2MX'), 'Q');
        $this->assertSame(4, $qr->version);
        $this->assertSame(33, $qr->size);
        $this->assertStringStartsWith('<svg', $qr->toSvg());
        // Finder pattern corners are dark, separators light.
        $this->assertTrue($qr->isDark(0, 0));
        $this->assertFalse($qr->isDark(7, 0));
        $this->assertTrue($qr->isDark($qr->size - 1, 0));
    }

    // ---- Batches -------------------------------------------------------------------

    public function test_command_creates_unassigned_cards_at_the_restaurant_and_writes_files(): void
    {
        $this->artisan('tapflower:cards', ['restaurant' => 'tunaazul', 'count' => 5])->assertSuccessful();

        $cards = Card::where('batch', 'tunaazul-1')->get();
        $this->assertCount(5, $cards);
        foreach ($cards as $card) {
            $this->assertSame($this->restaurant()->id, $card->restaurant_id);
            $this->assertNull($card->waiter_id);
            $this->assertTrue($card->isLive());
            $holder = $card->holderAt();
            $this->assertNotNull($holder);
            $this->assertNull($holder->waiter_id);
        }

        $dir = storage_path('app/private/cards/tunaazul-1');
        $chips = file_get_contents("$dir/chips.csv");
        $print = file_get_contents("$dir/imprenta.csv");
        foreach ($cards as $card) {
            $this->assertFileExists("$dir/qr/{$card->code}.svg");
            $this->assertStringContainsString(CardCode::nfcUrl($card->code), $chips);
            $this->assertStringContainsString(CardCode::qrUrl($card->code), $print);
            $this->assertStringNotContainsString(CardCode::qrUrl($card->code), $chips);
        }
        $this->assertFileExists("$dir/hoja-de-prueba.html");
        $this->assertFileExists("$dir/LEEME.txt");
        $this->assertFileExists("$dir/tunaazul-1.zip");

        // Next batch gets the next number.
        $this->artisan('tapflower:cards', ['restaurant' => 'tunaazul', 'count' => 1])->assertSuccessful();
        $this->assertSame(1, Card::where('batch', 'tunaazul-2')->count());
    }

    public function test_command_refuses_a_staging_card_url(): void
    {
        config(['tapflower.card_base_url' => 'https://tap-staging.marketingsunflower.com']);
        $this->artisan('tapflower:cards', ['restaurant' => 'tunaazul', 'count' => 3])->assertFailed();
        $this->assertSame(0, Card::whereNotNull('batch')->count());
    }

    public function test_batch_rejects_bad_counts_and_duplicate_names(): void
    {
        $batches = app(CardBatches::class);
        $batches->create($this->restaurant(), 2, 'prueba');

        foreach ([[0, null], [501, null], [2, 'prueba'], [2, 'Con Espacios']] as [$count, $name]) {
            try {
                $batches->create($this->restaurant(), $count, $name);
                $this->fail("Expected rejection for {$count}/{$name}");
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame(2, Card::whereNotNull('batch')->count());
    }

    // ---- /c/{code} -----------------------------------------------------------------

    public function test_card_url_opens_the_restaurant_and_handles_bad_cards(): void
    {
        $batch = app(CardBatches::class)->create($this->restaurant(), 1);
        $card = Card::where('batch', $batch)->first();

        $this->get("/c/{$card->code}?n")->assertOk()->assertSee('Tuna Azul');
        $this->get("/c/{$card->code}?q")->assertOk()->assertSee('Tuna Azul');
        $this->get('/c/'.strtolower($card->code).'?q')->assertRedirect("/c/{$card->code}?q=");

        $this->get('/c/ZZZZZZ?n')->assertNotFound()->assertSee('no está activa');
        $this->get('/c/K7Q2M0')->assertNotFound();

        $card->update(['status' => 'disabled']);
        $this->get("/c/{$card->code}?n")->assertNotFound()->assertSee('no está activa');
    }

    // ---- Admin ---------------------------------------------------------------------

    public function test_admin_is_hidden_without_the_key(): void
    {
        $this->get('/admin/tarjetas')->assertRedirect('/entrar'); // no key configured: sign-in page

        config(['tapflower.admin_key' => 'too-short']);
        $this->get('/admin/tarjetas?key=too-short')->assertNotFound();

        config(['tapflower.admin_key' => self::KEY]);
        $this->get('/admin/tarjetas')->assertRedirect('/entrar');
        $this->get('/admin/tarjetas?key=wrong-key-wrong-key-wrong')->assertNotFound();
        // Right key: then the code by email (see AdminAccessTest).
        $this->get('/admin/tarjetas?key='.self::KEY)->assertRedirect('/entrar/codigo')->assertSessionMissing(AdminKey::SESSION);
        $this->admin()->get('/admin/tarjetas')->assertOk()->assertSee('Lotes de tarjetas');

        // Changing the key invalidates existing sessions.
        $this->withSession([AdminKey::SESSION => hash('sha256', 'an-older-key-0123456789')])
            ->get('/admin/tarjetas')->assertNotFound();
    }

    public function test_a_server_that_isnt_the_card_domain_refuses_new_batches(): void
    {
        // Test requests arrive at "localhost"; card URLs point at production: these cards would be dead.
        $this->admin()->get('/admin/tarjetas')->assertOk()->assertSee('Este servidor no es el de las tarjetas');
        $this->admin()->post('/admin/tarjetas', ['restaurant_id' => $this->restaurant()->id, 'count' => 3])->assertSessionHasErrors('count');
        $this->assertSame(0, Card::count());
    }

    public function test_admin_creates_a_batch_and_downloads_the_zip(): void
    {
        config(['tapflower.card_base_url' => 'http://localhost']);   // this server is the card domain
        $this->admin()->get('/admin/tarjetas')->assertDontSee('Este servidor no es el de las tarjetas');
        $this->admin()->post('/admin/tarjetas', ['restaurant_id' => $this->restaurant()->id, 'count' => 3])
            ->assertRedirect('/admin/tarjetas');
        $this->assertSame(3, Card::where('batch', 'tunaazul-1')->count());

        $this->admin()->get('/admin/tarjetas')->assertSee('tunaazul-1');

        $response = $this->admin()->get('/admin/tarjetas/tunaazul-1/zip');
        $response->assertOk()->assertDownload('tarjetas-tunaazul-1.zip');

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($response->baseResponse->getFile()->getPathname()));
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $zip->close();
        $this->assertContains('tunaazul-1/chips.csv', $names);
        $this->assertContains('tunaazul-1/imprenta.csv', $names);
        $this->assertCount(3, array_filter($names, fn ($n) => str_starts_with($n, 'tunaazul-1/qr/')));

        $this->admin()->get('/admin/tarjetas/no-existe/zip')->assertNotFound();
        $this->admin()->get('/admin/tarjetas/tunaazul-1/hoja')->assertOk()->assertSee('tunaazul-1');
    }

    public function test_check_page_confirms_only_a_matching_chip_and_qr(): void
    {
        $batch = app(CardBatches::class)->create($this->restaurant(), 2);
        [$card, $other] = Card::where('batch', $batch)->orderBy('id')->get()->all();

        $this->admin()->get('/admin/revisar')->assertOk()->assertSee('Revisar tarjeta');
        $this->admin()->getJson("/admin/revisar/{$card->code}")->assertOk()
            ->assertJson(['code' => $card->code, 'live' => true, 'restaurant' => 'Tuna Azul', 'checked_at' => null]);
        $this->admin()->getJson('/admin/revisar/ZZZZZZ')->assertNotFound();

        // Chip from another card: rejected.
        $this->admin()->postJson("/admin/revisar/{$card->code}", [
            'chip_url' => CardCode::nfcUrl($other->code), 'qr_url' => CardCode::qrUrl($card->code), 'printed_ok' => true,
        ])->assertStatus(422)->assertJson(['ok' => false]);

        // QR URL in the chip (wrong marker): rejected.
        $this->admin()->postJson("/admin/revisar/{$card->code}", [
            'chip_url' => CardCode::qrUrl($card->code), 'qr_url' => CardCode::qrUrl($card->code), 'printed_ok' => true,
        ])->assertStatus(422);

        // Printed code not confirmed: rejected.
        $this->admin()->postJson("/admin/revisar/{$card->code}", [
            'chip_url' => CardCode::nfcUrl($card->code), 'qr_url' => CardCode::qrUrl($card->code),
        ])->assertStatus(422);
        $this->assertNull($card->fresh()->checked_at);

        $this->admin()->postJson("/admin/revisar/{$card->code}", [
            'chip_url' => CardCode::nfcUrl($card->code), 'qr_url' => CardCode::qrUrl($card->code), 'printed_ok' => true,
        ])->assertOk()->assertJson(['ok' => true]);
        $this->assertNotNull($card->fresh()->checked_at);
        $this->assertNull($other->fresh()->checked_at);
    }

    public function test_check_endpoints_need_the_key(): void
    {
        app(CardBatches::class)->create($this->restaurant(), 1);
        $code = Card::first()->code;
        config(['tapflower.admin_key' => self::KEY]);
        $this->getJson("/admin/revisar/{$code}")->assertUnauthorized();
        $this->postJson("/admin/revisar/{$code}", [])->assertUnauthorized();
    }
}
