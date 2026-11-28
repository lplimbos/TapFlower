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

/** Super-admin only: restaurant users, their roles and their personal sign-in links. */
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
            $user->forceFill(['login_token_hash' => null])->save();   // the link dies with the account
        }

        return back()->with('status', "{$user->name}: guardado.".($active ? '' : ' Ya no puede entrar (su enlace dejó de funcionar).'));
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

    /** New personal link (the old one stops working); shown once, optionally emailed. */
    public function link(Request $request, User $user)
    {
        abort_if($user->is_admin || ! $user->active, 404);
        $link = $user->issueLoginLink();

        if ($request->boolean('send')) {
            try {
                Mail::to($user->email)->send(new LoginLinkMail($user, $link));
            } catch (Throwable $e) {
                report($e);

                return back()->with('login_link', [$user->id, $link])->withErrors(['email' => 'No se pudo enviar el correo; copie el enlace de abajo.']);
            }

            return back()->with('status', "Enlace nuevo enviado a {$user->email}. El anterior ya no funciona.");
        }

        return back()->with('status', 'Enlace nuevo creado. El anterior ya no funciona.')->with('login_link', [$user->id, $link]);
    }
}
