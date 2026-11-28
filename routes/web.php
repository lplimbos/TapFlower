<?php

use App\Http\Controllers\Admin\CardBatchController;
use App\Http\Controllers\Admin\CardCheckController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\TapController;
use App\Http\Middleware\AdminKey;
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

// Aviso de privacidad (ES/EN), linked from every tap page.
Route::view('/privacidad', 'privacy')->name('privacy');

// The restaurant's readable link, e.g. /tunaazul. Registered last so fixed paths win.
Route::get('/{slug}', [TapController::class, 'show'])->name('restaurant')->where('slug', '[a-z0-9-]+');
