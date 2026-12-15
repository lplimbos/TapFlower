<?php

namespace App\Console\Commands;

use App\Services\RestaurantImporter;
use Illuminate\Console\Command;
use InvalidArgumentException;
use RuntimeException;

class ImportRestaurant extends Command
{
    protected $signature = 'tap:import
        {slug : Restaurant slug; reads database/seed-data/{slug}.php}
        {--update : Re-apply the file to an existing restaurant (overwrites admin edits to the same fields)}
        {--overwrite-content : With --update, also replace menu and events that were edited in the admin}
        {--dry-run : Show what would change without saving anything}';

    protected $description = 'Create a restaurant from its seed file (or update it with --update)';

    public function handle(RestaurantImporter $importer): int
    {
        $slug = (string) $this->argument('slug');
        $dryRun = (bool) $this->option('dry-run');

        try {
            $changes = $importer->import($importer->load($slug), (bool) $this->option('update'), $dryRun, (bool) $this->option('overwrite-content'));
        } catch (InvalidArgumentException|RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->line($dryRun ? "Simulación ({$slug}): no se guardó nada." : "Importado: {$slug}");
        foreach ($changes as $change) {
            $this->line("  - {$change}");
        }

        return self::SUCCESS;
    }
}
