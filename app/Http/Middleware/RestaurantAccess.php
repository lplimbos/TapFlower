<?php

namespace App\Http\Middleware;

use App\Models\Restaurant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * restaurant.access:manage|content|admin. Checks the signed-in user against the route's
 * {restaurant} (or globally for "admin"). No access answers 404, like an unknown restaurant,
 * so one restaurant can't even learn another one's slug exists.
 */
class RestaurantAccess
{
    public function handle(Request $request, Closure $next, string $ability = 'manage'): Response
    {
        $restaurant = $request->route('restaurant');
        if ($restaurant !== null && ! $restaurant instanceof Restaurant) {
            abort(404);
        }

        abort_unless($request->user()?->allows($ability, $restaurant), 404);

        return $next($request);
    }
}
