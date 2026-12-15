<?php

namespace App\Http\Middleware;

use App\Models\Restaurant;
use App\Support\Modules;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * module:{key}. The route's {restaurant} must have the module (App\Support\Modules); otherwise 404,
 * as if the screen didn't exist. Runs after restaurant.access, so access is checked first.
 */
class RequireModule
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $restaurant = $request->route('restaurant');
        abort_unless($restaurant instanceof Restaurant && Modules::has($restaurant, $module), 404);

        return $next($request);
    }
}
