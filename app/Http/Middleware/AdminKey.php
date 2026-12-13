<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\SignIn;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sign-in gate for /admin. A session is accepted when it was completed by SignIn (email +
 * password + code, a one-time password link, or the super-admin key link + code) and:
 *  - its auth_epoch still matches the user's (password change, "cerrar sesiones", deactivation
 *    and new links bump it), and it is younger than SignIn::MAX_HOURS;
 *  - for key-link sessions, TAPFLOWER_ADMIN_KEY hasn't changed since (stored as a hash).
 *
 * /admin?key=TAPFLOWER_ADMIN_KEY is the super-admin's first factor: the key is checked, stripped
 * from the URL and followed by the emailed code. A wrong key answers 404. Anyone not signed in
 * is sent to /entrar (the page they wanted is remembered for GET requests).
 *
 * Runs before route-model binding (see bootstrap/app.php), so an unknown restaurant and a known
 * one look the same to someone who isn't signed in.
 */
class AdminKey
{
    public const SESSION = 'tapflower_admin';

    public function __construct(private SignIn $signIn) {}

    public function handle(Request $request, Closure $next): Response
    {
        $key = config('tapflower.admin_key');
        $keyOk = is_string($key) && strlen($key) >= 16;

        if ($request->query->has('key')) {
            abort_unless($keyOk && hash_equals($key, (string) $request->query('key')), 404);
            $admin = self::superAdmin();
            $request->session()->put('url.intended', $request->url());

            return $this->signIn->start($request, $admin, 'key')
                ? redirect()->to($request->url())
                : redirect()->route('login.code');
        }

        $user = Auth::user()?->refresh();   // fresh flags: a deactivated user is out on the next request
        $session = $request->session();

        $viaKey = $session->get(self::SESSION);
        if ($viaKey !== null) {
            if (! $keyOk || ! hash_equals(hash('sha256', $key), (string) $viaKey)) {
                return $this->out($request, 404);
            }
            if (! $user?->is_admin) {
                Auth::login($user = self::superAdmin());
            }
        }

        $epoch = $session->get(SignIn::EPOCH);
        $at = $session->get(SignIn::AT);
        $valid = $user instanceof User && $user->active
            && ($viaKey !== null || $epoch !== null)                       // completed by SignIn
            && ($epoch === null || (int) $epoch === (int) $user->auth_epoch)
            && ($at === null || $at > now()->getTimestamp() - SignIn::MAX_HOURS * 3600);

        if (! $valid) {
            return $this->out($request);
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

    /** Signs out whatever is left of the session, then sends the person to /entrar (or 404). */
    private function out(Request $request, ?int $status = null): Response
    {
        $theme = $request->session()->get('login.theme');
        if (Auth::check() || $request->session()->has(self::SESSION)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
        if ($status) {
            abort($status);
        }
        if ($request->isMethod('GET') && ! $request->expectsJson()) {
            $request->session()->put('url.intended', $request->fullUrl());
        }
        if ($theme) {
            $request->session()->put('login.theme', $theme);
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'Sesión cerrada.'], 401)
            : redirect()->route('login');
    }
}
