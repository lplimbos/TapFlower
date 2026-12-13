@extends('admin.layout')
@section('title', 'Usuarios')
@section('content')
@use('App\Models\User', 'U')
@php([$linkFor, $link] = session('login_link', [null, null]))
<h1>Usuarios</h1>
<p class="muted">Cada usuario ve solo sus restaurantes. <strong>Dueño</strong>: reportes, mensajes, equipo y tarjetas, página, sucursales y encuesta. <strong>Gerente</strong>: reportes, mensajes, equipo y tarjetas.</p>
<p class="muted">Cómo entran: reciben una <strong>invitación</strong> (enlace de un solo uso, vence en {{ intdiv(U::INVITE_HOURS, 24) }} días) para elegir su contraseña. Después entran en <a href="{{ route('login') }}">{{ route('login') }}</a> con correo y contraseña; en cada teléfono o computadora nuevo les llega además un código por correo. Si olvidan la contraseña, la cambian ellos mismos con «¿Olvidó su contraseña?».</p>

@if ($link)
<div class="flash" style="word-break:break-all">
    <strong>Invitación (se muestra solo esta vez):</strong><br>
    <input value="{{ $link }}" readonly onclick="this.select()" class="mono" style="margin:.4rem 0">
    Sirve una vez, durante {{ intdiv(U::INVITE_HOURS, 24) }} días, para elegir la contraseña. Envíela solo a esa persona, por un medio privado.
</div>
@endif

<section>
    <h2>Agregar usuario</h2>
    <form method="post" action="{{ route('admin.users.store') }}">
        @csrf
        <div class="grid2">
            <div><label for="name">Nombre</label><input id="name" name="name" maxlength="120" value="{{ old('name') }}" required></div>
            <div><label for="email">Correo</label><input id="email" name="email" type="email" maxlength="190" value="{{ old('email') }}" required></div>
            <div><label for="restaurant_id">Restaurante</label>
                <select id="restaurant_id" name="restaurant_id">@foreach ($restaurants as $r)<option value="{{ $r->id }}" @selected(old('restaurant_id') == $r->id)>{{ $r->name }}</option>@endforeach</select>
            </div>
            <div><label for="role">Rol</label>
                <select id="role" name="role">@foreach (U::ROLES as $k => $label)<option value="{{ $k }}" @selected(old('role') === $k)>{{ $label }}</option>@endforeach</select>
            </div>
        </div>
        <p class="inline"><button type="submit" name="send" value="1">Crear y enviar invitación por correo</button> <button type="submit" class="secondary">Crear y mostrar enlace</button></p>
    </form>
</section>

@foreach ($users as $u)
<section @style(['opacity:.6' => ! $u->active])>
    <h2>{{ $u->name }} <span class="muted">{{ $u->email }}</span>
        @if ($u->is_admin)<span class="pill">Administrador</span>@endif
        @unless ($u->active)<span class="pill off">Desactivado</span>@endunless
    </h2>
    <p class="muted">
        Último acceso: {{ $u->last_login_at ? $u->last_login_at->timezone('America/Mexico_City')->locale('es')->isoFormat('D MMM YYYY, HH:mm') : 'nunca' }}
        · Contraseña: {{ $u->password_set_at ? 'elegida el '.$u->password_set_at->timezone('America/Mexico_City')->locale('es')->isoFormat('D MMM YYYY') : ($u->hasPassword() ? 'sí' : 'todavía no') }}
        @if ($u->login_token_hash && $u->login_token_expires_at?->isFuture()) · Invitación pendiente hasta {{ $u->login_token_expires_at->timezone('America/Mexico_City')->locale('es')->isoFormat('D MMM, HH:mm') }}@endif
    </p>
    @if ($u->is_admin)
        <p class="muted">Ve todos los restaurantes. Entra con correo y contraseña (o con el enlace de administrador, TAPFLOWER_ADMIN_KEY), siempre con código por correo en dispositivos nuevos. Su contraseña se cambia en <a href="{{ route('admin.account') }}">Mi cuenta</a>.</p>
    @else
        <table>
            <thead><tr><th>Restaurante</th><th>Rol</th><th></th></tr></thead>
            <tbody>
            @foreach ($u->restaurants as $r)
                <tr>
                    <td>{{ $r->name }}</td>
                    <td>
                        <form method="post" action="{{ route('admin.users.access', $u) }}" class="inline">
                            @csrf
                            <input type="hidden" name="restaurant_id" value="{{ $r->id }}">
                            <select name="role" aria-label="Rol">
                                @foreach (U::ROLES as $k => $label)<option value="{{ $k }}" @selected($r->pivot->role === $k)>{{ $label }}</option>@endforeach
                                <option value="none">Quitar acceso</option>
                            </select>
                            <button type="submit" class="small secondary">Guardar</button>
                        </form>
                    </td>
                    <td></td>
                </tr>
            @endforeach
            @php($others = $restaurants->whereNotIn('id', $u->restaurants->pluck('id')))
            @if ($others->isNotEmpty())
                <tr>
                    <td colspan="3">
                        <form method="post" action="{{ route('admin.users.access', $u) }}" class="inline">
                            @csrf
                            <select name="restaurant_id" aria-label="Restaurante">@foreach ($others as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select>
                            <select name="role" aria-label="Rol">@foreach (U::ROLES as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select>
                            <button type="submit" class="small secondary">Dar acceso</button>
                        </form>
                    </td>
                </tr>
            @endif
            </tbody>
        </table>

        <form method="post" action="{{ route('admin.users.update', $u) }}" class="row" style="margin-top:.75rem">
            @csrf
            <div><label>Nombre</label><input name="name" maxlength="120" value="{{ $u->name }}" required></div>
            <div><label>Correo</label><input name="email" type="email" maxlength="190" value="{{ $u->email }}" required></div>
            <label style="display:flex;gap:.4rem;align-items:center;color:inherit;flex:0 1 auto"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked($u->active) style="width:auto"> Activo</label>
            <div style="flex:0 0 auto"><button type="submit" class="small secondary">Guardar</button></div>
        </form>

        @if ($u->active)
        <div class="inline" style="margin-top:.75rem">
            <form method="post" action="{{ route('admin.users.link', $u) }}" onsubmit="return confirm('¿Enviar una invitación nueva por correo? Cualquier enlace anterior deja de funcionar y sus sesiones se cierran.')">@csrf<input type="hidden" name="send" value="1"><button type="submit" class="small">{{ $u->hasPassword() ? 'Enviar enlace para cambiar contraseña' : 'Enviar invitación por correo' }}</button></form>
            <form method="post" action="{{ route('admin.users.link', $u) }}" onsubmit="return confirm('¿Crear un enlace nuevo? Cualquier enlace anterior deja de funcionar y sus sesiones se cierran.')">@csrf<button type="submit" class="small secondary">Mostrar enlace</button></form>
            <form method="post" action="{{ route('admin.users.sessions', $u) }}" onsubmit="return confirm('¿Cerrar sus sesiones en todos sus dispositivos?')">@csrf<button type="submit" class="small secondary">Cerrar sus sesiones</button></form>
        </div>
        @endif
    @endif
</section>
@endforeach
@endsection
