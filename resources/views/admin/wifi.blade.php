@extends('admin.layout')
@section('title', 'Wi-Fi')
@section('content')
<h1>Wi-Fi</h1>
<p class="muted">La red y la contraseña que ve el cliente en <a href="{{ url('/'.$restaurant->slug) }}" target="_blank" rel="noopener">/{{ $restaurant->slug }}</a>.</p>

<form method="post" action="{{ route('admin.wifi.update', $restaurant) }}">
    @csrf
    <section>
        <label style="display:flex;gap:.5rem;align-items:center;color:inherit"><input type="hidden" name="wifi_enabled" value="0"><input type="checkbox" name="wifi_enabled" value="1" @checked(old('wifi_enabled', $wifi['enabled'] ?? false)) style="width:auto"> Mostrar la red y la contraseña en la página</label>
        <div class="grid2" style="margin-top:.5rem">
            <div><label for="wifi_ssid">Red</label><input id="wifi_ssid" name="wifi_ssid" maxlength="64" value="{{ old('wifi_ssid', $wifi['ssid'] ?? '') }}"></div>
            <div><label for="wifi_password">Contraseña</label><input id="wifi_password" name="wifi_password" maxlength="64" value="{{ old('wifi_password', $wifi['password'] ?? '') }}" autocomplete="off"></div>
        </div>
        @if (! $shown && ! empty($wifi['enabled']))
            <p class="muted" style="margin-top:.6rem">El bloque Wi-Fi está apagado en <a href="{{ route('admin.page', $restaurant) }}">Contenido → Bloques de la página</a>; enciéndalo ahí para que aparezca.</p>
        @endif
        <div style="margin-top:.75rem"><button type="submit">Guardar</button></div>
    </section>
</form>
@endsection
