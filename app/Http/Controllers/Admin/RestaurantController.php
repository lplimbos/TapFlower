<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Restaurant;
use App\Services\TapPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The restaurant's page content (Página) and its branches (Sucursales). */
class RestaurantController extends Controller
{
    public const SOCIAL = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'x' => 'X', 'whatsapp' => 'WhatsApp'];

    public const BLOCK_LABELS = ['menu' => 'Menú', 'events' => 'Eventos (p. ej. chef invitado)', 'survey' => 'Encuesta', 'reviews' => 'Reseñas + «Avisar al gerente»', 'branches' => 'Sucursales', 'wifi' => 'Wi-Fi'];

    /** Diner-page wording a restaurant may override (default wording in lang/{es,en}/tap.php). */
    public const TEXTS = [
        'menu_title' => 'Botón del menú', 'menu_sub' => 'Botón del menú (subtítulo)',
        'menu_heading' => 'Menú en la página (título)',
        'survey_title' => 'Encuesta (título)', 'survey_sub' => 'Encuesta (subtítulo)',
        'reviews_title' => 'Reseñas (título)', 'reviews_sub' => 'Reseñas (subtítulo)',
        'branches_title' => 'Sucursales (título)', 'branches_sub' => 'Sucursales (subtítulo)',
    ];

    public const REVIEW_SITES = ['google' => 'Google (enlace para dejar reseña)', 'tripadvisor' => 'Tripadvisor (enlace para dejar reseña)'];

    // ---- Página -----------------------------------------------------------------------

    public function page(Restaurant $restaurant)
    {
        $enabled = array_values(array_intersect($restaurant->enabled_blocks ?: TapPage::BLOCKS, TapPage::BLOCKS));

        return view('admin.restaurant.page', [
            'restaurant' => $restaurant,
            'blocks' => [...$enabled, ...array_diff(TapPage::BLOCKS, $enabled)],
            'enabled' => $enabled,
            'social' => collect((array) ($restaurant->links['social'] ?? []))->keyBy('id'),
            'wifi' => (array) ($restaurant->links['wifi'] ?? []),
        ]);
    }

    public function updatePage(Request $request, Restaurant $restaurant)
    {
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            // A web link, or a file kept with the page in this restaurant's brand folder (e.g. a PDF
            // menu at /brand/{slug}/menu.pdf), which then works on any domain the app is served from.
            'menu' => ['nullable', 'string', 'max:500', function (string $attribute, mixed $value, \Closure $fail) use ($restaurant) {
                $local = preg_match('#^/brand/'.preg_quote($restaurant->slug, '#').'/[A-Za-z0-9][A-Za-z0-9._-]*$#', (string) $value) === 1;
                $web = filter_var($value, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', (string) $value) === 1;
                if (! $local && ! $web) {
                    $fail('El menú debe ser un enlace https://… o un archivo en /brand/'.$restaurant->slug.'/.');
                }
            }],
            'alert_email' => ['nullable', 'string', 'max:500'],
            'blocks' => ['required', 'array', 'min:1'],
            'blocks.*' => ['string', 'in:'.implode(',', TapPage::BLOCKS)],
            'order' => ['nullable', 'array'],
            'order.*' => ['nullable', 'integer', 'min:0', 'max:99'],
            'wifi_enabled' => ['nullable', 'boolean'],
            'wifi_ssid' => ['nullable', 'string', 'max:64', 'required_if:wifi_enabled,1'],
            'wifi_password' => ['nullable', 'string', 'max:64'],
        ];
        foreach (array_keys(self::SOCIAL) as $id) {
            $rules["social.{$id}.url"] = ['nullable', 'url:http,https', 'max:500'];
            $rules["social.{$id}.handle"] = ['nullable', 'string', 'max:60'];
        }
        foreach (array_keys(self::TEXTS) as $key) {
            $rules["texts.{$key}.es"] = ['nullable', 'string', 'max:120'];
            $rules["texts.{$key}.en"] = ['nullable', 'string', 'max:120'];
        }
        $data = $request->validate($rules, [
            'url' => 'El campo :attribute debe ser un enlace que empiece con https://',
            'wifi_ssid.required_if' => 'Escriba el nombre de la red Wi-Fi o desactive el bloque.',
            'blocks.required' => 'Marque al menos un bloque para mostrar.',
        ], ['menu' => 'menú', 'name' => 'nombre']);

        $emails = $this->emails($data['alert_email'] ?? '');
        if ($emails === false) {
            return back()->withErrors(['alert_email' => 'Revise los correos de alertas (sepárelos con comas).'])->withInput();
        }

        // Blocks in the order given by the position fields; unchecked ones are left out.
        $order = (array) ($data['order'] ?? []);
        $blocks = collect((array) ($data['blocks'] ?? []))->unique()
            ->sortBy(fn ($b) => [(int) ($order[$b] ?? 99), array_search($b, TapPage::BLOCKS, true)])->values()->all();

        $social = [];
        foreach (array_keys(self::SOCIAL) as $id) {
            if ($url = $data['social'][$id]['url'] ?? null) {
                $social[] = ['id' => $id, 'url' => $url, 'handle' => trim((string) ($data['social'][$id]['handle'] ?? '')) ?: null];
            }
        }

        $texts = (array) $restaurant->texts;
        foreach (array_keys(self::TEXTS) as $key) {
            $es = trim((string) ($data['texts'][$key]['es'] ?? ''));
            $en = trim((string) ($data['texts'][$key]['en'] ?? ''));
            if ($es === '') {
                unset($texts[$key]);           // back to the default wording
            } else {
                $texts[$key] = ['es' => $es, 'en' => $en];
            }
        }

        $links = (array) $restaurant->links;
        $links['menu'] = $data['menu'] ?? null;
        $links['social'] = $social;
        $links['wifi'] = [
            'enabled' => $request->boolean('wifi_enabled'),
            'ssid' => trim((string) ($data['wifi_ssid'] ?? '')) ?: null,
            'password' => (string) ($data['wifi_password'] ?? '') ?: null,
        ];
        if ($links['wifi']['enabled'] && ! in_array('wifi', $blocks, true)) {
            $blocks[] = 'wifi';
        }

        $restaurant->update([
            'name' => trim($data['name']),
            'links' => $links,
            'texts' => $texts,
            'enabled_blocks' => $blocks,
            'alert_email' => $emails ?: null,
        ]);

        return back()->with('status', 'Página guardada. Los cambios ya se ven en /'.$restaurant->slug.'.');
    }

    // ---- Sucursales -------------------------------------------------------------------

    public function branches(Restaurant $restaurant)
    {
        return view('admin.restaurant.branches', [
            'restaurant' => $restaurant,
            'branches' => Branch::where('restaurant_id', $restaurant->id)->orderBy('position')->orderBy('id')->get(),
        ]);
    }

    public function storeBranch(Request $request, Restaurant $restaurant)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80']], [], ['name' => 'nombre']);
        $base = Str::slug($data['name']) ?: 'sucursal';
        $slug = $base;
        for ($i = 2; Branch::where('restaurant_id', $restaurant->id)->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }
        $first = ! Branch::where('restaurant_id', $restaurant->id)->exists();

        Branch::create([
            'restaurant_id' => $restaurant->id,
            'slug' => $slug,
            'name' => trim($data['name']),
            'is_default' => $first,
            'position' => (int) Branch::where('restaurant_id', $restaurant->id)->max('position') + 1,
            'links' => ['reviews' => [], 'directions' => null],
            'active' => true,
        ]);

        return back()->with('status', "Sucursal {$data['name']} agregada. Complete su dirección y enlaces abajo.");
    }

    public function updateBranch(Request $request, Restaurant $restaurant, Branch $branch)
    {
        abort_unless((int) $branch->restaurant_id === (int) $restaurant->id, 404);
        $rules = [
            'name' => ['required', 'string', 'max:80'],
            'address_es' => ['nullable', 'string', 'max:200'],
            'address_en' => ['nullable', 'string', 'max:200'],
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+() .-]*$/'],
            'directions' => ['nullable', 'url:http,https', 'max:500'],
            'position' => ['nullable', 'integer', 'min:0', 'max:99'],
            'is_default' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
        ];
        foreach (array_keys(self::REVIEW_SITES) as $site) {
            $rules["reviews.{$site}"] = ['nullable', 'url:http,https', 'max:500'];
        }
        $data = $request->validate($rules, [
            'url' => 'El campo :attribute debe ser un enlace que empiece con https://',
            'phone.regex' => 'El teléfono solo puede tener números, espacios y + ( ) - .',
        ], ['name' => 'nombre', 'directions' => 'cómo llegar', 'reviews.google' => 'Google', 'reviews.tripadvisor' => 'Tripadvisor', 'phone' => 'teléfono']);

        $default = $request->boolean('is_default');
        $active = $request->boolean('active');
        if ($branch->is_default && ! $default) {
            return back()->withErrors(['is_default' => 'Siempre debe haber una sucursal principal: marque otra como principal.']);
        }
        if (! $active && ($default || $branch->is_default)) {
            return back()->withErrors(['active' => 'La sucursal principal no se puede desactivar: marque otra como principal primero.']);
        }

        $phone = preg_replace('/[^0-9+]/', '', (string) ($data['phone'] ?? ''));
        $links = (array) $branch->links;
        $links['reviews'] = array_filter(array_map(fn ($u) => $u ?: null, (array) ($data['reviews'] ?? [])));
        $links['directions'] = $data['directions'] ?? null;

        DB::transaction(function () use ($restaurant, $branch, $data, $default, $active, $phone, $links) {
            if ($default) {
                Branch::where('restaurant_id', $restaurant->id)->whereKeyNot($branch->id)->update(['is_default' => false]);
            }
            $es = trim((string) ($data['address_es'] ?? ''));
            $en = trim((string) ($data['address_en'] ?? ''));
            $branch->update([
                'name' => trim($data['name']),
                'address' => $es === '' ? null : ['es' => $es, 'en' => $en],
                'phone' => $phone ?: null,
                'links' => $links,
                'position' => (int) ($data['position'] ?? $branch->position),
                'is_default' => $default,
                'active' => $active,
            ]);
        });

        return back()->with('status', "Sucursal {$branch->name}: guardada.");
    }

    /** Comma-separated emails → normalized string; '' when empty; false when one is invalid. */
    private function emails(string $value): string|false
    {
        $list = array_values(array_filter(array_map('trim', explode(',', $value))));
        foreach ($list as $email) {
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return false;
            }
        }

        return implode(', ', $list);
    }
}
