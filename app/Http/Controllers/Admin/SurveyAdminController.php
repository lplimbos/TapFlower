<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\SurveyAnswer;
use App\Models\SurveyQuestion;
use App\Services\SurveyPlanner;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Survey editor: how the survey is shown (mode) and its questions. Questions are never deleted
 * (answers point at them) and their type never changes; removing means deactivating, and removed
 * choice options stay stored as hidden so past answers keep their label.
 */
class SurveyAdminController extends Controller
{
    public const TYPES = ['rating' => 'Calificación 1 a 5', 'yesno' => 'Sí / No', 'choice' => 'Opción múltiple', 'text' => 'Texto libre'];

    public const GROUPS = ['main' => 'Principal', 'followup' => 'Paso opcional', 'comment' => 'Comentario'];

    public const MODES = [
        'rotate' => 'Rotar: una pregunta principal y una del paso opcional por visita (recomendado)',
        'full' => 'Completa: todas las preguntas principales',
        'percent' => 'Por porcentaje: la encuesta completa a una parte de las visitas',
        'off' => 'Apagada: sin encuesta',
    ];

    public function index(Restaurant $restaurant, SurveyPlanner $planner)
    {
        $groupOrder = array_flip(array_keys(self::GROUPS));
        $questions = $restaurant->questions()->orderBy('position')->orderBy('id')->get()
            ->sortBy(fn ($q) => [$q->active ? 0 : 1, $groupOrder[$q->group] ?? 9, $q->position, $q->id])->values();

        return view('admin.survey', [
            'restaurant' => $restaurant,
            'settings' => $planner->settings($restaurant),
            'questions' => $questions,
            'answers' => SurveyAnswer::whereIn('question_id', $questions->pluck('id'))
                ->selectRaw('question_id, count(*) as n')->groupBy('question_id')->pluck('n', 'question_id'),
        ]);
    }

    public function settings(Request $request, Restaurant $restaurant)
    {
        $data = $request->validate([
            'mode' => ['required', 'in:'.implode(',', SurveyPlanner::MODES)],
            'percent' => ['nullable', 'integer', 'min:1', 'max:100', 'required_if:mode,percent'],
            'comment' => ['nullable', 'boolean'],
        ], [], ['percent' => 'porcentaje']);

        $restaurant->update(['survey_settings' => array_merge((array) $restaurant->survey_settings, [
            'mode' => $data['mode'],
            'percent' => (int) ($data['percent'] ?? 100),
            'comment' => $request->boolean('comment'),
        ])]);

        return back()->with('status', 'Ajustes de la encuesta guardados.');
    }

    public function store(Request $request, Restaurant $restaurant)
    {
        $data = $request->validate([
            'type' => ['required', 'in:'.implode(',', array_keys(self::TYPES))],
            'group' => ['required', 'in:'.implode(',', array_keys(self::GROUPS))],
            'prompt_es' => ['required', 'string', 'max:200'],
            'prompt_en' => ['nullable', 'string', 'max:200'],
            'options' => ['nullable', 'string', 'max:3000', 'required_if:type,choice'],
            'other' => ['nullable', 'boolean'],
        ], ['options.required_if' => 'Escriba las opciones, una por renglón.'], ['prompt_es' => 'pregunta (español)']);

        $options = null;
        if ($data['type'] === 'choice') {
            $rows = [];
            foreach (preg_split('/\R/', (string) $data['options']) as $line) {
                [$es, $en] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
                if ($es !== '') {
                    $rows[] = ['es' => mb_substr($es, 0, 80), 'en' => mb_substr($en, 0, 80)];
                }
            }
            if ($request->boolean('other')) {
                $rows[] = ['es' => 'Otro', 'en' => 'Other', 'other' => true, 'key' => 'other'];
            }
            if (count($rows) < 2) {
                return back()->withErrors(['options' => 'Una pregunta de opción múltiple necesita al menos 2 opciones.'])->withInput();
            }
            $options = $this->withKeys($rows);
        }

        $q = SurveyQuestion::create([
            'restaurant_id' => $restaurant->id,
            'key' => $this->newKey($restaurant, $data['prompt_es']),
            'type' => $data['type'],
            'group' => $data['type'] === 'text' ? 'comment' : $data['group'],
            'prompt' => ['es' => trim($data['prompt_es']), 'en' => trim((string) ($data['prompt_en'] ?? ''))],
            'options' => $options,
            'position' => (int) $restaurant->questions()->max('position') + 1,
            'active' => true,
        ]);

        return back()->with('status', 'Pregunta agregada'.($q->group === 'main' ? ' a las principales.' : '.'));
    }

