@extends('auth.layout')
@section('title', 'Olvidé mi contraseña')
@section('content')
<h1>¿Olvidó su contraseña?</h1>
<p class="lead">Escriba su correo y le enviaremos un enlace para elegir una nueva. Funciona una vez, durante una hora.</p>
<form method="post" action="{{ route('login.forgot') }}">
    @csrf
    <div class="field">
        <label for="email">Correo</label>
        <input id="email" name="email" type="email" autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" maxlength="190" value="{{ old('email') }}" required autofocus>
    </div>
    <button type="submit">Enviar enlace</button>
</form>
<p class="alt"><a href="{{ route('login') }}">Volver</a></p>
@endsection
