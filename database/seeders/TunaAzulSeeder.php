<?php

namespace Database\Seeders;

use App\Models\Card;
use App\Models\Restaurant;
use App\Models\SurveyTemplate;
use App\Models\Waiter;
use App\Support\CardCode;
use Illuminate\Database\Seeder;

class TunaAzulSeeder extends Seeder
{
    public function run(): void
    {
        $cfg = require database_path('seed-data/tunaazul.php');

        $restaurant = Restaurant::updateOrCreate(['slug' => $cfg['slug']], collect($cfg)->only([
            'name', 'branding', 'enabled_blocks', 'links', 'default_locale', 'locales',
            'timezone', 'survey_display_mode', 'alert_email',
        ])->all());

        SurveyTemplate::where('key', 'default')->firstOrFail()->copyTo($restaurant);

        $waiters = collect($cfg['waiters'])->map(
            fn ($name) => Waiter::firstOrCreate(['restaurant_id' => $restaurant->id, 'name' => $name])
        );

        // Cards are created once and assigned in order; reruns leave existing cards alone.
        if (Card::where('restaurant_id', $restaurant->id)->doesntExist()) {
            foreach ($waiters->take($cfg['cards']) as $waiter) {
                $card = Card::create(['code' => $this->uniqueCode()]);
                $card->assignTo($restaurant, $waiter);
            }
        }
    }

    private function uniqueCode(): string
    {
        do {
            $code = CardCode::generate();
        } while (Card::where('code', $code)->exists());

        return $code;
    }
}
