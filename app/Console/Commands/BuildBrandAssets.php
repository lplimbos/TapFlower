<?php

namespace App\Console\Commands;

use App\Support\BrandAsset;
use Illuminate\Console\Command;

class BuildBrandAssets extends Command
{
    protected $signature = 'tap:assets';

    protected $description = 'Hash the files in public/brand/ for versioned URLs (run on every release)';

    public function handle(): int
    {
        $count = BrandAsset::build();
        $this->info("Archivos de marca: {$count} (".BrandAsset::manifestPath().')');

        return self::SUCCESS;
    }
}
