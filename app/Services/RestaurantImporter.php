<?php

namespace App\Services;

use App\Http\Controllers\Admin\RestaurantsController;
use App\Models\Branch;
use App\Models\Restaurant;
use App\Models\SurveyQuestion;
use App\Models\SurveyTemplate;
use App\Models\Waiter;
use App\Support\Modules;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Creates or updates a restaurant from its file database/seed-data/{slug}.php.
 *
 * The file is the starting point. Once the restaurant exists the admin pages own its content, so
 * import() refuses an existing restaurant unless $update is true. Every call returns the list of
 * changes it made (or, with $dryRun, would make: the work runs in a transaction that is rolled back).
 * Used by `php artisan tap:import` and by the RestaurantDataSeeder subclasses.
 */
class RestaurantImporter
{
    /** Restaurant columns the file may set. branding_original follows branding unless the file sets it (tap:export does when they differ). */
    public const FIELDS = [
        'name', 'branding', 'enabled_blocks', 'modules', 'links', 'content', 'texts', 'default_locale', 'locales',
        'timezone', 'survey_display_mode', 'survey_settings', 'alert_email', 'report_email',
    ];

    /**
     * Servers a seed file may name in 'environments' (APP_ENV values). Development and tests (local,
     * testing) may import any file; staging and production only the files that list them, so a sample
     * like Cafe Top can't end up on production by mistake.
     */
    public const SERVERS = ['production', 'staging'];

    public static function allowedHere(array $cfg): bool
    {
        $env = app()->environment();

        return ! in_array($env, self::SERVERS, true) || in_array($env, $cfg['environments'], true);
    }

    public static function path(string $slug): string
    {
        return database_path("seed-data/{$slug}.php");
    }

    /** Read and check a seed file. Throws InvalidArgumentException with a Spanish message. */
    public function load(string $slug): array
    {
        if (! preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug)) {
            throw new InvalidArgumentException("«{$slug}» no es un enlace válido (minúsculas, números y guiones).");
        }
        $file = self::path($slug);
        if (! is_file($file)) {
            throw new InvalidArgumentException("No existe el archivo database/seed-data/{$slug}.php.");
        }
        $cfg = require $file;

