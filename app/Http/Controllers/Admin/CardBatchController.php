<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Models\Restaurant;
use App\Services\CardBatches;
use App\Support\CardCode;
use Illuminate\Http\Request;
use InvalidArgumentException;

class CardBatchController extends Controller
{
    /**
     * Cards only work on the server whose database holds them. Their URLs use the card domain
     * (production), so a batch made on staging would print as dead cards: refuse it.
     */
    public static function cardsWorkHere(Request $request): bool
    {
        return strcasecmp((string) parse_url(CardCode::baseUrl(), PHP_URL_HOST), $request->getHost()) === 0;
    }

    public function index(Request $request)
    {
        $batches = Card::query()
            ->whereNotNull('batch')
            ->selectRaw('batch, restaurant_id, count(*) as total, count(checked_at) as checked, min(created_at) as created')
            ->groupBy('batch', 'restaurant_id')
            ->orderByDesc('created')
            ->with('restaurant:id,name,slug')
            ->get();

        return view('admin.cards', [
            'batches' => $batches,
            'restaurants' => Restaurant::orderBy('name')->get(['id', 'name', 'slug']),
            'baseUrl' => CardCode::baseUrl(),
            'maxBatch' => (int) config('tapflower.max_batch'),
            'worksHere' => self::cardsWorkHere($request),
        ]);
    }

    public function store(Request $request, CardBatches $batches)
    {
        if (! self::cardsWorkHere($request)) {
            return back()->withErrors(['count' => 'Este servidor no es el de las tarjetas ('.CardCode::baseUrl().'): las tarjetas creadas aquí no funcionarían impresas. Cree el lote en producción.'])->withInput();
        }
        $data = $request->validate([
            'restaurant_id' => ['required', 'integer', 'exists:restaurants,id'],
            'count' => ['required', 'integer', 'min:1', 'max:'.(int) config('tapflower.max_batch')],
        ], [], ['restaurant_id' => 'restaurante', 'count' => 'cantidad']);

        try {
            $batch = $batches->create(Restaurant::findOrFail($data['restaurant_id']), (int) $data['count']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['count' => $e->getMessage()])->withInput();
        }

        return redirect()->route('admin.cards')->with('status', "Lote {$batch} creado con {$data['count']} tarjetas. Descargue el zip para la imprenta.");
    }

    public function download(string $batch, CardBatches $batches)
    {
        try {
            $zip = $batches->zip($batch);
        } catch (InvalidArgumentException) {
            abort(404);
        }

        return response()->download($zip, "tarjetas-{$batch}.zip", ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    public function sheet(string $batch, CardBatches $batches)
    {
        try {
            return response($batches->files($batch)['hoja-de-prueba.html']);
        } catch (InvalidArgumentException) {
            abort(404);
        }
    }
}
