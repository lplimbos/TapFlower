<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\LoginLinkMail;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Throwable;

/** Super-admin only: restaurant users, their roles, invitations and sessions. */
class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', [
            'users' => User::with(['restaurants' => fn ($q) => $q->orderBy('name')])->orderByDesc('is_admin')->orderByDesc('active')->orderBy('name')->get(),
            'restaurants' => Restaurant::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'restaurant_id' => ['required', 'integer', 'exists:restaurants,id'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
        ], ['email.unique' => 'Ya hay un usuario con ese correo.'], ['name' => 'nombre', 'email' => 'correo']);

        $user = User::create(['name' => trim($data['name']), 'email' => strtolower(trim($data['email'])), 'active' => true]);
        $user->restaurants()->attach($data['restaurant_id'], ['role' => $data['role']]);

        if ($request->boolean('send')) {
            return $this->sendInvite($user, "Usuario {$user->name} creado.");
        }

        return back()->with('status', "Usuario {$user->name} creado.")->with('login_link', [$user->id, $user->issueLoginLink()]);
    }

    public function update(Request $request, User $user)
    {
        abort_if($user->is_admin, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'active' => ['nullable', 'boolean'],
        ], ['email.unique' => 'Ya hay un usuario con ese correo.'], ['name' => 'nombre', 'email' => 'correo']);

        $active = $request->boolean('active');
        $user->update(['name' => trim($data['name']), 'email' => strtolower(trim($data['email'])), 'active' => $active]);
        if (! $active) {
            $user->forceFill(['login_token_hash' => null, 'login_token_expires_at' => null])->save();
            $user->revokeSessions();   // signed out everywhere, on the next request
        }

        return back()->with('status', "{$user->name}: guardado.".($active ? '' : ' Ya no puede entrar y sus sesiones se cerraron.'));
    }

    /** Add, change or remove (role "none") the user's access to one restaurant. */
    public function access(Request $request, User $user)
    {
        abort_if($user->is_admin, 404);
        $data = $request->validate([
            'restaurant_id' => ['required', 'integer', 'exists:restaurants,id'],
            'role' => ['required', Rule::in([...array_keys(User::ROLES), 'none'])],
        ]);

        if ($data['role'] === 'none') {
            $user->restaurants()->detach($data['restaurant_id']);
        } else {
            $user->restaurants()->syncWithoutDetaching([$data['restaurant_id'] => ['role' => $data['role']]]);
        }

        return back()->with('status', "{$user->name}: acceso actualizado.");
    }

    /**
     * New one-time "create your password" link (the old one stops working; their sessions and
     * trusted devices end, in case the account was compromised). Shown once, or emailed.
     */
    public function link(Request $request, User $user)
    {
        abort_if($user->is_admin || ! $user->active, 404);
        $user->revokeSessions();

        if ($request->boolean('send')) {
            return $this->sendInvite($user, '');
        }

        return back()->with('status', 'Enlace nuevo creado. El anterior ya no funciona y sus sesiones se cerraron.')->with('login_link', [$user->id, $user->issueLoginLink()]);
    }

    /** Signs the user out everywhere (password stays). */
    public function sessions(User $user)
    {
        abort_if($user->is_admin, 404);
        $user->revokeSessions();

        return back()->with('status', "{$user->name}: sesiones cerradas en todos sus dispositivos.");
    }

    private function sendInvite(User $user, string $prefix)
    {
        $link = $user->issueLoginLink();
        try {
            Mail::to($user->email)->send(new LoginLinkMail($user, $link));
        } catch (Throwable $e) {
            report($e);

            return back()->with('login_link', [$user->id, $link])->withErrors(['email' => trim($prefix.' No se pudo enviar el correo; copie el enlace de abajo.')]);
        }

        return back()->with('status', trim($prefix." Invitación enviada a {$user->email}. Cualquier enlace anterior ya no funciona."));
    }
}
