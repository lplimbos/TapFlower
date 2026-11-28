<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stand-in for admin login until Phase 2: open /admin?key=TAPFLOWER_ADMIN_KEY once per browser.
 * The key is checked, remembered in the session, and stripped from the URL.
 * Anything else gets a 404, so /admin doesn't advertise itself.
 */
class AdminKey
{
    public const SESSION = 'tapflower_admin';

    public function handle(Request $request, Closure $next): Response
    {
        $key = config('tapflower.admin_key');
        if (! is_string($key) || strlen($key) < 16) {
            abort(404);
        }

        if ($request->query->has('key')) {
            abort_unless(hash_equals($key, (string) $request->query('key')), 404);
            $request->session()->regenerate();
            $request->session()->put(self::SESSION, hash('sha256', $key));

            return redirect()->to($request->url());
        }

        // Session holds a hash of the key, so changing the key logs everyone out.
        abort_unless(hash_equals(hash('sha256', $key), (string) $request->session()->get(self::SESSION)), 404);

        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