    public function update(Request $request, Restaurant $restaurant, SurveyQuestion $question)
    {
        abort_unless((int) $question->restaurant_id === (int) $restaurant->id, 404);
        $data = $request->validate([
            'group' => ['required', 'in:'.implode(',', array_keys(self::GROUPS))],
            'prompt_es' => ['required', 'string', 'max:200'],
            'prompt_en' => ['nullable', 'string', 'max:200'],
            'position' => ['nullable', 'integer', 'min:0', 'max:999'],
            'active' => ['nullable', 'boolean'],
            'opt' => ['nullable', 'array', 'max:40'],
            'opt.*.key' => ['nullable', 'string', 'max:64'],
            'opt.*.es' => ['nullable', 'string', 'max:80'],
            'opt.*.en' => ['nullable', 'string', 'max:80'],
            'opt.*.other' => ['nullable', 'boolean'],
        ], [], ['prompt_es' => 'pregunta (español)']);

        $options = $question->options;
        if ($question->type === 'choice') {
            $options = $this->mergeOptions((array) $question->options, (array) ($data['opt'] ?? []));
            if (count(array_filter($options, fn ($o) => empty($o['hidden']))) < 2) {
                return back()->withErrors(['opt' => 'Una pregunta de opción múltiple necesita al menos 2 opciones visibles.']);
            }
        }

        $question->update([
            'group' => $question->type === 'text' ? 'comment' : $data['group'],
            'prompt' => ['es' => trim($data['prompt_es']), 'en' => trim((string) ($data['prompt_en'] ?? ''))],
            'position' => (int) ($data['position'] ?? $question->position),
            'active' => $request->boolean('active'),
            'options' => $options,
        ]);

        return back()->with('status', 'Pregunta guardada.');
    }

    /**
     * Existing options are matched by key: edited in place, or kept as hidden when their text is
     * cleared. Rows without a key are new options.
     */
    private function mergeOptions(array $current, array $rows): array
    {
        $byKey = collect($current)->filter(fn ($o) => is_array($o) && isset($o['key']))->keyBy('key')->all();
        $out = [];
        $new = [];
        foreach ($rows as $row) {
            $es = trim((string) ($row['es'] ?? ''));
            $en = trim((string) ($row['en'] ?? ''));
            $key = (string) ($row['key'] ?? '');
            if ($key !== '' && isset($byKey[$key])) {
                $opt = $byKey[$key];
                unset($byKey[$key]);
                if ($es === '') {
                    $out[] = ['hidden' => true] + $opt;
                } else {
                    $out[] = array_filter(['key' => $key, 'es' => $es, 'en' => $en, 'other' => ! empty($row['other'])]);
                }
            } elseif ($es !== '') {
                $new[] = ['es' => $es, 'en' => $en, 'other' => ! empty($row['other'])];
            }
        }
        // Options the form didn't send (shouldn't happen) are kept untouched.
        $out = [...$out, ...array_values($byKey)];

        return [...$out, ...$this->withKeys($new, array_column($out, 'key'))];
    }

    /** Give new options stable keys from their Spanish text, unique within the question. */
    private function withKeys(array $rows, array $taken = []): array
    {
        foreach ($rows as &$row) {
            if (! isset($row['key'])) {
                $base = Str::limit(Str::slug($row['es'], '_'), 40, '') ?: 'opcion';
                $key = $base;
                for ($i = 2; in_array($key, $taken, true); $i++) {
                    $key = "{$base}_{$i}";
                }
                $row['key'] = $key;
            }
            $taken[] = $row['key'];
            $row = array_filter(['key' => $row['key'], 'es' => $row['es'], 'en' => $row['en'] ?? '', 'other' => ! empty($row['other'])]);
        }

        return $rows;
    }

    private function newKey(Restaurant $restaurant, string $prompt): string
    {
        $base = Str::limit(Str::slug($prompt, '_'), 48, '') ?: 'pregunta';
        $key = $base;
        for ($i = 2; $restaurant->questions()->where('key', $key)->exists(); $i++) {
            $key = "{$base}_{$i}";
        }

        return $key;
    }
}
