<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Set by the diner page's ES/EN toggle in JavaScript, so it is not encrypted.
        $middleware->encryptCookies(except: ['tf_lang']);
        $middleware->alias(['restaurant.access' => \App\Http\Middleware\RestaurantAccess::class, 'module' => \App\Http\Middleware\RequireModule::class]);
        // Sign-in check before {restaurant} is resolved: signed out, every /admin URL looks the same.
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \App\Http\Middleware\AdminKey::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A sign-in page left open past the session: start again instead of "419 Page Expired".
        // (prepareException has already turned TokenMismatchException into an HTTP 419.)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, Request $request) {
            if ($e->getStatusCode() === 419 && $request->is('entrar', 'entrar/*', 'admin', 'admin/*', 'salir')) {
                return redirect()->route('login')->withErrors(['email' => 'La página caducó por seguridad. Entre de nuevo.']);
            }
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
