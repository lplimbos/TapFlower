<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Restaurant;
use App\Models\SurveyQuestion;
use App\Models\Waiter;
use App\Services\RestaurantImporter;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/** `php artisan tap:export {slug}`: the database back into a seed file that tap:import reads. */
class RestaurantExportTest extends TestCase
{
    use RefreshDatabase;

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->file = sys_get_temp_dir().'/tap-export-'.getmypid().'.php';
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        parent::tearDown();
    }

    private function export(string $slug, array $args = []): array
    {
        $code = Artisan::call('tap:export', ['slug' => $slug, '--output' => $this->file] + $args);
        $this->assertSame(0, $code, Artisan::output());

        return require $this->file;
    }

    /** Everything the importer manages, in a comparable form. */
    private function snapshot(string $slug): array
    {
        $r = Restaurant::where('slug', $slug)->firstOrFail();

        return [
            'restaurant' => $r->only([...RestaurantImporter::FIELDS, 'branding_original']),
            'branches' => $r->branches()->get()->map->only(['slug', 'name', 'is_default', 'address', 'phone', 'links', 'position', 'active'])->all(),
            'questions' => $r->questions()->where('active', true)->orderBy('position')->get()->map->only(['key', 'type', 'group', 'prompt', 'options'])->all(),   // order kept; positions renumber
            'waiters' => $r->waiters()->where('active', true)->orderBy('id')->get()->map(fn ($w) => [$w->name, $w->branch?->slug])->all(),
        ];
    }

    public function test_export_then_import_gives_back_the_same_restaurant(): void
    {
        // Edits made in the admin after go-live.
        $r = Restaurant::where('slug', 'tunaazul')->firstOrFail();
        $r->update([
            'name' => 'Tuna Azul PV',
            'branding' => ['tagline' => "Mariscos \"frescos\" y l'ambiente"] + $r->branding,
            'report_email' => 'reportes@example.test',
        ]);
        [$versalles, $olas] = $r->branches->all();
        $olas->update(['phone' => '+52 322 000 0000', 'links' => ['reviews' => ['google' => 'https://g.example.test/olas']]]);
        Branch::create(['restaurant_id' => $r->id, 'slug' => 'cerrada', 'name' => 'Cerrada', 'position' => 2, 'active' => false]);
        Waiter::create(['restaurant_id' => $r->id, 'branch_id' => $olas->id, 'name' => 'Armando']);
        Waiter::create(['restaurant_id' => $r->id, 'branch_id' => $versalles->id, 'name' => 'Diego']);
        Waiter::create(['restaurant_id' => $r->id, 'branch_id' => $versalles->id, 'name' => 'Se fue', 'active' => false]);
        SurveyQuestion::where('restaurant_id', $r->id)->where('key', 'drinks_taste')->update(['active' => false]);
        $before = $this->snapshot('tunaazul');

        $cfg = $this->export('tunaazul');
        $this->assertSame(['production', 'staging'], $cfg['environments']);   // kept from the repo's seed file
        $this->assertSame($r->fresh()->branding_original, $cfg['branding_original']);   // differs from branding
        $this->assertSame([['Armando', 'olas-altas'], ['Diego', 'versalles']], $cfg['waiters']);
        $this->assertNotContains('drinks_taste', array_column($cfg['survey'], 'key'));

        // Nothing to change when applied to the same database (questions after the deactivated one only renumber)…
        $importer = app(RestaurantImporter::class);
        $changes = $importer->import($importer->check($cfg, 'tunaazul'), update: true, dryRun: true);
        $this->assertSame('Restaurante: sin cambios', array_shift($changes));
        $this->assertNotEmpty($changes);
        foreach ($changes as $line) {
            $this->assertMatchesRegularExpression('/^Pregunta [a-z_]+: cambia position$/', $line);
        }

        // …and a fresh database gets the same restaurant.
        $r->delete();
        $importer->import($importer->check($cfg, 'tunaazul'));
        $this->assertEquals($before, $this->snapshot('tunaazul'));
        $this->get('/tunaazul')->assertOk()->assertSee('Tuna Azul PV');
    }

    public function test_file_is_readable_php(): void
    {
        Artisan::call('tap:export', ['slug' => 'tunaazul']);
        $php = Artisan::output();
        $this->assertStringStartsWith("<?php\n\n// Tuna Azul: exported with `php artisan tap:export tunaazul` from testing on ", $php);
        $this->assertStringContainsString("    'slug' => 'tunaazul',\n    'environments' => ['production', 'staging'],\n", $php);
        $this->assertStringContainsString("'locales' => ['es', 'en'],", $php);
        $this->assertStringNotContainsString('array (', $php);
    }

    public function test_warnings_and_defaults(): void
    {
        $r = Restaurant::where('slug', 'tunaazul')->firstOrFail();
        $r->update(['branding' => ['hero_image' => '/storage/brand/tunaazul/hero-abc.webp'] + $r->branding]);
        Artisan::call('tap:export', ['slug' => 'tunaazul', '--output' => $this->file]);
        $out = Artisan::output();   // fetching empties the buffer
        $this->assertStringContainsString('Imagen subida en el admin', $out);
        $this->assertStringContainsString('/storage/brand/tunaazul/hero-abc.webp', $out);

        // No seed file: staging only, unless exported from production.
        Restaurant::create(['slug' => 'nuevo', 'name' => 'Nuevo']);
        Branch::create(['restaurant_id' => Restaurant::where('slug', 'nuevo')->value('id'), 'slug' => 'centro', 'name' => 'Centro', 'is_default' => true]);
        $this->assertSame(['staging'], $this->export('nuevo')['environments']);
        $this->app['env'] = 'production';
        $this->assertSame(['production', 'staging'], $this->export('nuevo')['environments']);
        $this->assertSame(['production'], $this->export('nuevo', ['--environments' => ['production']])['environments']);

        $this->assertSame(1, Artisan::call('tap:export', ['slug' => 'nuevo', '--environments' => ['prod']]));
        $this->assertSame(1, Artisan::call('tap:export', ['slug' => 'noexiste']));
    }
}
