@extends('auth.layout')
@section('title', 'Código')
@section('content')
<h1>Revise su correo</h1>
<p class="lead">Le enviamos un código de 6 números a <strong>{{ $email }}</strong>. Vence en {{ $minutes }} minutos.</p>
<form method="post" action="{{ route('login.code') }}">
    @csrf
    <div class="field">
        <label for="code">Código</label>
        <input id="code" name="code" class="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required autofocus>
    </div>
    <label class="check"><input type="checkbox" name="trust" value="1" checked> <span>Confiar en este dispositivo 30 días (no vuelve a pedir código aquí). No lo marque en una computadora compartida.</span></label>
    <button type="submit">Confirmar</button>
</form>
<form method="post" action="{{ route('login.resend') }}" class="alt">
    @csrf
    ¿No llegó? Revise spam o <button type="submit" class="link">envíe otro código</button>
</form>
<p class="alt"><a href="{{ route('login') }}">Volver</a></p>
@endsection
