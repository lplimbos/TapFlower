<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use App\Services\TapPage;
use Illuminate\Http\Request;

/** /{slug}: the restaurant's one readable link (table tents, Instagram). Opens the default branch. */
class TapController extends Controller
{
    public function show(Request $request, string $slug, TapPage $page)
    {
        $restaurant = Restaurant::where('slug', $slug)->where('active', true)->firstOrFail();

        return $page->response($request, $restaurant);
    }
}
