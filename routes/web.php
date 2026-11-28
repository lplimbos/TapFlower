<?php

use App\Models\Restaurant;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('placeholder', ['restaurant' => null]));

// Diner page placeholder; the real page arrives in a later work package.
Route::get('/{slug}', function (string $slug) {
    return view('placeholder', ['restaurant' => Restaurant::where('slug', $slug)->where('active', true)->firstOrFail()]);
})->where('slug', '[a-z0-9-]+');
