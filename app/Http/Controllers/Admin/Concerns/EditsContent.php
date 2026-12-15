<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\Restaurant;
use App\Support\ContentIds;
use Illuminate\Support\Facades\DB;

/** Read-modify-write of restaurants.content under a row lock, for the Menú and Eventos screens. */
trait EditsContent
{
    /** The content with ids on every entry (saved once if ids were missing). */
    protected function content(Restaurant $restaurant): array
    {
        $content = (array) $restaurant->content;
        $withIds = (array) ContentIds::ensure($content);
        if ($withIds !== $content) {
            $restaurant->forceFill(['content' => $withIds])->saveQuietly();
        }

        return $withIds;
    }

    /**
     * Run $fn(array $content): array|string on the locked row and save what it returns. A string
     * return is an error message: nothing is saved. Marks the content as edited in the admin, so
     * `tap:import --update` won't overwrite it.
     */
    protected function mutate(Restaurant $restaurant, callable $fn): ?string
    {
        return DB::transaction(function () use ($restaurant, $fn) {
            $locked = Restaurant::whereKey($restaurant->id)->lockForUpdate()->firstOrFail();
            $result = $fn((array) ContentIds::ensure((array) $locked->content));
            if (is_string($result)) {
                return $result;
            }
            $locked->forceFill(['content' => $result, 'content_edited_at' => now()])->save();
            $restaurant->setRawAttributes($locked->getAttributes(), true);

            return null;
        });
    }

    /** ['es' => .., 'en' => ..] from two inputs; null when both are empty. */
    protected function pairFrom(?string $es, ?string $en): ?array
    {
        $es = trim((string) $es);
        $en = trim((string) $en);

        return $es === '' && $en === '' ? null : ['es' => $es, 'en' => $en];
    }

    /** Moves $list[$index] one place up or down; returns the list unchanged at the ends. */
    protected function moved(array $list, int $index, string $dir): array
    {
        $to = $dir === 'up' ? $index - 1 : $index + 1;
        if ($to < 0 || $to >= count($list)) {
            return $list;
        }
        [$list[$index], $list[$to]] = [$list[$to], $list[$index]];

        return array_values($list);
    }
}