        return $this->check($cfg, $slug);
    }

    public function check(mixed $cfg, string $slug): array
    {
        if (! is_array($cfg)) {
            throw new InvalidArgumentException("database/seed-data/{$slug}.php no devuelve un arreglo.");
        }
        if (($cfg['slug'] ?? null) !== $slug) {
            throw new InvalidArgumentException("El archivo dice slug «".($cfg['slug'] ?? '')."», no «{$slug}».");
        }
        if (in_array($slug, RestaurantsController::ROUTE_WORDS, true)) {
            throw new InvalidArgumentException("«{$slug}» es una ruta de la aplicación, no puede ser un restaurante.");
        }
        if (file_exists(public_path($slug))) {
            throw new InvalidArgumentException("public/{$slug} existe: se serviría en lugar de la página del restaurante.");
        }
        $envs = $cfg['environments'] ?? null;
        if (! is_array($envs) || $envs === [] || array_diff($envs, self::SERVERS)) {
            throw new InvalidArgumentException("Falta 'environments' o tiene un valor desconocido: una lista con 'production' y/o 'staging'.");
        }
        if (! is_string($cfg['name'] ?? null) || trim($cfg['name']) === '') {
            throw new InvalidArgumentException('Falta el nombre (name).');
        }
        $branches = $cfg['branches'] ?? null;
        if (! is_array($branches) || $branches === []) {
            throw new InvalidArgumentException('Hace falta al menos una sucursal (branches).');
        }
        $branchSlugs = array_column($branches, 'slug');
        if (count($branchSlugs) !== count($branches) || count(array_unique($branchSlugs)) !== count($branchSlugs)) {
            throw new InvalidArgumentException('Cada sucursal necesita un slug distinto.');
        }
        if (count(array_filter($branches, fn ($b) => ! empty($b['is_default']))) !== 1) {
            throw new InvalidArgumentException('Debe haber exactamente una sucursal principal (is_default).');
        }
        foreach ($cfg['waiters'] ?? [] as $w) {
            if (! is_array($w) || count($w) !== 2 || ! in_array($w[1], $branchSlugs, true)) {
                throw new InvalidArgumentException('Meseros: cada uno es [nombre, slug de una sucursal del archivo].');
            }
        }
        if (isset($cfg['modules']) && (! is_array($cfg['modules']) || array_diff($cfg['modules'], Modules::keys()))) {
            throw new InvalidArgumentException("'modules' es una lista con: ".implode(', ', Modules::keys()).'.');
        }
        if (isset($cfg['survey'])) {
            $keys = array_column($cfg['survey'], 'key');
            if (count($keys) !== count($cfg['survey']) || count(array_unique($keys)) !== count($keys)) {
                throw new InvalidArgumentException('Cada pregunta de la encuesta necesita una key distinta.');
            }
        }

        return $cfg;
    }

    /**
     * Apply a checked file. Returns the changes as short Spanish lines.
     *
     * @throws RuntimeException when the restaurant exists and $update is false
     */
    public function import(array $cfg, bool $update = false, bool $dryRun = false, bool $overwriteContent = false): array
    {
        if (! self::allowedHere($cfg)) {
            throw new RuntimeException("{$cfg['slug']} es solo para ".implode(', ', $cfg['environments']).': no se importa en '.app()->environment().'.');
        }
        $exists = Restaurant::where('slug', $cfg['slug'])->exists();
        if ($exists && ! $update) {
            throw new RuntimeException("{$cfg['slug']} ya existe: no se modifica (use --update para re-aplicar el archivo).");
        }

        DB::beginTransaction();
        try {
            $changes = $this->apply($cfg, $overwriteContent);
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
        $dryRun ? DB::rollBack() : DB::commit();

        return $changes;
    }

    private function apply(array $cfg, bool $overwriteContent = false): array
    {
        $changes = [];
        $restaurant = Restaurant::firstOrNew(['slug' => $cfg['slug']]);
        $creating = ! $restaurant->exists;
        $fields = collect($cfg)->only(self::FIELDS)->all();

        // Menu and events edited in the admin (content_edited_at) win over the file unless asked otherwise.
        if (array_key_exists('content', $fields)) {
            if (! $creating && $restaurant->content_edited_at && ! $overwriteContent) {
                unset($fields['content']);
                $changes[] = 'Contenido (menú y eventos): se conserva lo editado en el admin el '.$restaurant->content_edited_at->toDateString().' (use --overwrite-content para reemplazarlo)';
            } else {
                $restaurant->content_edited_at = null;   // ids for the admin are added when Menú or Eventos first opens
            }
        }
        // A new restaurant without 'modules' gets the page sections it shows, and no paid modules.
        if ($creating && ! array_key_exists('modules', $fields)) {
            $fields['modules'] = array_values(array_intersect(Modules::pageKeys(), $fields['enabled_blocks'] ?? Modules::pageKeys()));
        }
        $restaurant->fill($fields + ['branding_original' => $cfg['branding_original'] ?? $cfg['branding'] ?? null]);
        $dirty = array_keys($restaurant->getDirty());
        $restaurant->save();
        $changes[] = $creating
            ? "Restaurante nuevo: {$cfg['slug']} ({$cfg['name']})"
            : ($dirty ? 'Restaurante: cambia '.implode(', ', $dirty) : 'Restaurante: sin cambios');

        if (isset($cfg['survey'])) {
            $changes = array_merge($changes, $this->syncQuestions($restaurant, $cfg['survey']));
        } elseif ($creating) {
            SurveyTemplate::where('key', 'default')->firstOrFail()->copyTo($restaurant);
            $changes[] = 'Encuesta: plantilla por defecto';
        }

        foreach ($cfg['branches'] as $position => $b) {
            $branch = Branch::firstOrNew(['restaurant_id' => $restaurant->id, 'slug' => $b['slug']]);
            $branch->fill(collect($b)->only(['name', 'is_default', 'address', 'phone', 'links'])->all() + ['position' => $position, 'active' => $b['active'] ?? true]);
            $changes[] = $this->describe($branch, "Sucursal {$b['slug']}");
            $branch->save();
        }

        // Waiters as [name, branch slug]. Existing waiters are left alone (the admin owns them).
        // Cards are never imported: they come from batches.
        foreach ($cfg['waiters'] ?? [] as [$name, $branchSlug]) {
            $waiter = Waiter::firstOrCreate(
                ['restaurant_id' => $restaurant->id, 'name' => $name],
                ['branch_id' => Branch::where('restaurant_id', $restaurant->id)->where('slug', $branchSlug)->value('id')],
            );
            if ($waiter->wasRecentlyCreated) {
                $changes[] = "Mesero nuevo: {$name} ({$branchSlug})";
            }
        }

        return array_values(array_filter($changes));
    }

    /**
     * The restaurant's own questions, by key. Questions removed from the list are deactivated,
     * not deleted, so past answers keep their question.
     */
    private function syncQuestions(Restaurant $restaurant, array $questions): array
    {
        $changes = [];
        foreach ($questions as $position => $q) {
            $question = SurveyQuestion::firstOrNew(['restaurant_id' => $restaurant->id, 'key' => $q['key']]);
            $question->fill([
                'type' => $q['type'],
                'group' => $q['group'] ?? 'main',
                'prompt' => $q['prompt'],
                'options' => $q['options'] ?? null,
                'position' => $position,
                'active' => true,
            ]);
            $changes[] = $this->describe($question, "Pregunta {$q['key']}");
            $question->save();
        }
        $gone = SurveyQuestion::where('restaurant_id', $restaurant->id)->where('active', true)
            ->whereNotIn('key', array_column($questions, 'key'));
        foreach ($gone->pluck('key') as $key) {
            $changes[] = "Pregunta {$key}: se desactiva";
        }
        $gone->update(['active' => false]);

        return $changes;
    }

    /** One line for a model about to be saved, or null when nothing changes. */
    private function describe(Model $model, string $label): ?string
    {
        if (! $model->exists) {
            return "{$label}: nueva";
        }
        $dirty = array_keys($model->getDirty());

        return $dirty ? "{$label}: cambia ".implode(', ', $dirty) : null;
    }
}
