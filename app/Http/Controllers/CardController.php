<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Support\CardCode;
use Illuminate\Http\Request;

/** /c/{code}: what a chip tap or QR scan opens. */
class CardController extends Controller
{
    public function show(Request $request, string $code)
    {
        $normalized = CardCode::normalize($code);
        $card = $normalized ? Card::with('restaurant')->where('code', $normalized)->first() : null;

        if (! $card || ! $card->isLive() || ! $card->restaurant->active) {
            return response()->view('card-fallback', [], 404);
        }

        // Typed in lowercase: send to the canonical URL, keeping the marker.
        if ($normalized !== $code) {
            return redirect()->to('/c/'.$normalized.($request->getQueryString() ? '?'.$request->getQueryString() : ''), 301);
        }

        $source = CardCode::sourceFromQuery($request->query->all());

        // The real tap page and event tracking arrive with WP3/WP5.
        return view('placeholder', ['restaurant' => $card->restaurant, 'source' => $source]);
    }
}
