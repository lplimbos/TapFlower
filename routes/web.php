<?php

use App\Http\Controllers\Admin\CardBatchController;
use App\Http\Controllers\Admin\CardCheckController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RestaurantController;
use App\Http\Controllers\Admin\SurveyAdminController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\TapController;
use App\Http\Middleware\AdminKey;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', fn () => view('placeholder', ['restaurant' => null]));

// Admin (shared key until Phase 2 logins). Registered before /{slug} so "admin" never resolves as a slug.
Route::prefix('admin')->middleware(AdminKey::class)->group(function () {
    Route::get('/', fn () => redirect()->route('admin.reports'));
    Route::get('tarjetas', [CardBatchController::class, 'index'])->name('admin.cards');
    Route::post('tarjetas', [CardBatchController::class, 'store'])->name('admin.cards.store');
    Route::get('tarjetas/{batch}/zip', [CardBatchController::class, 'download'])->name('admin.cards.zip')->where('batch', '[a-z0-9-]+');
    Route::get('tarjetas/{batch}/hoja', [CardBatchController::class, 'sheet'])->name('admin.cards.sheet')->where('batch', '[a-z0-9-]+');
    Route::get('revisar', [CardCheckController::class, 'show'])->name('admin.check');
    Route::get('revisar/{code}', [CardCheckController::class, 'lookup'])->name('admin.check.lookup');
    Route::post('revisar/{code}', [CardCheckController::class, 'confirm'])->name('admin.check.confirm');

    // Per restaurant: team, cards, messages. /admin/equipo etc. open the first restaurant.
    Route::prefix('r/{restaurant:slug}')->group(function () {
        Route::get('equipo', [TeamController::class, 'waiters'])->name('admin.team');
        Route::post('equipo', [TeamController::class, 'storeWaiter'])->name('admin.team.store');
        Route::post('equipo/{waiter}', [TeamController::class, 'updateWaiter'])->name('admin.team.update')->whereNumber('waiter');
        Route::get('tarjetas', [TeamController::class, 'cards'])->name('admin.rcards');
        Route::post('tarjetas/asignar', [TeamController::class, 'assign'])->name('admin.rcards.assign');
        Route::post('tarjetas/{code}/estado', [TeamController::class, 'status'])->name('admin.rcards.status')->where('code', '[A-Za-z0-9]{1,12}');
        Route::get('pagina', [RestaurantController::class, 'page'])->name('admin.page');
        Route::post('pagina', [RestaurantController::class, 'updatePage'])->name('admin.page.update');
        Route::get('sucursales', [RestaurantController::class, 'branches'])->name('admin.branches');
        Route::post('sucursales', [RestaurantController::class, 'storeBranch'])->name('admin.branches.store');
        Route::post('sucursales/{branch}', [RestaurantController::class, 'updateBranch'])->name('admin.branches.update')->whereNumber('branch');
        Route::get('encuesta', [SurveyAdminController::class, 'index'])->name('admin.survey');
        Route::post('encuesta/ajustes', [SurveyAdminController::class, 'settings'])->name('admin.survey.settings');
        Route::post('encuesta/preguntas', [SurveyAdminController::class, 'store'])->name('admin.survey.store');
        Route::post('encuesta/preguntas/{question}', [SurveyAdminController::class, 'update'])->name('admin.survey.update')->whereNumber('question');
        Route::get('mensajes', [MessageController::class, 'index'])->name('admin.messages');
        Route::post('mensajes/{message}', [MessageController::class, 'update'])->name('admin.messages.update')->whereNumber('message');
    });
    foreach (['equipo' => 'admin.team', 'mensajes' => 'admin.messages', 'pagina' => 'admin.page', 'sucursales' => 'admin.branches', 'encuesta' => 'admin.survey'] as $path => $name) {
        Route::get($path, fn () => redirect()->route($name, \App\Models\Restaurant::orderBy('name')->firstOrFail()));
    }

    Route::get('reportes', [ReportController::class, 'index'])->name('admin.reports');
    Route::post('reportes/{restaurant:slug}/destinatarios', [ReportController::class, 'recipients'])->name('admin.reports.recipients');
    Route::prefix('reportes/{restaurant:slug}/{week}')->where(['week' => '\d{4}-\d{2}-\d{2}'])->group(function () {
        Route::get('/', [ReportController::class, 'show'])->name('admin.reports.show');
        Route::post('generar', [ReportController::class, 'generate'])->name('admin.reports.generate');
        Route::post('enviar', [ReportController::class, 'send'])->name('admin.reports.send');
        Route::get('json', [ReportController::class, 'json'])->name('admin.reports.json');
        Route::get('csv', [ReportController::class, 'csv'])->name('admin.reports.csv');
    });
});

// Diner-facing routes: no session, no CSRF cookie. Diners only get the tf_lang cookie if they
// use the language toggle (see the aviso de privacidad). Survey posts are tied to the visit by
// the encrypted token in the page instead.
Route::withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])->group(function () {
    // A card: chip tap (?n), QR scan (?q) or typed link (no marker).
    Route::get('/c/{code}', [CardController::class, 'show'])->name('card')->where('code', '[A-Za-z0-9]{1,12}');

    Route::post('/s/answers', [SurveyController::class, 'answers'])->name('survey.answers');
    Route::post('/s/manager', [SurveyController::class, 'manager'])->name('survey.manager');
    Route::post('/s/event', [SurveyController::class, 'event'])->name('survey.event');

    // Aviso de privacidad (ES/EN), linked from every tap page.
    Route::view('/privacidad', 'privacy')->name('privacy');

    // The restaurant's readable link, e.g. /tunaazul. Registered last so fixed paths win.
    Route::get('/{slug}', [TapController::class, 'show'])->name('restaurant')->where('slug', '[a-z0-9-]+');
});
