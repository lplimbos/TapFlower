<?php

use App\Http\Controllers\Admin\CardBatchController;
use App\Http\Controllers\Admin\CardCheckController;
use App\Http\Controllers\Admin\CardPrintController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DesignController;
use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\EventsController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\ModulesController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RestaurantController;
use App\Http\Controllers\Admin\WifiController;
use App\Http\Controllers\Admin\RestaurantsController;
use App\Http\Controllers\Admin\SurveyAdminController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\TapController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Middleware\AdminKey;
use App\Http\Middleware\SecurityHeaders;
use App\Support\BrandAsset;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', fn () => view('placeholder', ['restaurant' => null]));

// robots.txt: production may be crawled except /staging/ (a symlink to staging's public/, kept so
// tap-staging's document root resolves); tap pages still send noindex themselves. Every other
// environment (staging) blocks all crawlers, including its static files such as /brand/*/menu.html.
Route::get('/robots.txt', fn () => response(
    app()->environment('production') ? "User-agent: *\nDisallow: /staging/\n" : "User-agent: *\nDisallow: /\n",
    200, ['Content-Type' => 'text/plain; charset=UTF-8'],
));

// Sign-in (see App\Services\SignIn): email + password, then a code by email on new devices.
// /entrar/{token} is a one-time link to create or reset the password (form only on GET).
Route::prefix('entrar')->middleware(SecurityHeaders::class)->group(function () {
    Route::get('/', [LoginController::class, 'show'])->name('login');
    Route::post('/', [LoginController::class, 'login'])->middleware('throttle:30,1');
    Route::get('codigo', [LoginController::class, 'codeForm'])->name('login.code');
    Route::post('codigo', [LoginController::class, 'verifyCode'])->middleware('throttle:30,1');
    Route::post('codigo/reenviar', [LoginController::class, 'resendCode'])->name('login.resend')->middleware('throttle:6,1');
    Route::get('olvide', [LoginController::class, 'forgotForm'])->name('login.forgot');
    Route::post('olvide', [LoginController::class, 'forgot'])->middleware('throttle:10,1');
    Route::get('{token}', [LoginController::class, 'passwordForm'])->name('login.link')
        ->where('token', '[A-Za-z0-9]{32,64}')->middleware(['throttle:20,1', SecurityHeaders::class.':no-referrer']);
    Route::post('{token}', [LoginController::class, 'setPassword'])
        ->where('token', '[A-Za-z0-9]{32,64}')->middleware(['throttle:10,1', SecurityHeaders::class.':no-referrer']);
});
Route::post('/salir', [LoginController::class, 'logout'])->name('logout');

