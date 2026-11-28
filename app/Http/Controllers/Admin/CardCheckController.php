<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Support\CardCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Card check before hand-over: the chip, the QR and the printed code must all be the same card.
 * The page reads the chip (Web NFC) and the QR (camera), and can write + lock the chip.
 */
class CardCheckController extends Controller
{
    public function show()
    {
        return view('admin.check', ['baseUrl' => CardCode::baseUrl()]);
    }

    public function lookup(string $code): JsonResponse
    {
        $card = $this->find($code);

        return response()->json($this->payload($card));
    }

    public function confirm(Request $request, string $code): JsonResponse
    {
        $card = $this->find($code);
        $data = $request->validate([
            'chip_url' => ['required', 'string', 'max:255'],
            'qr_url' => ['required', 'string', 'max:255'],
            'printed_ok' => ['accepted'],
        ]);

        $problems = [];
        if ($data['chip_url'] !== CardCode::nfcUrl($card->code)) {
            $problems[] = 'El chip no tiene la URL de esta tarjeta.';
        }
        if ($data['qr_url'] !== CardCode::qrUrl($card->code)) {
            $problems[] = 'El QR no es el de esta tarjeta.';
        }
        if (! $card->isLive()) {
            $problems[] = 'La tarjeta no está activa en un restaurante.';
        }
        if ($problems) {
            return response()->json(['ok' => false, 'problems' => $problems] + $this->payload($card), 422);
        }

        $card->forceFill(['checked_at' => now()])->save();

        return response()->json(['ok' => true] + $this->payload($card->fresh()));
    }

    private function find(string $code): Card
    {
        $code = CardCode::normalize($code) ?? abort(404);

        return Card::with(['restaurant:id,name,slug', 'waiter:id,name'])->where('code', $code)->firstOrFail();
    }

    private function payload(Card $card): array
    {
        return [
            'code' => $card->code,
            'batch' => $card->batch,
            'status' => $card->status,
            'live' => $card->isLive(),
            'restaurant' => $card->restaurant?->name,
            'waiter' => $card->waiter?->name,
            'checked_at' => $card->checked_at?->timezone('America/Mexico_City')->format('d/m/Y H:i'),
            'nfc_url' => CardCode::nfcUrl($card->code),
            'qr_url' => CardCode::qrUrl($card->code),
        ];
    }
}
