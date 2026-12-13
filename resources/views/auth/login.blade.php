@extends('auth.layout')
@section('title', 'Entrar')
@section('content')
<h1>Entrar</h1>
<p class="lead">Con su correo y su contraseña.</p>
<form method="post" action="{{ route('login') }}">
    @csrf
    <div class="field">
        <label for="email">Correo</label>
        <input id="email" name="email" type="email" autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" maxlength="190" value="{{ old('email') }}" required autofocus>
    </div>
    <div class="field">
        <label for="password">Contraseña</label>
        <div class="pwrow"><input id="password" name="password" type="password" autocomplete="current-password" maxlength="200" required><button type="button" class="show">Mostrar</button></div>
    </div>
    <button type="submit">Entrar</button>
</form>
<p class="alt"><a href="{{ route('login.forgot') }}">¿Olvidó su contraseña?</a></p>
@endsection
