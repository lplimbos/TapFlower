<?php

namespace Database\Seeders;

use App\Models\Card;
use App\Models\Restaurant;
use App\Models\SurveyTemplate;
use App\Models\Waiter;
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
            // Unambiguous alphabet (no 0/O/1/I/L).
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'[random_int(0, 30)];
            }
        } while (Card::where('code', $code)->exists());

        return $code;
    }
}