// Admin. Registered before /{slug} so "admin" never resolves as a slug. AdminKey signs in;
// restaurant.access checks the user's role for the {restaurant} in the URL (404 otherwise).
Route::prefix('admin')->middleware([SecurityHeaders::class, AdminKey::class])->group(function () {
    Route::get('/', [DashboardController::class, 'home'])->name('admin.home');
    Route::post('salir', [LoginController::class, 'logout'])->name('admin.logout');
    Route::get('cuenta', [AccountController::class, 'show'])->name('admin.account');
    Route::post('cuenta/contrasena', [AccountController::class, 'password'])->name('admin.account.password');
    Route::post('cuenta/sesiones', [AccountController::class, 'sessions'])->name('admin.account.sessions');

    // Marketing Sunflower only: restaurants, card batches, card check, users.
    Route::middleware('restaurant.access:admin')->group(function () {
        Route::get('restaurantes', [RestaurantsController::class, 'index'])->name('admin.restaurants');
        Route::post('restaurantes', [RestaurantsController::class, 'store'])->name('admin.restaurants.store');
        Route::get('tarjetas', [CardBatchController::class, 'index'])->name('admin.cards');
        Route::post('tarjetas', [CardBatchController::class, 'store'])->name('admin.cards.store');
        Route::get('tarjetas/{batch}/zip', [CardBatchController::class, 'download'])->name('admin.cards.zip')->where('batch', '[a-z0-9-]+');
        Route::get('tarjetas/{batch}/hoja', [CardBatchController::class, 'sheet'])->name('admin.cards.sheet')->where('batch', '[a-z0-9-]+');
        Route::get('revisar', [CardCheckController::class, 'show'])->name('admin.check');
        Route::get('revisar/{code}', [CardCheckController::class, 'lookup'])->name('admin.check.lookup');
        Route::post('revisar/{code}', [CardCheckController::class, 'confirm'])->name('admin.check.confirm');
        Route::get('usuarios', [UserController::class, 'index'])->name('admin.users');
        Route::post('usuarios', [UserController::class, 'store'])->name('admin.users.store');
        Route::post('usuarios/{user}', [UserController::class, 'update'])->name('admin.users.update')->whereNumber('user');
        Route::post('usuarios/{user}/acceso', [UserController::class, 'access'])->name('admin.users.access')->whereNumber('user');
        Route::post('usuarios/{user}/enlace', [UserController::class, 'link'])->name('admin.users.link')->whereNumber('user');
        Route::post('usuarios/{user}/sesiones', [UserController::class, 'sessions'])->name('admin.users.sessions')->whereNumber('user');
        Route::get('modulos', [ModulesController::class, 'index'])->name('admin.modules');
        Route::post('modulos/{restaurant:slug}', [ModulesController::class, 'update'])->name('admin.modules.update');
    });

    // Per restaurant. manage = owner + manager; content = owner.
    Route::prefix('r/{restaurant:slug}')->group(function () {
        // Printing cards is a Marketing Sunflower service.
        Route::middleware('restaurant.access:admin')->prefix('imprimir')->group(function () {
            Route::get('/', [CardPrintController::class, 'show'])->name('admin.print');
            Route::get('pdf', [CardPrintController::class, 'pdf'])->name('admin.print.pdf');
            Route::get('pptx', [CardPrintController::class, 'pptx'])->name('admin.print.pptx');
            Route::get('vista/{side}', [CardPrintController::class, 'preview'])->name('admin.print.preview')->whereIn('side', ['frente', 'reverso', 'arte']);
            Route::post('arte', [CardPrintController::class, 'upload'])->name('admin.print.upload');
            Route::post('posiciones', [CardPrintController::class, 'layout'])->name('admin.print.layout');
            Route::post('restaurar', [CardPrintController::class, 'reset'])->name('admin.print.reset');
        });
        // Handing out and disabling cards is a Marketing Sunflower service; owners see their waiters' codes.
        Route::middleware('restaurant.access:admin')->group(function () {
            Route::get('tarjetas', [TeamController::class, 'cards'])->name('admin.rcards');
            Route::post('tarjetas/asignar', [TeamController::class, 'assign'])->name('admin.rcards.assign');
            Route::post('tarjetas/{code}/estado', [TeamController::class, 'status'])->name('admin.rcards.status')->where('code', '[A-Za-z0-9]{1,12}');
        });
        Route::middleware('restaurant.access:manage')->group(function () {
            Route::get('/', [DashboardController::class, 'show'])->name('admin.dashboard');
            Route::middleware('module:waiters')->group(function () {
                Route::get('equipo', [TeamController::class, 'waiters'])->name('admin.team');
                Route::post('equipo', [TeamController::class, 'storeWaiter'])->name('admin.team.store');
                Route::post('equipo/{waiter}', [TeamController::class, 'updateWaiter'])->name('admin.team.update')->whereNumber('waiter');
            });
            Route::get('mensajes', [MessageController::class, 'index'])->name('admin.messages');
            Route::post('mensajes/{message}', [MessageController::class, 'update'])->name('admin.messages.update')->whereNumber('message');
        });
        Route::middleware('restaurant.access:content')->group(function () {
            Route::get('pagina', [RestaurantController::class, 'page'])->name('admin.page');
            Route::post('pagina', [RestaurantController::class, 'updatePage'])->name('admin.page.update');
            Route::get('sucursales', [RestaurantController::class, 'branches'])->name('admin.branches');
            Route::post('sucursales', [RestaurantController::class, 'storeBranch'])->name('admin.branches.store');
            Route::post('sucursales/{branch}', [RestaurantController::class, 'updateBranch'])->name('admin.branches.update')->whereNumber('branch');
            Route::middleware('module:survey')->group(function () {
                Route::get('encuesta', [SurveyAdminController::class, 'index'])->name('admin.survey');
                Route::post('encuesta/ajustes', [SurveyAdminController::class, 'settings'])->name('admin.survey.settings');
                Route::post('encuesta/preguntas', [SurveyAdminController::class, 'store'])->name('admin.survey.store');
                Route::post('encuesta/preguntas/{question}', [SurveyAdminController::class, 'update'])->name('admin.survey.update')->whereNumber('question');
            });
            Route::middleware('module:wifi')->group(function () {
                Route::get('wifi', [WifiController::class, 'index'])->name('admin.wifi');
                Route::post('wifi', [WifiController::class, 'update'])->name('admin.wifi.update');
            });
            Route::get('diseno', [DesignController::class, 'show'])->name('admin.design');
            Route::post('diseno', [DesignController::class, 'update'])->name('admin.design.update');
            Route::get('diseno/vista', [DesignController::class, 'preview'])->name('admin.design.preview');
            Route::post('diseno/restaurar', [DesignController::class, 'restore'])->name('admin.design.restore');
            Route::post('diseno/imagen/{kind}', [DesignController::class, 'upload'])->name('admin.design.upload')->whereIn('kind', ['hero', 'logo']);
            Route::post('diseno/imagen/{kind}/quitar', [DesignController::class, 'remove'])->name('admin.design.remove')->whereIn('kind', ['hero', 'logo']);
        });
        // Menu and events: owners and editors, only for restaurants with the module.
        Route::middleware(['restaurant.access:edit', 'module:menu'])->prefix('menu')->group(function () {
            Route::get('/', [MenuController::class, 'index'])->name('admin.menu');
            Route::post('modo', [MenuController::class, 'mode'])->name('admin.menu.mode');
            Route::post('secciones', [MenuController::class, 'storeSection'])->name('admin.menu.sections.store');
            Route::post('secciones/{section}', [MenuController::class, 'updateSection'])->name('admin.menu.sections.update')->where('section', '[a-z0-9_-]{1,40}');
            Route::post('secciones/{section}/mover', [MenuController::class, 'moveSection'])->name('admin.menu.sections.move')->where('section', '[a-z0-9_-]{1,40}');
            Route::post('secciones/{section}/borrar', [MenuController::class, 'destroySection'])->name('admin.menu.sections.destroy')->where('section', '[a-z0-9_-]{1,40}');
            Route::post('secciones/{section}/platillos', [MenuController::class, 'storeItem'])->name('admin.menu.items.store')->where('section', '[a-z0-9_-]{1,40}');
            Route::post('platillos/{item}', [MenuController::class, 'updateItem'])->name('admin.menu.items.update')->where('item', '[a-z0-9]{10}');
            Route::post('platillos/{item}/mover', [MenuController::class, 'moveItem'])->name('admin.menu.items.move')->where('item', '[a-z0-9]{10}');
            Route::post('platillos/{item}/borrar', [MenuController::class, 'destroyItem'])->name('admin.menu.items.destroy')->where('item', '[a-z0-9]{10}');
        });
        Route::middleware(['restaurant.access:edit', 'module:events'])->prefix('eventos')->group(function () {
            Route::get('/', [EventsController::class, 'index'])->name('admin.events');
            Route::post('ajustes', [EventsController::class, 'settings'])->name('admin.events.settings');
            Route::post('fechas', [EventsController::class, 'store'])->name('admin.events.store');
            Route::post('fechas/{edition}', [EventsController::class, 'update'])->name('admin.events.update')->where('edition', '[a-z0-9]{10}');
            Route::post('fechas/{edition}/borrar', [EventsController::class, 'destroy'])->name('admin.events.destroy')->where('edition', '[a-z0-9]{10}');
        });
    });

    // /admin/equipo etc.: the user's first restaurant.
    foreach (['equipo' => 'admin.team', 'mensajes' => 'admin.messages', 'pagina' => 'admin.page', 'diseno' => 'admin.design', 'sucursales' => 'admin.branches', 'encuesta' => 'admin.survey', 'menu' => 'admin.menu', 'eventos' => 'admin.events', 'wifi' => 'admin.wifi'] as $path => $name) {
        Route::get($path, function (Request $request) use ($name) {
            $restaurant = $request->user()->accessibleRestaurants()->first();
            abort_unless($restaurant, 404);

            return redirect()->route($name, $restaurant);
        });
    }

    Route::get('reportes', [ReportController::class, 'index'])->name('admin.reports');
    // Weekly reports: a paid module (owner decision 2026-12-15: only Tuna Azul has it).
    Route::post('reportes/{restaurant:slug}/destinatarios', [ReportController::class, 'recipients'])->name('admin.reports.recipients')->middleware(['restaurant.access:content', 'module:reports']);
    Route::prefix('reportes/{restaurant:slug}/{week}')->where(['week' => '\d{4}-\d{2}-\d{2}'])->middleware(['restaurant.access:manage', 'module:reports'])->group(function () {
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
    // Versioned brand files (/brand/x/logo.1a2b3c4d.webp, see App\Support\BrandAsset). public/.htaccess
    // serves them without PHP; this route is the fallback (local server, tests, a host without the rewrite).
    Route::get('/brand/{path}', function (string $path) {
        $plain = BrandAsset::unversioned('brand/'.$path);
        abort_unless($plain, 404);

        return response()->file(public_path($plain), ['Cache-Control' => 'public, max-age=31536000, immutable']);
    })->where('path', '.+\.[0-9a-f]{8}\.[A-Za-z0-9]+')->name('brand.versioned');

    // A card: chip tap (?n), QR scan (?q) or typed link (no marker).
    Route::get('/c/{code}', [CardController::class, 'show'])->name('card')->where('code', '[A-Za-z0-9]{1,12}');

    Route::post('/s/answers', [SurveyController::class, 'answers'])->name('survey.answers');
    Route::post('/s/manager', [SurveyController::class, 'manager'])->name('survey.manager');
    Route::post('/s/event', [SurveyController::class, 'event'])->name('survey.event');
    Route::post('/s/device', [SurveyController::class, 'device'])->name('survey.device');

    // Aviso de privacidad (ES/EN), linked from every tap page.
    Route::view('/privacidad', 'privacy')->name('privacy');

    // The restaurant's readable link, e.g. /tunaazul. Registered last so fixed paths win.
    Route::get('/{slug}', [TapController::class, 'show'])->name('restaurant')->where('slug', '[a-z0-9-]+');
});
