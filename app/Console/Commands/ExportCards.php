<?php

namespace App\Console\Commands;

use App\Services\CardBatches;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ExportCards extends Command
{
    protected $signature = 'tapflower:cards:export
        {batch : Batch name, e.g. tunaazul-1}
        {--dir= : Output folder (default: storage/app/private/cards/{batch})}';

    protected $description = 'Write (or rewrite) the print-shop and chip-writing files of a card batch, plus a zip';

    public function handle(CardBatches $batches): int
    {
        $batch = $this->argument('batch');
        $dir = $this->option('dir') ?: storage_path("app/private/cards/{$batch}");

        try {
            $cards = $batches->cards($batch);
            $batches->writeTo($batch, $dir);
            $zip = $batches->zip($batch);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $zipPath = rtrim($dir, '/')."/{$batch}.zip";
        copy($zip, $zipPath); // not rename(): temp dir may be on another filesystem
        unlink($zip);

        $this->info("Lote {$batch}: {$cards->count()} tarjetas ({$cards->first()->restaurant->name}).");
        $this->line("Archivos: {$dir}");
        $this->line("Zip para la imprenta: {$zipPath}");

        return self::SUCCESS;
    }
}
