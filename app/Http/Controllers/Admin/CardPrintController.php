<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Models\Restaurant;
use App\Services\CardArt;
use App\Support\CardCode;
use App\Support\CardTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * "Imprimir tarjetas" (Marketing Sunflower only): the restaurant's card design, the print-ready
 * PDF with each waiter's name, QR and code, and the same cards as an editable PowerPoint file.
 */
class CardPrintController extends Controller
{
    /** Most cards in one PDF or PowerPoint file: each back is drawn separately, within one web request. */
    public const MAX_PER_PDF = 100;

    /** 85.6 mm at 600 dpi is about 2020 px. */
    private const MAX_ART_WIDTH = 2100;

    public function show(Request $request, Restaurant $restaurant)
    {
        $cards = Card::where('restaurant_id', $restaurant->id)->where('status', 'active')->whereNotNull('waiter_id')
            ->with(['waiter', 'branch'])->get()
            ->sortBy(fn ($c) => ($c->branch?->name ?? '').'|'.$c->waiter->name)->values();

        $template = CardTemplate::for($restaurant);

        return view('admin.print', [
            'restaurant' => $restaurant,
            'template' => $template,
            'size' => $template ? $this->mm($template->widthMm()).' × '.$this->mm($template->heightMm()) : '',
            'cut' => $template?->cropMm() ?? 0,
            'mm' => fn (float $v) => $this->mm($v),
            'fonts' => $template ? collect(['name', 'code'])->map(fn ($k) => preg_replace('/ SemiBold$/', '', CardTemplate::font($template->fields[$k]['font'])['family']))
                ->unique()->join(' y ') : '',
            'customised' => $restaurant->card_template !== null,
            'hasBuiltIn' => CardTemplate::hasBuiltIn($restaurant),
            'cards' => $cards,
            'worksHere' => CardBatchController::cardsWorkHere($request),
            'baseUrl' => CardCode::baseUrl(),
        ]);
    }

    public function pdf(Request $request, Restaurant $restaurant, CardArt $art)
    {
        return $this->download($request, $restaurant, fn ($template, $cards) => $art->pdf($template, $cards), 'pdf', 'application/pdf');
    }

