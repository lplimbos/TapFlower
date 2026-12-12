<?php

namespace App\Services;

use App\Models\Restaurant;

/**
 * Writes a restaurant as it is in the database back into the seed-file format that
 * RestaurantImporter reads (database/seed-data/{slug}.php). Used by `php artisan tap:export` to bring
 * production's Tuna Azul and Brasero (edited in the admin since go-live) back into the repo.
 *
 * Exported: the importer's restaurant fields, branding_original when it differs from branding,
 * branches (inactive ones with 'active' => false), active survey questions, active waiters.
 * Not exported (history or per-server state): cards and their holders, events, answers, messages,
 * reports, users, the survey rotation counter, the printed-card template.
 */
class RestaurantExporter
{
    /** @return array{0: array, 1: list<string>} the seed array and warnings */
    public function export(Restaurant $restaurant, array $environments): array
    {
        $cfg = ['slug' => $restaurant->slug, 'environments' => array_values($environments)];
        foreach (RestaurantImporter::FIELDS as $field) {
            if ($restaurant->{$field} !== null) {
                $cfg[$field] = $restaurant->{$field};
            }
        }
        if ($restaurant->branding_original !== null && $restaurant->branding_original !== $restaurant->branding) {
            $cfg['branding_original'] = $restaurant->branding_original;
        }

        $cfg['survey'] = $restaurant->questions()->where('active', true)->orderBy('position')->get()
            ->map(fn ($q) => array_filter([
                'key' => $q->key,
                'type' => $q->type,
                'group' => $q->group === 'main' ? null : $q->group,
                'prompt' => $q->prompt,
                'options' => $q->options,
            ], fn ($v) => $v !== null))->all();

        $branches = $restaurant->branches()->get();
        $cfg['branches'] = $branches->map(fn ($b) => array_filter([
            'slug' => $b->slug,
            'name' => $b->name,
            'is_default' => $b->is_default,
            'address' => $b->address,
            'phone' => $b->phone,
            'links' => $b->links,
            'active' => $b->active ? null : false,
        ], fn ($v) => $v !== null))->all();

        $slugById = $branches->pluck('slug', 'id');
        $cfg['waiters'] = $restaurant->waiters()->where('active', true)->orderBy('id')->get()
            ->map(fn ($w) => [$w->name, $slugById[$w->branch_id] ?? $branches->firstWhere('is_default', true)?->slug])->all();

        $warnings = [];
        $uploads = [];
        array_walk_recursive($cfg, function ($v) use (&$uploads) {
            if (is_string($v) && str_starts_with($v, '/storage/')) {
                $uploads[] = $v;
            }
        });
        foreach (array_unique($uploads) as $path) {
            $warnings[] = "Imagen subida en el admin (no está en el repo; cópiela a public/brand/{$restaurant->slug}/ si el archivo va a otro servidor): {$path}";
        }
        if ($restaurant->card_template) {
            $warnings[] = 'La plantilla de tarjetas impresas (card_template) no se exporta.';
        }
        if ($restaurant->waiters()->where('active', true)->whereNull('branch_id')->exists()) {
            $warnings[] = 'Hay meseros sin sucursal: se exportan en la sucursal principal.';
        }

        return [$cfg, $warnings];
    }

    /** The seed array as a readable PHP file. */
    public function toPhp(array $cfg, string $header): string
    {
        $comment = implode("\n", array_map(fn ($l) => rtrim('// '.$l), explode("\n", $header)));

        return "<?php\n\n{$comment}\n\nreturn ".$this->value($cfg, 0).";\n";
    }

    private function value(mixed $v, int $depth): string
    {
        if (! is_array($v)) {
            return var_export($v, true) === 'NULL' ? 'null' : var_export($v, true);
        }
        if ($v === []) {
            return '[]';
        }
        $list = array_is_list($v);
        // Short lists of scalars on one line: ['es', 'en'], ['Ana', 'centro'].
        if ($list && count($v) <= 8 && ! array_filter($v, 'is_array')) {
            $line = '['.implode(', ', array_map(fn ($x) => $this->value($x, 0), $v)).']';
            if (strlen($line) <= 100) {
                return $line;
            }
        }
        $pad = str_repeat('    ', $depth + 1);
        $out = "[\n";
        foreach ($v as $k => $item) {
            $out .= $pad.($list ? '' : var_export($k, true).' => ').$this->value($item, $depth + 1).",\n";
        }

        return $out.str_repeat('    ', $depth).']';
    }
}
