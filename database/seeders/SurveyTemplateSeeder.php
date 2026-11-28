<?php

namespace Database\Seeders;

use App\Models\SurveyQuestion;
use App\Models\SurveyTemplate;
use Illuminate\Database\Seeder;

class SurveyTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $tpl = SurveyTemplate::firstOrCreate(['key' => 'default'], ['name' => 'Default restaurant survey']);

        $questions = [
            ['overall', 'rating', 'main', ['es' => '¿Cómo calificarías tu experiencia?', 'en' => 'How would you rate your experience?']],
            ['service', 'rating', 'main', ['es' => '¿Cómo fue la atención de tu mesero?', 'en' => 'How was your waiter\'s service?']],
            ['comment', 'text', 'comment', ['es' => '¿Algo que quieras contarnos?', 'en' => 'Anything you\'d like to tell us?']],
        ];
        foreach ($questions as $i => [$key, $type, $group, $prompt]) {
            SurveyQuestion::updateOrCreate(
                ['template_id' => $tpl->id, 'key' => $key],
                ['type' => $type, 'group' => $group, 'prompt' => $prompt, 'position' => $i],
            );
        }
    }
}
