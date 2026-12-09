<?php

namespace Tests\Feature;

use App\Http\Middleware\AdminKey;
use App\Models\Card;
use App\Models\Restaurant;
use App\Models\User;
use App\Models\Waiter;
use App\Support\CardTemplate;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CardPrintTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'test-admin-key-0123456789';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    private function restaurant(): Restaurant
    {
        return Restaurant::where('slug', 'tunaazul')->firstOrFail();
    }

    private function other(): Restaurant
    {
        return Restaurant::create(['slug' => 'aaa-first', 'name' => 'AAA First', 'branding' => $this->restaurant()->branding]);
    }

    private function admin(): static
    {
        config(['tapflower.admin_key' => self::KEY]);

        return $this->withSession([AdminKey::SESSION => hash('sha256', self::KEY)]);
    }

    private function card(string $code, ?string $waiter = null): Card
    {
        $r = $this->restaurant();
        $card = Card::create(['code' => $code, 'batch' => 'test-1']);
        $card->assignTo($r, $waiter ? Waiter::create(['restaurant_id' => $r->id, 'branch_id' => $r->defaultBranch()->id, 'name' => $waiter]) : null);

        return $card->refresh();
    }

    public function test_pdf_has_a_front_and_back_per_card(): void
    {
        $this->card('K7Q2MX', 'Jesús');
        $this->card('M4T9PA', 'Maximiliano Alejandro de la Torre');

        $this->admin()->get('/admin/r/tunaazul/imprimir')->assertOk()->assertSee('K7Q2MX')->assertSee('Jesús');

        $response = $this->admin()->get('/admin/r/tunaazul/imprimir/pdf?codes[]=K7Q2MX&codes[]=M4T9PA')
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('/Count 4', $pdf);
        // One shared front plus one back per card.
        $this->assertSame(3, substr_count($pdf, '/Subtype /Image'));
    }

    public function test_only_cards_with_a_waiter_from_this_restaurant_print(): void
    {
        $this->card('K7Q2MX');

        $this->admin()->get('/admin/r/tunaazul/imprimir/pdf?codes[]=K7Q2MX')->assertSessionHasErrors('codes');
        $this->admin()->get('/admin/r/tunaazul/imprimir/pdf')->assertSessionHasErrors('codes');
    }

    public function test_previews_are_images(): void
    {
        $this->card('K7Q2MX', 'Diego');

        foreach (['frente', 'arte', 'reverso?code=K7Q2MX', 'reverso'] as $view) {
            $this->admin()->get("/admin/r/tunaazul/imprimir/vista/{$view}")->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        }
    }

    public function test_restaurant_owners_cannot_print(): void
    {
        $owner = User::create(['name' => 'Dueño', 'email' => 'owner@example.test', 'password' => 'x-not-used-0123456789', 'active' => true]);
        $owner->restaurants()->attach($this->restaurant()->id, ['role' => 'owner']);
        $this->get(parse_url($owner->issueLoginLink(), PHP_URL_PATH));

        $this->get('/admin/r/tunaazul/equipo')->assertOk()->assertDontSee('Imprimir tarjetas');
        $this->get('/admin/r/tunaazul/imprimir')->assertNotFound();
        $this->get('/admin/r/tunaazul/imprimir/pdf?codes[]=K7Q2MX')->assertNotFound();
        $this->post('/admin/r/tunaazul/imprimir/restaurar')->assertNotFound();
    }

    public function test_upload_art_move_fields_and_restore(): void
    {
        $other = $this->other();
        $this->assertNull(CardTemplate::for($other));
        $this->admin()->get('/admin/r/aaa-first/imprimir')->assertOk()->assertSee('Todavía no hay diseño');

        $this->admin()->post('/admin/r/aaa-first/imprimir/arte', [
            'front' => UploadedFile::fake()->image('front.png', 600, 1000),
            'back' => UploadedFile::fake()->image('back.png', 600, 1000),
            'width_mm' => 46,
        ])->assertSessionHasNoErrors();

        $template = CardTemplate::for($other->refresh());
        $this->assertSame(46.0, $template->widthMm);
        $this->assertSame(76.67, $template->heightMm());

        $fields = CardTemplate::DEFAULT_FIELDS;
        $fields['name']['x'] = 0.2;
        $this->admin()->post('/admin/r/aaa-first/imprimir/posiciones', ['fields' => $fields])->assertSessionHasNoErrors();
        $this->assertSame(0.2, CardTemplate::for($other->refresh())->fields['name']['x']);
        $this->admin()->get('/admin/r/aaa-first/imprimir')->assertOk();

        $this->admin()->post('/admin/r/aaa-first/imprimir/restaurar');
        $this->assertNull(CardTemplate::for($other->refresh()));
        $this->assertSame([], Storage::disk('local')->allFiles('cards/aaa-first'));
    }

    public function test_front_and_back_must_have_the_same_shape(): void
    {
        $this->admin()->post('/admin/r/tunaazul/imprimir/arte', [
            'front' => UploadedFile::fake()->image('front.png', 600, 1000),
            'back' => UploadedFile::fake()->image('back.png', 1000, 600),
            'width_mm' => 46,
        ])->assertSessionHasErrors('back');
        $this->assertNull($this->restaurant()->card_template);
    }

    public function test_moving_fields_keeps_the_built_in_art(): void
    {
        $fields = CardTemplate::for($this->restaurant())->fields;
        $fields['code']['y'] = 0.72;

        $this->admin()->post('/admin/r/tunaazul/imprimir/posiciones', ['fields' => $fields])->assertSessionHasNoErrors();

        $template = CardTemplate::for($this->restaurant());
        $this->assertSame(0.72, $template->fields['code']['y']);
        $this->assertStringEndsWith('back.jpg', $template->back);
    }

    public function test_new_waiter_gets_a_spare_card_in_one_step(): void
    {
        $this->card('K7Q2MX');

        $this->admin()->post('/admin/r/tunaazul/equipo', ['name' => 'Ana', 'card' => 'K7Q2MX'])
            ->assertSessionHasNoErrors()->assertSessionHas('new_card');

        $this->assertSame('Ana', Card::where('code', 'K7Q2MX')->first()->waiter->name);
    }

    public function test_a_card_someone_held_is_not_offered_again(): void
    {
        // It may have their name printed on it.
        $card = $this->card('K7Q2MX', 'Luis');
        $card->assignTo($this->restaurant());

        $this->assertSame(0, Card::spare()->where('code', 'K7Q2MX')->count());
        $this->admin()->post('/admin/r/tunaazul/equipo', ['name' => 'Ana', 'card' => 'K7Q2MX'])->assertSessionHasErrors('card');
        $this->assertSame(0, Waiter::where('name', 'Ana')->count());
    }

    public function test_agency_pages_keep_the_restaurant_you_were_on(): void
    {
        $this->other(); // sorts first by name

        $this->admin()->get('/admin/r/tunaazul/equipo')->assertOk();
        $this->get('/admin/restaurantes')->assertOk()
            ->assertSee('href="'.route('admin.team', 'tunaazul').'"', false)
            ->assertDontSee('href="'.route('admin.team', 'aaa-first').'"', false);
    }
}
