<?php

namespace App\Console\Commands;

use App\Models\Restaurant;
use App\Services\CardBatches;
use App\Support\CardCode;
use Illuminate\Console\Command;
use InvalidArgumentException;

class GenerateCards extends Command
{
    protected $signature = 'tapflower:cards
        {restaurant : Restaurant slug, e.g. tunaazul}
        {count : How many cards to create}
        {--batch= : Batch name (default: {slug}-N)}
        {--allow-test-url : Allow a card URL that is not https or looks like staging/local}';

    protected $description = 'Create a batch of cards and write the print-shop and chip-writing files';

    public function handle(CardBatches $batches): int
    {
        $restaurant = Restaurant::where('slug', $this->argument('restaurant'))->first();
        if (! $restaurant) {
            $this->error('No existe el restaurante '.$this->argument('restaurant'));

            return self::FAILURE;
        }

        $base = CardCode::baseUrl();
        $looksTest = ! str_starts_with($base, 'https://') || preg_match('/staging|localhost|127\.0\.0\.1|\.test\b/i', $base);
        if ($looksTest && ! $this->option('allow-test-url')) {
            $this->error("La URL de las tarjetas es {$base}. Las tarjetas son permanentes: use el dominio de producción (TAPFLOWER_CARD_URL) o --allow-test-url.");

            return self::FAILURE;
        }

        try {
            $batch = $batches->create($restaurant, (int) $this->argument('count'), $this->option('batch'));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        return $this->call('tapflower:cards:export', ['batch' => $batch]);
    }
}
