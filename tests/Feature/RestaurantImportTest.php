<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Restaurant;
use App\Models\SurveyQuestion;
use App\Models\Waiter;
use App\Services\RestaurantImporter;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SantaHamburguesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

/** `php artisan tap:import {slug}` and RestaurantImporter, tried with the Santa Hamburguesa sample. */
class RestaurantImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);   // survey template + Tuna Azul
    }

    private function santa(): ?Restaurant
    {
        return Restaurant::where('slug', 'santahamburguesa')->first();
    }

    public function test_import_creates_the_restaurant_from_its_file(): void
    {
        $this->artisan('tap:import', ['slug' => 'santahamburguesa'])
            ->expectsOutput('Importado: santahamburguesa')
            ->expectsOutputToContain('Restaurante nuevo: santahamburguesa (Santa Hamburguesa)')
            ->expectsOutputToContain('Encuesta: plantilla por defecto')
            ->expectsOutputToContain('Sucursal valle-dorado: nueva')
            ->assertSuccessful();

        $r = $this->santa();
        $this->assertSame('Santa Hamburguesa', $r->name);
        $this->assertSame($r->branding, $r->branding_original);
        $this->assertSame(['overall', 'service', 'comment'], $r->questions()->orderBy('position')->pluck('key')->all());
        $this->assertSame(['valle-dorado'], $r->branches->pluck('slug')->all());
        $this->assertNotEmpty($r->content['menu'] ?? null);
        $this->get('/santahamburguesa')->assertOk()->assertSee('Santa Hamburguesa');
        $this->assertSame(1, Restaurant::where('slug', 'tunaazul')->count());   // others untouched
    }

    public function test_import_matches_the_old_seeder(): void
    {
        // The seeder now goes through the importer: a dry-run update right after it finds nothing to change.
        $this->seed(SantaHamburguesaSeeder::class);
        $importer = app(RestaurantImporter::class);
        $this->assertSame(['Restaurante: sin cambios'], $importer->import($importer->load('santahamburguesa'), update: true, dryRun: true));
    }

    public function test_existing_restaurant_is_refused_without_update(): void
    {
        $this->artisan('tap:import', ['slug' => 'santahamburguesa'])->assertSuccessful();
        $this->santa()->update(['name' => 'Santa H (editado en el admin)']);

        $this->artisan('tap:import', ['slug' => 'santahamburguesa'])
            ->expectsOutputToContain('santahamburguesa ya existe')
            ->assertFailed();
        $this->assertSame('Santa H (editado en el admin)', $this->santa()->name);
    }

    public function test_dry_run_saves_nothing(): void
    {
        $this->artisan('tap:import', ['slug' => 'santahamburguesa', '--dry-run' => true])
            ->expectsOutput('Simulación (santahamburguesa): no se guardó nada.')
            ->expectsOutputToContain('Restaurante nuevo: santahamburguesa')
            ->assertSuccessful();
        $this->assertNull($this->santa());
        $this->assertSame(0, Branch::where('slug', 'valle-dorado')->count());

        // On an existing restaurant it lists what --update would change, and changes nothing.
        $this->artisan('tap:import', ['slug' => 'santahamburguesa'])->assertSuccessful();
        $this->santa()->update(['name' => 'Otro nombre']);
        $this->santa()->branches()->first()->update(['phone' => '000']);
        $this->artisan('tap:import', ['slug' => 'santahamburguesa', '--update' => true, '--dry-run' => true])
            ->expectsOutputToContain('Restaurante: cambia name')
            ->expectsOutputToContain('Sucursal valle-dorado: cambia phone')
            ->assertSuccessful();
        $this->assertSame('Otro nombre', $this->santa()->name);
        $this->assertSame('000', $this->santa()->branches()->first()->phone);
    }

    public function test_update_reapplies_the_file(): void
    {
        $this->artisan('tap:import', ['slug' => 'santahamburguesa'])->assertSuccessful();
        $r = $this->santa();
        $r->update(['name' => 'Otro nombre', 'branding' => ['palette' => []]]);

        $this->artisan('tap:import', ['slug' => 'santahamburguesa', '--update' => true])
            ->expectsOutputToContain('Restaurante: cambia name, branding')
            ->assertSuccessful();
        $r->refresh();
        $this->assertSame('Santa Hamburguesa', $r->name);
        $this->assertSame($r->branding, $r->branding_original);
        $this->assertSame(1, $r->branches()->count());
        $this->assertSame(3, $r->questions()->count());   // the template is not copied again

        $this->artisan('tap:import', ['slug' => 'santahamburguesa', '--update' => true])
            ->expectsOutputToContain('Restaurante: sin cambios')
            ->assertSuccessful();
    }

    public function test_update_syncs_questions_and_adds_waiters_without_touching_history(): void
    {
        $importer = app(RestaurantImporter::class);
        $cfg = $importer->load('santahamburguesa');
        $cfg['survey'] = [
            ['key' => 'food', 'type' => 'rating', 'prompt' => ['es' => '¿La comida?', 'en' => 'Food?']],
            ['key' => 'wait', 'type' => 'rating', 'prompt' => ['es' => '¿La espera?', 'en' => 'Wait?']],
        ];
        $cfg['waiters'] = [['Ana', 'valle-dorado']];
        $importer->import($cfg);

        $cfg['survey'] = [$cfg['survey'][0]];
        $cfg['waiters'][] = ['Beto', 'valle-dorado'];
        $changes = $importer->import($cfg, update: true);

        $this->assertContains('Pregunta wait: se desactiva', $changes);
        $this->assertContains('Mesero nuevo: Beto (valle-dorado)', $changes);
        $this->assertNotContains('Mesero nuevo: Ana (valle-dorado)', $changes);
        $r = $this->santa();
        $this->assertFalse(SurveyQuestion::where('restaurant_id', $r->id)->where('key', 'wait')->value('active'));
        $this->assertSame(2, SurveyQuestion::where('restaurant_id', $r->id)->count());   // deactivated, not deleted
        $this->assertSame(['Ana', 'Beto'], Waiter::where('restaurant_id', $r->id)->orderBy('name')->pluck('name')->all());
    }

    public function test_samples_stay_off_production(): void
    {
        $this->app['env'] = 'production';
        $this->artisan('tap:import', ['slug' => 'santahamburguesa'])
            ->expectsOutputToContain('santahamburguesa es solo para staging: no se importa en production.')
            ->assertFailed();
        $this->artisan('tap:import', ['slug' => 'santahamburguesa', '--dry-run' => true])->assertFailed();
        try {
            // the seeder goes through the same check (called directly: db:seed asks for confirmation on production)
            (new SantaHamburguesaSeeder)->setContainer($this->app)->__invoke();
            $this->fail('El seeder importó una muestra en production.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('solo para staging', $e->getMessage());
        }
        $this->assertNull($this->santa());
    }

    public function test_production_files_import_on_production(): void
    {
        $this->app['env'] = 'production';
        $this->artisan('tap:import', ['slug' => 'brasero'])->assertSuccessful();
        $this->assertNull($this->santa());

        $this->app['env'] = 'staging';
        $this->artisan('tap:import', ['slug' => 'santahamburguesa'])->assertSuccessful();
        $this->assertNotNull($this->santa());
    }

    public function test_bad_files_are_refused(): void
    {
        $this->artisan('tap:import', ['slug' => 'noexiste'])
            ->expectsOutputToContain('No existe el archivo database/seed-data/noexiste.php')
            ->assertFailed();
        $this->artisan('tap:import', ['slug' => '../config/app'])
            ->expectsOutputToContain('no es un enlace válido')
            ->assertFailed();

        $importer = app(RestaurantImporter::class);
        $good = $importer->load('santahamburguesa');
        $bad = [
            'otro slug' => ['slug' => 'otro'] + $good,
            'ruta' => ['slug' => 'admin'] + $good,
            'carpeta pública' => ['slug' => 'brand'] + $good,
            'sin nombre' => ['name' => ' '] + $good,
            'sin entornos' => ['environments' => []] + $good,
            'entorno desconocido' => ['environments' => ['prod']] + $good,
            'sin sucursal' => ['branches' => []] + $good,
            'dos principales' => ['branches' => [
                ['slug' => 'a', 'name' => 'A', 'is_default' => true], ['slug' => 'b', 'name' => 'B', 'is_default' => true],
            ]] + $good,
            'mesero sin sucursal' => ['waiters' => [['Ana', 'nope']]] + $good,
        ];
        foreach ($bad as $why => $cfg) {
            try {
                $importer->check($cfg, $cfg['slug'] === 'otro' ? 'santahamburguesa' : $cfg['slug']);
                $this->fail("No rechazó: {$why}");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertNull($this->santa());

        $this->expectException(RuntimeException::class);
        $importer->import($importer->load('tunaazul'));   // exists, no update
    }
}
