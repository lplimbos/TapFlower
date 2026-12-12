<?php

namespace Database\Seeders;

use App\Models\Restaurant;
use App\Services\RestaurantImporter;
use Illuminate\Database\Seeder;

/**
 * Creates a restaurant from database/seed-data/{FILE}.php through RestaurantImporter (the same code as
 * `php artisan tap:import {FILE}`). Subclasses only name the file.
 */
abstract class RestaurantDataSeeder extends Seeder
{
    protected const FILE = '';

    public function run(RestaurantImporter $importer): void
    {
        $cfg = $importer->load(static::FILE);

        // Once the restaurant exists, the admin pages own its content, so re-running the seeder must not
        // undo their edits. TAPFLOWER_SEED_OVERWRITE=true re-applies the file on purpose.
        if (Restaurant::where('slug', $cfg['slug'])->exists() && ! config('tapflower.seed_overwrite')) {
            $this->command?->info("{$cfg['slug']} ya existe: no se modifica (TAPFLOWER_SEED_OVERWRITE=true para re-aplicar el archivo).");

            return;
        }

        $importer->import($cfg, update: true);
    }
}
