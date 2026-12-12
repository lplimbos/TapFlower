<?php

namespace App\Console\Commands;

use App\Models\Restaurant;
use App\Services\RestaurantExporter;
use App\Services\RestaurantImporter;
use Illuminate\Console\Command;

class ExportRestaurant extends Command
{
    protected $signature = 'tap:export
        {slug : Restaurant slug}
        {--output= : Write the file here instead of printing it}
        {--environments=* : Servers the file may be imported on (default: the existing seed file\'s, else production+staging on production, staging elsewhere)}';

    protected $description = 'Print a restaurant from the database as a seed file (the format tap:import reads)';

    public function handle(RestaurantExporter $exporter, RestaurantImporter $importer): int
    {
        $slug = (string) $this->argument('slug');
        $restaurant = Restaurant::where('slug', $slug)->first();
        if (! $restaurant) {
            $this->error("No existe el restaurante {$slug}");

            return self::FAILURE;
        }

        $envs = $this->option('environments') ?: $this->defaultEnvironments($slug);
        if (array_diff($envs, RestaurantImporter::SERVERS)) {
            $this->error('--environments solo acepta: '.implode(', ', RestaurantImporter::SERVERS));

            return self::FAILURE;
        }

        [$cfg, $warnings] = $exporter->export($restaurant, $envs);
        $importer->check($cfg, $slug);   // what we write must import again
        $php = $exporter->toPhp($cfg, "{$restaurant->name}: exported with `php artisan tap:export {$slug}` from "
            .app()->environment().' on '.now()->format('Y-m-d H:i T').".\nImport elsewhere with `php artisan tap:import {$slug}` (--update to re-apply).");

        foreach ($warnings as $w) {
            $this->getOutput()->getErrorStyle()->warning($w);
        }
        if ($path = $this->option('output')) {
            file_put_contents($path, $php);
            $this->getOutput()->getErrorStyle()->writeln("Escrito: {$path}");
        } else {
            $this->getOutput()->write($php, false, \Symfony\Component\Console\Output\OutputInterface::OUTPUT_RAW);
        }

        return self::SUCCESS;
    }

    /** @return list<string> */
    private function defaultEnvironments(string $slug): array
    {
        $file = RestaurantImporter::path($slug);
        if (is_file($file)) {
            $existing = (require $file)['environments'] ?? null;
            if (is_array($existing) && $existing) {
                return $existing;
            }
        }

        return app()->environment('production') ? ['production', 'staging'] : ['staging'];
    }
}
