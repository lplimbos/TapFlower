<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\EditsContent;
use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Support\BrandImage;
use App\Support\ContentIds;
use App\Support\RestaurantContent;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Admin → Menú (module "menu"): the menu on the tap page (sections and dishes in
 * restaurants.content.menu) or a link to an external menu (links.menu), whichever the restaurant
 * prefers. Owners and editors.
 */
class MenuController extends Controller
{
    use EditsContent;

    private const PHOTO_RULES = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:12288'];

    private const MESSAGES = [
        'photo.mimes' => 'La foto debe ser JPG, PNG o WebP.',
        'photo.max' => 'La foto pesa demasiado (máximo 12 MB).',
        'url' => 'El enlace debe empezar con https://',
    ];

    public function index(Restaurant $restaurant)
    {
        $content = $this->content($restaurant);

        return view('admin.menu', [
            'restaurant' => $restaurant,
            'mode' => RestaurantContent::menuMode($restaurant),
            'menuLink' => $restaurant->links['menu'] ?? '',
            'sections' => array_values(array_filter((array) ($content['menu'] ?? []), 'is_array')),
        ]);
    }

    /** Menu on the page or external link. */
    public function mode(Request $request, Restaurant $restaurant)
    {
        $data = $request->validate([
            'mode' => ['required', 'in:page,link'],
            // A web link, or a file kept in this restaurant's brand folder (e.g. a PDF at
            // /brand/{slug}/menu.pdf), which then works on any domain the app is served from.
            'menu' => ['nullable', 'string', 'max:500', 'required_if:mode,link', function (string $attribute, mixed $value, \Closure $fail) use ($restaurant) {
                $local = preg_match('#^/brand/'.preg_quote($restaurant->slug, '#').'/[A-Za-z0-9][A-Za-z0-9._-]*$#', (string) $value) === 1;
                $web = filter_var($value, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', (string) $value) === 1;
                if (! $local && ! $web) {
                    $fail('El enlace del menú debe ser https://… o un archivo en /brand/'.$restaurant->slug.'/.');
                }
            }],
        ], ['menu.required_if' => 'Escriba el enlace del menú externo.']);

        $error = $this->mutate($restaurant, function (array $content) use ($data) {
            $content['menu_mode'] = $data['mode'];

            return $content;
        });
        $links = (array) $restaurant->links;
        $links['menu'] = ($data['menu'] ?? null) ?: null;
        $restaurant->update(['links' => $links]);

        return back()->with('status', $error ?? ($data['mode'] === 'link'
            ? 'Listo: la página muestra el botón al menú externo.'
            : 'Listo: la página muestra el menú de abajo.'));
    }

    // ---- Sections -------------------------------------------------------------------------

    public function storeSection(Request $request, Restaurant $restaurant)
    {
        $data = $this->validateSection($request);
        $this->mutate($restaurant, function (array $content) use ($data) {
            $menu = (array) ($content['menu'] ?? []);
            $menu[] = [
                'id' => ContentIds::sectionId($data['title_es'], array_flip(array_column($menu, 'id'))),
                'title' => $this->pairFrom($data['title_es'], $data['title_en'] ?? null),
                'note' => $this->pairFrom($data['note_es'] ?? null, $data['note_en'] ?? null),
                'items' => [],
            ];
            $content['menu'] = $menu;

            return $content;
        });

        return back()->with('status', "Sección {$data['title_es']} agregada. Agregue sus platillos abajo.");
    }

    public function updateSection(Request $request, Restaurant $restaurant, string $section)
    {
        $data = $this->validateSection($request);
        $error = $this->mutate($restaurant, function (array $content) use ($data, $section, $request) {
            $i = $this->sectionIndex($content, $section);
            if ($i === null) {
                return 'Esa sección ya no existe.';
            }
            $content['menu'][$i]['title'] = $this->pairFrom($data['title_es'], $data['title_en'] ?? null);
            $content['menu'][$i]['note'] = $this->pairFrom($data['note_es'] ?? null, $data['note_en'] ?? null);
            $content['menu'][$i]['hidden'] = $request->boolean('hidden');

            return $content;
        });

        return $error ? back()->withErrors(['section' => $error]) : back()->with('status', "Sección {$data['title_es']}: guardada.");
    }

    public function moveSection(Request $request, Restaurant $restaurant, string $section)
    {
        $dir = $request->validate(['dir' => ['required', 'in:up,down']])['dir'];
        $this->mutate($restaurant, function (array $content) use ($section, $dir) {
            $i = $this->sectionIndex($content, $section);
            if ($i !== null) {
                $content['menu'] = $this->moved(array_values($content['menu']), $i, $dir);
            }

            return $content;
        });

        return back()->with('status', 'Orden guardado.');
    }

    public function destroySection(Restaurant $restaurant, string $section)
    {
        $photos = [];
        $error = $this->mutate($restaurant, function (array $content) use ($section, &$photos) {
            $i = $this->sectionIndex($content, $section);
            if ($i === null) {
                return 'Esa sección ya no existe.';
            }
            $photos = array_column((array) ($content['menu'][$i]['items'] ?? []), 'photo');
            array_splice($content['menu'], $i, 1);

            return $content;
        });
        foreach ($photos as $photo) {
            BrandImage::forget($photo, $restaurant->slug);
        }

        return $error ? back()->withErrors(['section' => $error]) : back()->with('status', 'Sección borrada.');
    }

    // ---- Dishes ---------------------------------------------------------------------------

    public function storeItem(Request $request, Restaurant $restaurant, string $section)
    {
        $data = $this->validateItem($request);
        [$photo, $photoError] = $this->upload($request, $restaurant);
        if ($photoError) {
            return back()->withErrors(['photo' => $photoError])->withInput();
        }
        $error = $this->mutate($restaurant, function (array $content) use ($data, $section, $photo, $request) {
            $i = $this->sectionIndex($content, $section);
            if ($i === null) {
                return 'Esa sección ya no existe.';
            }
            $content['menu'][$i]['items'][] = ['uid' => ContentIds::uid()] + $this->itemFields($data, $request) + ['photo' => $photo];

            return $content;
        });
        if ($error) {
            BrandImage::forget($photo, $restaurant->slug);

            return back()->withErrors(['item' => $error]);
        }

        return back()->with('status', "{$data['name_es']}: agregado al menú.");
    }

    public function updateItem(Request $request, Restaurant $restaurant, string $item)
    {
        $data = $this->validateItem($request) + $request->validate(['section' => ['nullable', 'string', 'max:40']]);
        [$photo, $photoError] = $this->upload($request, $restaurant);
        if ($photoError) {
            return back()->withErrors(['photo' => $photoError])->withInput();
        }
        $old = null;
        $error = $this->mutate($restaurant, function (array $content) use ($data, $item, $photo, $request, &$old) {
            [$i, $j] = $this->itemIndex($content, $item) ?? [null, null];
            if ($i === null) {
                return 'Ese platillo ya no existe.';
            }
            $current = $content['menu'][$i]['items'][$j];
            $fields = $this->itemFields($data, $request);
            $fields['photo'] = $current['photo'] ?? null;
            if ($photo !== null || $request->boolean('remove_photo')) {
                $old = $fields['photo'];
                $fields['photo'] = $photo;
            }
            $updated = array_merge($current, $fields);

            // Moved to another section: to the end of that one.
            $to = ($data['section'] ?? null) ? $this->sectionIndex($content, $data['section']) : $i;
            if ($to === null) {
                return 'Esa sección ya no existe.';
            }
            if ($to === $i) {
                $content['menu'][$i]['items'][$j] = $updated;
            } else {
                array_splice($content['menu'][$i]['items'], $j, 1);
                $content['menu'][$to]['items'][] = $updated;
            }

            return $content;
        });
        if ($error) {
            BrandImage::forget($photo, $restaurant->slug);

            return back()->withErrors(['item' => $error]);
        }
        BrandImage::forget($old, $restaurant->slug);

        return back()->with('status', "{$data['name_es']}: guardado.");
    }

    public function moveItem(Request $request, Restaurant $restaurant, string $item)
    {
        $dir = $request->validate(['dir' => ['required', 'in:up,down']])['dir'];
        $this->mutate($restaurant, function (array $content) use ($item, $dir) {
            [$i, $j] = $this->itemIndex($content, $item) ?? [null, null];
            if ($i !== null) {
                $content['menu'][$i]['items'] = $this->moved(array_values($content['menu'][$i]['items']), $j, $dir);
            }

            return $content;
        });

        return back()->with('status', 'Orden guardado.');
    }

    public function destroyItem(Restaurant $restaurant, string $item)
    {
        $photo = null;
        $error = $this->mutate($restaurant, function (array $content) use ($item, &$photo) {
            [$i, $j] = $this->itemIndex($content, $item) ?? [null, null];
            if ($i === null) {
                return 'Ese platillo ya no existe.';
            }
            $photo = $content['menu'][$i]['items'][$j]['photo'] ?? null;
            array_splice($content['menu'][$i]['items'], $j, 1);

            return $content;
        });
        BrandImage::forget($photo, $restaurant->slug);

        return $error ? back()->withErrors(['item' => $error]) : back()->with('status', 'Platillo borrado.');
    }

    // ---- Helpers --------------------------------------------------------------------------

    private function validateSection(Request $request): array
    {
        return $request->validate([
            'title_es' => ['required', 'string', 'max:60'],
            'title_en' => ['nullable', 'string', 'max:60'],
            'note_es' => ['nullable', 'string', 'max:200'],
            'note_en' => ['nullable', 'string', 'max:200'],
            'hidden' => ['nullable', 'boolean'],
        ], [], ['title_es' => 'nombre de la sección']);
    }

    private function validateItem(Request $request): array
    {
        return $request->validate([
            'name_es' => ['required', 'string', 'max:80'],
            'name_en' => ['nullable', 'string', 'max:80'],
            'desc_es' => ['nullable', 'string', 'max:400'],
            'desc_en' => ['nullable', 'string', 'max:400'],
            'price' => ['nullable', 'string', 'max:24'],
            'tag_es' => ['nullable', 'string', 'max:30'],
            'tag_en' => ['nullable', 'string', 'max:30'],
            'hidden' => ['nullable', 'boolean'],
            'sold_out' => ['nullable', 'boolean'],
            'remove_photo' => ['nullable', 'boolean'],
            'photo' => self::PHOTO_RULES,
        ], self::MESSAGES, ['name_es' => 'nombre del platillo', 'price' => 'precio']);
    }

    private function itemFields(array $data, Request $request): array
    {
        // "155", "$155" and "155.50" are stored as numbers ($155); anything else ("MP") as written.
        $price = trim((string) ($data['price'] ?? ''));
        $plain = ltrim(str_replace(',', '', $price), '$ ');

        return [
            'name' => $this->pairFrom($data['name_es'], $data['name_en'] ?? null),
            'desc' => $this->pairFrom($data['desc_es'] ?? null, $data['desc_en'] ?? null),
            'price' => $price === '' ? null : (preg_match('/^\d+(\.\d{1,2})?$/', $plain) ? $plain : $price),
            'tag' => $this->pairFrom($data['tag_es'] ?? null, $data['tag_en'] ?? null),
            'hidden' => $request->boolean('hidden'),
            'sold_out' => $request->boolean('sold_out'),
        ];
    }

    /** @return array{0: ?string, 1: ?string} the uploaded photo's URL (null without one), an error message */
    private function upload(Request $request, Restaurant $restaurant): array
    {
        if (! $request->hasFile('photo')) {
            return [null, null];
        }
        try {
            return [BrandImage::store($request->file('photo'), $restaurant->slug, 'dish')['url'], null];
        } catch (RuntimeException $e) {
            return [null, $e->getMessage() ?: 'No se pudo guardar la foto.'];
        }
    }

    private function sectionIndex(array $content, string $id): ?int
    {
        foreach (array_values((array) ($content['menu'] ?? [])) as $i => $section) {
            if (is_array($section) && ($section['id'] ?? null) === $id) {
                return $i;
            }
        }

        return null;
    }

    /** @return ?array{0: int, 1: int} section index, item index */
    private function itemIndex(array $content, string $uid): ?array
    {
        foreach (array_values((array) ($content['menu'] ?? [])) as $i => $section) {
            foreach (array_values((array) ($section['items'] ?? [])) as $j => $item) {
                if (is_array($item) && ($item['uid'] ?? null) === $uid) {
                    return [$i, $j];
                }
            }
        }

        return null;
    }
}
