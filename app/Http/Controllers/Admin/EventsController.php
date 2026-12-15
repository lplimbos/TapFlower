<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\EditsContent;
use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Support\BrandImage;
use App\Support\ContentIds;
use App\Support\Theme;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Admin → Eventos (module "events"): a recurring series on the tap page (restaurants.content.events,
 * see App\Support\RestaurantContent::series): its heading, and one entry per date. The page shows the
 * next date and keeps the earlier ones as a collection. Owners and editors.
 *
 * Field names follow the first series (Santa Hamburguesa's Santo Palomazo): an entry's title is
 * stored as 'burger' and its guest as 'chef'.
 */
class EventsController extends Controller
{
    use EditsContent;

    public function index(Restaurant $restaurant)
    {
        $content = $this->content($restaurant);
        $series = (array) ($content['events'] ?? []);
        $editions = array_values(array_filter((array) ($series['editions'] ?? []), 'is_array'));
        usort($editions, fn ($a, $b) => strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? '')));

        return view('admin.events', [
            'restaurant' => $restaurant,
            'series' => $series,
            'editions' => $editions,
            'today' => now($restaurant->timezone ?: config('app.timezone'))->toDateString(),
        ]);
    }

    public function settings(Request $request, Restaurant $restaurant)
    {
        $data = $request->validate([
            'title_es' => ['required', 'string', 'max:60'],
            'title_en' => ['nullable', 'string', 'max:60'],
            'kicker_es' => ['nullable', 'string', 'max:60'],
            'kicker_en' => ['nullable', 'string', 'max:60'],
            'intro_es' => ['nullable', 'string', 'max:300'],
            'intro_en' => ['nullable', 'string', 'max:300'],
            'time' => ['nullable', 'date_format:H:i'],
            'sample' => ['nullable', 'boolean'],
        ], ['time.date_format' => 'Escriba la hora como 19:30.'], ['title_es' => 'nombre de los eventos']);

        $this->mutate($restaurant, function (array $content) use ($data, $request) {
            $series = (array) ($content['events'] ?? []);
            $series['title'] = $this->pairFrom($data['title_es'], $data['title_en'] ?? null);
            $series['kicker'] = $this->pairFrom($data['kicker_es'] ?? null, $data['kicker_en'] ?? null);
            $series['intro'] = $this->pairFrom($data['intro_es'] ?? null, $data['intro_en'] ?? null);
            $series['time'] = $data['time'] ?? null;
            $series['sample'] = $request->boolean('sample');
            $series['editions'] ??= [];
            $content['events'] = $series;

            return $content;
        });

        return back()->with('status', 'Eventos: guardado.');
    }

    public function store(Request $request, Restaurant $restaurant)
    {
        $data = $this->validateEdition($request);
        [$photo, $photoError] = $this->upload($request, $restaurant);
        if ($photoError) {
            return back()->withErrors(['photo' => $photoError])->withInput();
        }
        $error = $this->mutate($restaurant, function (array $content) use ($data, $photo) {
            if (! is_array($content['events'] ?? null) || empty($content['events']['title'])) {
                return 'Primero ponga el nombre de los eventos (arriba).';
            }
            $content['events']['editions'][] = ['uid' => ContentIds::uid()] + $this->editionFields($data) + ['photo' => $photo];

            return $content;
        });
        if ($error) {
            BrandImage::forget($photo, $restaurant->slug);

            return back()->withErrors(['edition' => $error])->withInput();
        }

        return back()->with('status', "Evento del {$data['date']} agregado.");
    }

    public function update(Request $request, Restaurant $restaurant, string $edition)
    {
        $data = $this->validateEdition($request);
        [$photo, $photoError] = $this->upload($request, $restaurant);
        if ($photoError) {
            return back()->withErrors(['photo' => $photoError])->withInput();
        }
        $old = null;
        $error = $this->mutate($restaurant, function (array $content) use ($data, $edition, $photo, $request, &$old) {
            $k = $this->editionIndex($content, $edition);
            if ($k === null) {
                return 'Ese evento ya no existe.';
            }
            $current = $content['events']['editions'][$k];
            $fields = $this->editionFields($data);
            $fields['photo'] = $current['photo'] ?? null;
            if ($photo !== null || $request->boolean('remove_photo')) {
                $old = $fields['photo'];
                $fields['photo'] = $photo;
            }
            $content['events']['editions'][$k] = array_merge($current, $fields);

            return $content;
        });
        if ($error) {
            BrandImage::forget($photo, $restaurant->slug);

            return back()->withErrors(['edition' => $error]);
        }
        BrandImage::forget($old, $restaurant->slug);

        return back()->with('status', "Evento del {$data['date']}: guardado.");
    }

    public function destroy(Restaurant $restaurant, string $edition)
    {
        $photo = null;
        $error = $this->mutate($restaurant, function (array $content) use ($edition, &$photo) {
            $k = $this->editionIndex($content, $edition);
            if ($k === null) {
                return 'Ese evento ya no existe.';
            }
            $photo = $content['events']['editions'][$k]['photo'] ?? null;
            array_splice($content['events']['editions'], $k, 1);

            return $content;
        });
        BrandImage::forget($photo, $restaurant->slug);

        return $error ? back()->withErrors(['edition' => $error]) : back()->with('status', 'Evento borrado.');
    }

    private function validateEdition(Request $request): array
    {
        return $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'title_es' => ['required', 'string', 'max:80'],
            'title_en' => ['nullable', 'string', 'max:80'],
            'no' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'guest' => ['nullable', 'string', 'max:80'],
            'guest_url' => ['nullable', 'url:https', 'max:500'],
            'guest_note_es' => ['nullable', 'string', 'max:120'],
            'guest_note_en' => ['nullable', 'string', 'max:120'],
            'desc_es' => ['nullable', 'string', 'max:500'],
            'desc_en' => ['nullable', 'string', 'max:500'],
            'tags_es' => ['nullable', 'string', 'max:200'],
            'tags_en' => ['nullable', 'string', 'max:200'],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'remove_photo' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:12288'],
        ], [
            'date.date_format' => 'Elija la fecha del evento.',
            'guest_url.url' => 'El enlace del invitado debe empezar con https://',
            'color.regex' => 'El color debe ser como #d91f2b.',
            'photo.mimes' => 'La foto debe ser JPG, PNG o WebP.',
            'photo.max' => 'La foto pesa demasiado (máximo 12 MB).',
        ], ['title_es' => 'título del evento', 'date' => 'fecha']);
    }

    private function editionFields(array $data): array
    {
        // Tags: comma-separated; the English list pairs with the Spanish one by position.
        $es = array_values(array_filter(array_map('trim', explode(',', (string) ($data['tags_es'] ?? '')))));
        $en = array_values(array_filter(array_map('trim', explode(',', (string) ($data['tags_en'] ?? '')))));
        $tags = [];
        foreach (array_slice($es, 0, 6) as $i => $tag) {
            $tags[] = ['es' => mb_substr($tag, 0, 30), 'en' => mb_substr($en[$i] ?? $tag, 0, 30)];
        }
        $guest = trim((string) ($data['guest'] ?? ''));

        return [
            'no' => isset($data['no']) ? (int) $data['no'] : null,
            'date' => $data['date'],
            'burger' => $this->pairFrom($data['title_es'], $data['title_en'] ?? null),
            'chef' => $guest === '' ? null : $guest,
            'chef_url' => ($data['guest_url'] ?? null) ?: null,
            'chef_note' => $this->pairFrom($data['guest_note_es'] ?? null, $data['guest_note_en'] ?? null),
            'desc' => $this->pairFrom($data['desc_es'] ?? null, $data['desc_en'] ?? null),
            'tags' => $tags,
            'color' => Theme::isHex($data['color'] ?? null) ? $data['color'] : null,
        ];
    }

    /** @return array{0: ?string, 1: ?string} the uploaded photo's URL (null without one), an error message */
    private function upload(Request $request, Restaurant $restaurant): array
    {
        if (! $request->hasFile('photo')) {
            return [null, null];
        }
        try {
            return [BrandImage::store($request->file('photo'), $restaurant->slug, 'event')['url'], null];
        } catch (RuntimeException $e) {
            return [null, $e->getMessage() ?: 'No se pudo guardar la foto.'];
        }
    }

    private function editionIndex(array $content, string $uid): ?int
    {
        foreach (array_values((array) ($content['events']['editions'] ?? [])) as $k => $e) {
            if (is_array($e) && ($e['uid'] ?? null) === $uid) {
                return $k;
            }
        }

        return null;
    }
}
