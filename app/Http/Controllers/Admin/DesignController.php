<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Services\TapPage;
use App\Support\BrandImage;
use App\Support\Theme;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Diseño: the safe part of the tap-page design the owner may change themselves (photos, logo,
 * main colour from the designer's shades or a checked custom one, light/dark, edge style,
 * tagline), with a live preview and "restore the original design". Everything else in the
 * theme (palette, fonts, layout) is made by Marketing Sunflower at onboarding.
 */
class DesignController extends Controller
{
    public function show(Restaurant $restaurant)
    {
        $branding = (array) $restaurant->branding;

        return view('admin.design', [
            'restaurant' => $restaurant,
            'b' => $branding,
            'choices' => $this->choices($restaurant),
            'current' => $branding['colors']['sun'] ?? null,
            'mode' => Theme::mode($branding),
            'modes' => empty($branding['colors_dark']) ? ['light' => Theme::MODES['light']] : Theme::MODES,
            'edge' => Theme::edge($branding),
            'changed' => $restaurant->branding_original !== null && $restaurant->branding_original != $restaurant->branding,
        ]);
    }

    public function update(Request $request, Restaurant $restaurant)
    {
        $branding = (array) $restaurant->branding;
        $data = $request->validate([
            'color' => ['required', 'string', 'max:7'],
            'custom_color' => ['nullable', 'string', 'max:7'],
            'mode' => ['required', 'in:'.implode(',', array_keys(Theme::MODES))],
            'edge' => ['required', 'in:'.implode(',', array_keys(Theme::EDGES))],
            'hero_position' => ['nullable', 'in:'.implode(',', array_keys(Theme::POSITIONS))],
            'tagline' => ['nullable', 'string', 'max:60'],
        ], [], ['tagline' => 'frase']);

        $color = strtolower($data['color'] === 'custom' ? (string) ($data['custom_color'] ?? '') : $data['color']);
        if (! Theme::isHex($color)) {
            return back()->withErrors(['color' => 'Elija un color.'])->withInput();
        }
        // The main colour must stand out from the header background in every palette the page
        // uses (it's the menu button, the selected survey answer, the language toggle, the focus ring).
        if ($problem = $this->contrastProblem($color, $branding)) {
            return back()->withErrors(['color' => $problem])->withInput();
        }
        if ($data['mode'] !== 'light' && empty($branding['colors_dark'])) {
            return back()->withErrors(['mode' => 'Este diseño todavía no tiene versión oscura.'])->withInput();
        }

        foreach (['colors', 'colors_dark'] as $palette) {
            if (! empty($branding[$palette])) {
                $branding[$palette]['sun'] = $color;
                $branding[$palette]['sun-ink'] = Theme::inkFor($color);
            }
        }
        if (empty($branding['colors'])) {
            $branding['colors'] = ['sun' => $color, 'sun-ink' => Theme::inkFor($color)];
        }
        $branding['mode'] = $data['mode'];
        $branding['edge'] = $data['edge'];
        $branding['tagline'] = trim((string) ($data['tagline'] ?? '')) ?: null;
        if (! empty($data['hero_position'])) {
            $branding['hero_position'] = $data['hero_position'];
        }

        $restaurant->update(['branding' => $branding]);

        return back()->with('status', 'Diseño guardado.');
    }

    public function upload(Request $request, Restaurant $restaurant, string $kind)
    {
        $rules = ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:12288'];
        if ($kind === 'hero') {
            $rules[] = 'dimensions:min_width=600,min_height=400';
        }
        $request->validate(['image' => $rules], [
            'image.required' => 'Elija una imagen.',
            'image.mimes' => 'La imagen debe ser JPG, PNG o WebP.',
            'image.max' => 'La imagen pesa demasiado (máximo 12 MB).',
            'image.dimensions' => 'La foto es muy pequeña: use una de al menos 600 × 400 píxeles.',
        ]);

        try {
            $img = BrandImage::store($request->file('image'), $restaurant->slug, $kind);
        } catch (RuntimeException $e) {
            return back()->withErrors(['image' => $e->getMessage()]);
        }

        $branding = (array) $restaurant->branding;
        $key = $kind === 'hero' ? 'hero_image' : 'logo';
        BrandImage::forget($branding[$key] ?? null, $restaurant->slug, $this->originalFiles($restaurant));
        $branding[$key] = $img['url'];
        $branding[$kind === 'hero' ? 'hero_size' : 'logo_size'] = $img['size'];
        if ($kind === 'hero') {
            $branding['hero_position'] ??= '50% 40%';
        }
        $restaurant->update(['branding' => $branding]);

        return back()->with('status', $kind === 'hero' ? 'Foto actualizada.' : 'Logo actualizado.');
    }

    public function remove(Restaurant $restaurant, string $kind)
    {
        $branding = (array) $restaurant->branding;
        $key = $kind === 'hero' ? 'hero_image' : 'logo';
        BrandImage::forget($branding[$key] ?? null, $restaurant->slug, $this->originalFiles($restaurant));
        unset($branding[$key], $branding[$kind === 'hero' ? 'hero_size' : 'logo_size']);
        $restaurant->update(['branding' => $branding]);

        return back()->with('status', $kind === 'hero' ? 'Foto quitada.' : 'Logo quitado.');
    }

    public function restore(Restaurant $restaurant)
    {
        abort_unless($restaurant->branding_original, 404);
        $branding = (array) $restaurant->branding;
        foreach (['hero_image', 'logo'] as $key) {
            BrandImage::forget($branding[$key] ?? null, $restaurant->slug, $this->originalFiles($restaurant));
        }
        $restaurant->update(['branding' => $restaurant->branding_original]);

        return back()->with('status', 'Se restauró el diseño original.');
    }

    /** The tap page as diners see it, without recording anything (shown in a frame on Diseño). */
    public function preview(Request $request, Restaurant $restaurant, TapPage $page)
    {
        return $page->response($request, $restaurant, preview: true);
    }

    /**
     * Main-colour shades offered: the designer's list, else the original palette's accent tokens,
     * minus any that wouldn't stand out on this design's header.
     */
    private function choices(Restaurant $restaurant): array
    {
        $original = (array) ($restaurant->branding_original ?: $restaurant->branding);
        $list = $original['accent_choices'] ?? array_map(fn ($k) => $original['colors'][$k] ?? null, ['sun', 'fin', 'foam', 'accent']);
        $list = array_unique(array_map('strtolower', array_filter((array) $list, [Theme::class, 'isHex'])));
        $branding = (array) $restaurant->branding;

        return array_values(array_filter($list, fn ($c) => $this->contrastProblem($c, $branding) === null));
    }

    private function contrastProblem(string $color, array $branding): ?string
    {
        foreach (['colors', 'colors_dark'] as $palette) {
            $band = $branding[$palette]['band'] ?? null;
            if (Theme::isHex($band) && Theme::contrast($color, $band) < Theme::MIN_CONTRAST) {
                return 'Ese color casi no se distingue del fondo del encabezado'
                    .($palette === 'colors_dark' ? ' en modo oscuro' : '').'. Elija uno más claro o más brillante.';
            }
        }

        return null;
    }

    private function originalFiles(Restaurant $restaurant): array
    {
        $o = (array) $restaurant->branding_original;

        return array_values(array_filter([$o['hero_image'] ?? null, $o['logo'] ?? null]));
    }
}
