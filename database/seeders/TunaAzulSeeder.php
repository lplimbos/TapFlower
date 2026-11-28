<?php

namespace Database\Seeders;

use App\Models\Branch;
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
            'name', 'branding', 'enabled_blocks', 'links', 'texts', 'default_locale', 'locales',
            'timezone', 'survey_display_mode', 'alert_email',
        ])->all());

        SurveyTemplate::where('key', 'default')->firstOrFail()->copyTo($restaurant);

        foreach ($cfg['branches'] as $position => $branch) {
            Branch::updateOrCreate(
                ['restaurant_id' => $restaurant->id, 'slug' => $branch['slug']],
                collect($branch)->only(['name', 'is_default', 'address', 'phone', 'links'])->all() + ['position' => $position],
            );
        }

        // Waiters as [name, branch slug]. Cards are not seeded: they come from batches
        // (/admin/tarjetas or `php artisan tapflower:cards`).
        foreach ($cfg['waiters'] as [$name, $branchSlug]) {
            Waiter::firstOrCreate(
                ['restaurant_id' => $restaurant->id, 'name' => $name],
                ['branch_id' => Branch::where('restaurant_id', $restaurant->id)->where('slug', $branchSlug)->value('id')],
            );
        }
    }
}
