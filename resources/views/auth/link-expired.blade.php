@extends('auth.layout')
@section('title', 'Enlace vencido')
@section('content')
<h1>Este enlace ya no funciona</h1>
<p class="lead">Los enlaces sirven una sola vez y vencen. Si ya eligió su contraseña, entre con ella. Si no, pida uno nuevo.</p>
<p><a href="{{ route('login') }}">Entrar con mi contraseña</a></p>
<p><a href="{{ route('login.forgot') }}">Pedir un enlace nuevo</a></p>
@endsection
