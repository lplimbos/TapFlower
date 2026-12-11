<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Restaurant;
use App\Models\SurveyQuestion;
use App\Models\SurveyTemplate;
use App\Models\Waiter;
use Illuminate\Database\Seeder;

/**
 * Creates a restaurant from database/seed-data/{FILE}.php. Subclasses only name the file.
 */
abstract class RestaurantDataSeeder extends Seeder
{
    protected const FILE = '';

    public function run(): void
    {
        $cfg = require database_path('seed-data/'.static::FILE.'.php');

        // The seed file is the starting point. Once the restaurant exists, the admin pages own its
        // content, so re-running the seeder must not undo their edits. TAPFLOWER_SEED_OVERWRITE=true
        // re-applies the file on purpose.
        if (Restaurant::where('slug', $cfg['slug'])->exists() && ! config('tapflower.seed_overwrite')) {
            $this->command?->info("{$cfg['slug']} ya existe: no se modifica (TAPFLOWER_SEED_OVERWRITE=true para re-aplicar el archivo).");

            return;
        }

        $restaurant = Restaurant::updateOrCreate(['slug' => $cfg['slug']], collect($cfg)->only([
            'name', 'branding', 'enabled_blocks', 'links', 'content', 'texts', 'default_locale', 'locales',
            'timezone', 'survey_display_mode', 'survey_settings', 'alert_email',
        ])->all() + ['branding_original' => $cfg['branding'] ?? null]);

        if (isset($cfg['survey'])) {
            $this->syncQuestions($restaurant, $cfg['survey']);
        } else {
            SurveyTemplate::where('key', 'default')->firstOrFail()->copyTo($restaurant);
        }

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

    /**
     * The restaurant's own questions, by key. Questions removed from the list are deactivated,
     * not deleted, so past answers keep their question.
     */
    private function syncQuestions(Restaurant $restaurant, array $questions): void
    {
        foreach ($questions as $position => $q) {
            SurveyQuestion::updateOrCreate(
                ['restaurant_id' => $restaurant->id, 'key' => $q['key']],
                [
                    'type' => $q['type'],
                    'group' => $q['group'] ?? 'main',
                    'prompt' => $q['prompt'],
                    'options' => $q['options'] ?? null,
                    'position' => $position,
                    'active' => true,
                ],
            );
        }
        SurveyQuestion::where('restaurant_id', $restaurant->id)
            ->whereNotIn('key', array_column($questions, 'key'))
            ->update(['active' => false]);
    }
}
