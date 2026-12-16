<?php

namespace App\Support;

/**
 * Absolute links that leave the app (in emails): always built on APP_URL, never on the Host header
 * of the request that triggered them. Otherwise a forged Host on "olvidé mi contraseña" would mail
 * a real user a reset link pointing at someone else's domain.
 */
final class AppUrl
{
    public static function route(string $name, mixed $parameters = []): string
    {
        return rtrim((string) config('app.url'), '/').route($name, $parameters, false);
    }
}