    /** The same cards as the PDF, as an editable PowerPoint file (one slide per side). */
    public function pptx(Request $request, Restaurant $restaurant, CardArt $art)
    {
        return $this->download($request, $restaurant, fn ($template, $cards) => $art->pptx($template, $cards), 'pptx',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation');
    }

    private function download(Request $request, Restaurant $restaurant, callable $make, string $ext, string $type)
    {
        $data = $request->validate([
            'codes' => ['required', 'array', 'max:'.self::MAX_PER_PDF],
            'codes.*' => ['string', 'max:12'],
        ], ['codes.required' => 'Elija al menos una tarjeta.'], ['codes' => 'tarjetas']);

        $template = CardTemplate::for($restaurant);
        abort_unless($template, 404);

        $wanted = array_values(array_unique(array_map('strtoupper', $data['codes'])));
        $found = Card::where('restaurant_id', $restaurant->id)->where('status', 'active')->whereNotNull('waiter_id')
            ->whereIn('code', $wanted)->with('waiter')->get()->keyBy('code');
        if ($found->count() !== count($wanted)) {
            return back()->withErrors(['codes' => 'Solo se pueden imprimir tarjetas activas con mesero de este restaurante.']);
        }

        set_time_limit(180);
        $file = $make($template, collect($wanted)->map(fn ($code) => $found[$code]));
        $name = count($wanted) === 1
            ? 'tarjeta-'.$restaurant->slug.'-'.Str::slug($found[$wanted[0]]->waiter->name).'-'.$wanted[0]
            : 'tarjetas-'.$restaurant->slug.'-'.count($wanted);

        return response($file, 200, [
            'Content-Type' => $type,
            'Content-Disposition' => "attachment; filename=\"{$name}.{$ext}\"",
        ]);
    }

    /** Screen-sized picture: "frente", "reverso" (with a card's data, or an example) or "arte" (blank back). */
    public function preview(Request $request, Restaurant $restaurant, string $side, CardArt $art)
    {
        $template = CardTemplate::for($restaurant);
        abort_unless($template, 404);

        if ($side === 'reverso') {
            $card = Card::where('restaurant_id', $restaurant->id)->whereNotNull('waiter_id')
                ->where('code', (string) $request->query('code'))->with('waiter')->first();
            $img = $art->back($template, $card?->waiter->name ?? 'Nombre', $card?->code ?? 'ABC234');
        } else {
            $img = $side === 'frente' ? $art->front($template) : $art->art($template);
        }

        return response($art->jpeg($img, 600), 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store']);
    }

    /** New designer art: front and back as JPG or PNG, ideally in the card's proportions (85.6 × 54 mm). */
    public function upload(Request $request, Restaurant $restaurant)
    {
        $file = ['required', 'file', 'mimes:jpg,jpeg,png', 'max:15360', 'dimensions:min_width=500,max_width=6000,max_height=9000'];
        $data = $request->validate([
            'front' => $file,
            'back' => $file,
        ], ['dimensions' => 'La imagen de :attribute debe medir entre 500 y 6000 píxeles de ancho.'], ['front' => 'frente', 'back' => 'reverso']);

        [$fw, $fh] = getimagesize($data['front']->getRealPath());
        [$bw, $bh] = getimagesize($data['back']->getRealPath());
        if (abs($fh / $fw - $bh / $bw) > 0.02) {
            return back()->withErrors(['back' => 'El frente y el reverso deben tener las mismas proporciones.']);
        }

        $old = $restaurant->card_template ?? [];
        $paths = [];
        foreach (['front', 'back'] as $side) {
            $paths[$side] = "cards/{$restaurant->slug}/{$side}-".Str::lower(Str::random(10)).'.jpg';
            Storage::disk('local')->put($paths[$side], $this->normalise($data[$side]->getRealPath()));
        }

        // Keep the field positions if there were some: a corrected export of the same design is common.
        $fields = CardTemplate::for($restaurant)?->fields ?? CardTemplate::DEFAULT_FIELDS;
        $restaurant->update(['card_template' => $paths + ['fields' => $fields]]);
        Storage::disk('local')->delete(array_filter([$old['front'] ?? null, $old['back'] ?? null]));

        $cut = CardTemplate::for($restaurant->refresh())->cropMm();
        $status = 'Diseño subido. Ahora arrastre el nombre, el QR y el código a su lugar y guarde.'
            .($cut >= 0.5 ? " La imagen no tiene la proporción de la tarjeta: se recortan {$this->mm($cut)} mm en dos lados." : '');

        return redirect()->route('admin.print', $restaurant)->with('status', $status);
    }

    public function layout(Request $request, Restaurant $restaurant)
    {
        abort_unless(CardTemplate::for($restaurant), 404);

        $rules = [];
        foreach (['name', 'qr', 'code'] as $field) {
            $rules["fields.{$field}.x"] = ['required', 'numeric', 'between:0,1'];
            $rules["fields.{$field}.y"] = ['required', 'numeric', 'between:0,1'];
            $rules["fields.{$field}.w"] = ['required', 'numeric', 'between:0.05,1'];
            if ($field !== 'qr') {
                $rules["fields.{$field}.h"] = ['required', 'numeric', 'between:0.01,0.3'];
                $rules["fields.{$field}.font"] = ['required', Rule::in(array_keys(CardTemplate::FONTS))];
                $rules["fields.{$field}.color"] = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
                $rules["fields.{$field}.align"] = ['required', Rule::in(['left', 'center'])];
            }
        }
        $fields = $request->validate($rules)['fields'];
        foreach ($fields as &$f) {
            foreach (['x', 'y', 'w', 'h'] as $k) {
                if (isset($f[$k])) {
                    $f[$k] = round((float) $f[$k], 4);
                }
            }
        }
        unset($f);

        $restaurant->update(['card_template' => ['fields' => $fields] + ($restaurant->card_template ?? [])]);

        return redirect()->route('admin.print', $restaurant)->with('status', 'Posiciones guardadas.');
    }

    /** Drop the uploaded art and positions: back to the built-in design, if there is one. */
    public function reset(Restaurant $restaurant)
    {
        $old = $restaurant->card_template ?? [];
        $restaurant->update(['card_template' => null]);
        Storage::disk('local')->delete(array_filter([$old['front'] ?? null, $old['back'] ?? null]));

        return redirect()->route('admin.print', $restaurant)->with('status', 'Diseño de tarjeta restaurado.');
    }

    private function mm(float $mm): string
    {
        return rtrim(rtrim(number_format($mm, 1), '0'), '.');
    }

    /** Re-encode as an RGB JPEG at print size (transparent areas become white). */
    private function normalise(string $path): string
    {
        @ini_set('memory_limit', '512M');
        $src = imagecreatefromstring((string) file_get_contents($path));
        $scale = min(1, self::MAX_ART_WIDTH / imagesx($src));
        [$w, $h] = [(int) round(imagesx($src) * $scale), (int) round(imagesy($src) * $scale)];

        $dst = imagecreatetruecolor($w, $h);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, imagesx($src), imagesy($src));

        ob_start();
        imagejpeg($dst, null, 95);

        return (string) ob_get_clean();
    }
}
