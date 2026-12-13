@extends('admin.layout')
@section('title', 'Mi cuenta')
@section('content')
<h1>Mi cuenta</h1>
<section>
    <h2>{{ $user->name }}</h2>
    <p class="muted" style="margin:0">{{ $user->email }}
        @if ($user->is_admin) · Administrador (todos los restaurantes)
        @else · {{ $restaurants->map(fn ($r) => $r->name.' ('.(\App\Models\User::ROLES[$user->roleFor($r)] ?? '').')')->implode(', ') }}
        @endif
    </p>
    <p class="muted" style="margin:.4rem 0 0">Este dispositivo: {{ $trusted ? 'de confianza (no pide código)' : 'pide código al entrar' }}.
        Último acceso: {{ $user->last_login_at?->timezone('America/Mexico_City')->locale('es')->isoFormat('D MMM YYYY, HH:mm') ?? '—' }}.</p>
</section>

<section>
    <h2>{{ $user->hasPassword() ? 'Cambiar contraseña' : 'Elegir contraseña' }}</h2>
    <form method="post" action="{{ route('admin.account.password') }}" style="max-width:28rem">
        @csrf
        <input type="email" name="username" value="{{ $user->email }}" autocomplete="username" hidden readonly>
        @if ($user->hasPassword())
        <p><label for="current_password">Contraseña actual</label><input id="current_password" name="current_password" type="password" autocomplete="current-password" maxlength="200" required></p>
        @endif
        <p><label for="password">Contraseña nueva</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="10" maxlength="200" required>
            <span class="muted" style="display:block;font-size:.82rem;margin-top:.3rem">Mínimo 10 caracteres, con letras y números. No use la de otro sitio.</span></p>
        <p><label for="password_confirmation">Repítala</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="10" maxlength="200" required></p>
        <button type="submit">Guardar contraseña</button>
    </form>
    <p class="muted" style="margin-bottom:0">Al cambiarla se cierran sus sesiones en los demás dispositivos.</p>
</section>

<section>
    <h2>Sesiones</h2>
    <p class="muted">¿Perdió un teléfono o entró en una computadora ajena? Cierre la sesión en todos los demás dispositivos. Ahí tendrán que entrar con contraseña y código.</p>
    <form method="post" action="{{ route('admin.account.sessions') }}" onsubmit="return confirm('¿Cerrar la sesión en todos los demás dispositivos?')">
        @csrf
        <button type="submit" class="secondary">Cerrar sesión en los demás dispositivos</button>
    </form>
</section>
@endsection
