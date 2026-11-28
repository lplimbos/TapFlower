<?php

use App\Http\Controllers\Admin\CardBatchController;
use App\Http\Controllers\Admin\CardCheckController;
use App\Http\Controllers\CardController;
use App\Http\Middleware\AdminKey;
use App\Models\Restaurant;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('placeholder', ['restaurant' => null]));

// Admin (shared key until Phase 2 logins). Registered before /{slug} so "admin" never resolves as a slug.
Route::prefix('admin')->middleware(AdminKey::class)->group(function () {
    Route::get('/', fn () => redirect()->route('admin.cards'));
    Route::get('tarjetas', [CardBatchController::class, 'index'])->name('admin.cards');
    Route::post('tarjetas', [CardBatchController::class, 'store'])->name('admin.cards.store');
    Route::get('tarjetas/{batch}/zip', [CardBatchController::class, 'download'])->name('admin.cards.zip')->where('batch', '[a-z0-9-]+');
    Route::get('tarjetas/{batch}/hoja', [CardBatchController::class, 'sheet'])->name('admin.cards.sheet')->where('batch', '[a-z0-9-]+');
    Route::get('revisar', [CardCheckController::class, 'show'])->name('admin.check');
    Route::get('revisar/{code}', [CardCheckController::class, 'lookup'])->name('admin.check.lookup');
    Route::post('revisar/{code}', [CardCheckController::class, 'confirm'])->name('admin.check.confirm');
});

// A card: chip tap (?n), QR scan (?q) or typed link (no marker).
Route::get('/c/{code}', [CardController::class, 'show'])->name('card')->where('code', '[A-Za-z0-9]{1,12}');

// Diner page placeholder; the real page arrives with WP3.
Route::get('/{slug}', function (string $slug) {
    return view('placeholder', ['restaurant' => Restaurant::where('slug', $slug)->where('active', true)->firstOrFail()]);
})->where('slug', '[a-z0-9-]+');
