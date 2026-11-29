<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sign-in gate for /admin. Two ways in:
 *  - the super-admin link /admin?key=TAPFLOWER_ADMIN_KEY: checked, remembered in the session as a
 *    hash of the key (changing the key signs those sessions out), stripped from the URL, and
 *    signs in the is_admin user (tapflower.admin_email, created on first use);
 *  - a personal sign-in link (/entrar/{token}, see LoginLinkController) for restaurant users.
 * Anyone else gets a 404, so /admin doesn't advertise itself. What a signed-in user may see per
 * restaurant is checked by RestaurantAccess.
 */
class AdminKey
{
    public const SESSION = 'tapflower_admin';
    public const LINK_SESSION = 'tapflower_link';

    public function handle(Request $request, Closure $next): Response
    {
        $key = config('tapflower.admin_key');
        $keyOk = is_string($key) && strlen($key) >= 16;

        if ($request->query->has('key')) {
            abort_unless($keyOk && hash_equals($key, (string) $request->query('key')), 404);
            $request->session()->regenerate();
            $request->session()->put(self::SESSION, hash('sha256', $key));
            Auth::login(self::superAdmin());
            Auth::user()->forceFill(['last_login_at' => now()])->save();

            return redirect()->to($request->url());
        }

        $viaKey = $request->session()->get(self::SESSION);
        if ($viaKey !== null) {
            if (! $keyOk || ! hash_equals(hash('sha256', $key), (string) $viaKey)) {
                $this->signOut($request);
                abort(404);
            }
            if (! Auth::user()?->is_admin) {
                Auth::login(self::superAdmin());
            }
        }

        $user = Auth::user()?->refresh();   // fresh flags: a deactivated user is out on the next request
        // Restaurant users: the session belongs to one sign-in link; "Nuevo enlace" ends it.
        // (Only LoginLinkController sets it; sessions without it are the key link's.)
        $link = $request->session()->get(self::LINK_SESSION);
        $linkOk = $link === null || ($user && is_string($user->login_token_hash) && hash_equals($user->login_token_hash, (string) $link));
        if (! $user instanceof User || ! $user->active || ! $linkOk) {
            if ($user) {
                $this->signOut($request);
            }
            abort(404);
        }

        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    public static function superAdmin(): User
    {
        $email = (string) config('tapflower.admin_email');
        $user = User::where('is_admin', true)->where('email', $email)->first()
            ?? User::where('is_admin', true)->orderBy('id')->first();

        return $user ?? User::create(['name' => 'Administrador', 'email' => $email, 'is_admin' => true, 'active' => true]);
    }

    private function signOut(Request $request): void
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
