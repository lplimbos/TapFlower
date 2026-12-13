<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Controller;
use App\Services\SignIn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/** Mi cuenta: change the password, close the other sessions. Every signed-in user. */
class AccountController extends Controller
{
    public function show(Request $request, SignIn $signIn)
    {
        $user = $request->user();

        return view('admin.account', [
            'user' => $user,
            'trusted' => $signIn->trusted($request, $user),
            'restaurants' => $user->accessibleRestaurants(),
        ]);
    }

    public function password(Request $request, SignIn $signIn)
    {
        $user = $request->user();
        $key = 'account-pw:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['current_password' => 'Demasiados intentos. Espere unos minutos.']);
        }

        $request->validate([
            'current_password' => [$user->hasPassword() ? 'required' : 'nullable', 'string', 'max:200'],
            'password' => ['required', 'string', 'max:200', 'confirmed', LoginController::passwordRule()],
        ], [], ['current_password' => 'contraseña actual', 'password' => 'contraseña nueva']);

        if ($user->hasPassword() && ! Hash::check((string) $request->input('current_password'), $user->password)) {
            RateLimiter::hit($key, 15 * 60);

            return back()->withErrors(['current_password' => 'La contraseña actual no es correcta.']);
        }
        RateLimiter::clear($key);

        $user->forceFill(['password' => $request->input('password'), 'password_set_at' => now(), 'login_token_hash' => null, 'login_token_expires_at' => null])->save();
        $this->keepOnlyThisSession($request, $signIn);

        return back()->with('status', 'Contraseña cambiada. Las demás sesiones se cerraron.');
    }

    public function sessions(Request $request, SignIn $signIn)
    {
        $this->keepOnlyThisSession($request, $signIn);

        return back()->with('status', 'Se cerraron las sesiones en los demás dispositivos. Ahí tendrán que entrar de nuevo (con código).');
    }

    /** New epoch: every other session and trusted device ends; this one carries on. */
    private function keepOnlyThisSession(Request $request, SignIn $signIn): void
    {
        $user = $request->user();
        $trusted = $signIn->trusted($request, $user);
        $user->revokeSessions();
        $request->session()->regenerate();
        $request->session()->put(SignIn::EPOCH, (int) $user->auth_epoch);
        if ($trusted) {
            Cookie::queue($signIn->trustCookie($user->refresh()));   // this device stays trusted
        }
    }
}
