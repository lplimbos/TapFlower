<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AdminKey;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Personal sign-in links (/entrar/{token}) and signing out. */
class LoginLinkController extends Controller
{
    public function enter(Request $request, string $token)
    {
        $user = User::findByLoginToken($token);
        abort_unless($user, 404);

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Auth::login($user);
        $request->session()->regenerate();
        // Which link opened this session: a new link (or none) signs it out (see AdminKey).
        $request->session()->put(AdminKey::LINK_SESSION, $user->login_token_hash);
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->route('admin.home');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->forget(AdminKey::SESSION);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
