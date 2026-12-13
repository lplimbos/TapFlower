@extends('auth.layout')
@section('title', 'Elegir contraseña')
@section('content')
<h1>Hola, {{ $user->name }}</h1>
<p class="lead">Elija la contraseña con la que entrará desde ahora con <strong>{{ $user->email }}</strong>.</p>
<form method="post" action="{{ url()->current() }}">
    @csrf
    <input type="email" name="username" value="{{ $user->email }}" autocomplete="username" hidden readonly>
    <div class="field">
        <label for="password">Contraseña nueva</label>
        <div class="pwrow"><input id="password" name="password" type="password" autocomplete="new-password" minlength="10" maxlength="200" required autofocus><button type="button" class="show">Mostrar</button></div>
        <p class="hint">Mínimo 10 caracteres, con letras y números. Una frase que solo usted conozca es ideal. No use la de otro sitio.</p>
    </div>
    <div class="field">
        <label for="password_confirmation">Repítala</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="10" maxlength="200" required>
    </div>
    <button type="submit">Guardar y entrar</button>
</form>
@endsection
