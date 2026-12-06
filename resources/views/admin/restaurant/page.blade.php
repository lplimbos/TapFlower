@extends('admin.layout')
@section('title', 'Página')
@section('content')
@use('App\Http\Controllers\Admin\RestaurantController', 'RC')
<h1>Página · {{ $restaurant->name }}</h1>
<p class="muted">Lo que ve el cliente en <a href="{{ url('/'.$restaurant->slug) }}" target="_blank" rel="noopener">/{{ $restaurant->slug }}</a> y al tocar sus tarjetas. Los cambios se ven al instante. Las fotos, el logo y los colores están en <a href="{{ route('admin.design', $restaurant) }}">Diseño</a>. Los enlaces de reseñas y la dirección de cada sucursal están en <a href="{{ route('admin.branches', $restaurant) }}">Sucursales</a>.</p>

<form method="post" action="{{ route('admin.page.update', $restaurant) }}">
    @csrf
    <section>
        <h2>General</h2>
        <div class="grid2">
            <div><label for="name">Nombre del restaurante</label><input id="name" name="name" maxlength="120" value="{{ old('name', $restaurant->name) }}" required></div>
            <div><label for="menu">Enlace del menú</label><input id="menu" name="menu" type="text" inputmode="url" maxlength="500" placeholder="https://… o /brand/{{ $restaurant->slug }}/menu.pdf" value="{{ old('menu', $restaurant->links['menu'] ?? '') }}"></div>
            <div style="grid-column:1/-1"><label for="alert_email">Correos de alertas (calificaciones de 1–2 y mensajes al gerente; varios separados por coma)</label><input id="alert_email" name="alert_email" maxlength="500" value="{{ old('alert_email', $restaurant->alert_email) }}"></div>
        </div>
    </section>

    <section>
        <h2>Bloques de la página</h2>
        <p class="muted">Marque los que se muestran y su orden (1 = arriba). Las reseñas siempre se muestran a todos, sin importar lo que contesten en la encuesta.</p>
        <table>
            <thead><tr><th>Mostrar</th><th>Bloque</th><th style="width:6rem">Orden</th></tr></thead>
            <tbody>
            @foreach ($blocks as $i => $b)
                <tr>
                    <td><input type="checkbox" name="blocks[]" value="{{ $b }}" @checked(in_array($b, old('blocks', $enabled), true)) style="width:auto" aria-label="Mostrar {{ RC::BLOCK_LABELS[$b] }}"></td>
                    <td>{{ RC::BLOCK_LABELS[$b] }}</td>
                    <td><input type="number" name="order[{{ $b }}]" min="0" max="99" value="{{ old("order.$b", $i + 1) }}" aria-label="Orden"></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>

    <section>
        <h2>Redes sociales</h2>
        <p class="muted">Deje vacío lo que no se use. El usuario (por ejemplo @tunaazul) es opcional.</p>
        @foreach (RC::SOCIAL as $id => $label)
            <div class="grid2" style="margin-bottom:.5rem">
                <div><label for="s-{{ $id }}">{{ $label }}</label><input id="s-{{ $id }}" name="social[{{ $id }}][url]" type="url" maxlength="500" placeholder="https://…" value="{{ old("social.$id.url", $social[$id]['url'] ?? '') }}"></div>
                <div><label for="h-{{ $id }}">Usuario</label><input id="h-{{ $id }}" name="social[{{ $id }}][handle]" maxlength="60" value="{{ old("social.$id.handle", $social[$id]['handle'] ?? '') }}"></div>
            </div>
        @endforeach
    </section>

    <section>
        <h2>Wi-Fi</h2>
        <label style="display:flex;gap:.5rem;align-items:center;color:inherit"><input type="hidden" name="wifi_enabled" value="0"><input type="checkbox" name="wifi_enabled" value="1" @checked(old('wifi_enabled', $wifi['enabled'] ?? false)) style="width:auto"> Mostrar la red y contraseña en la página</label>
        <div class="grid2" style="margin-top:.5rem">
            <div><label for="wifi_ssid">Red</label><input id="wifi_ssid" name="wifi_ssid" maxlength="64" value="{{ old('wifi_ssid', $wifi['ssid'] ?? '') }}"></div>
            <div><label for="wifi_password">Contraseña</label><input id="wifi_password" name="wifi_password" maxlength="64" value="{{ old('wifi_password', $wifi['password'] ?? '') }}" autocomplete="off"></div>
        </div>
    </section>

    <section>
        <h2>Textos</h2>
        <p class="muted">Vacío = el texto estándar (se muestra en gris). Si deja el inglés vacío se usa el español.</p>
        @foreach (RC::TEXTS as $key => $label)
            @php($own = (array) (($restaurant->texts ?? [])[$key] ?? []))
            <fieldset>
                <legend>{{ $label }}</legend>
                <div class="grid2">
                    <div><label for="t-{{ $key }}-es">Español</label><input id="t-{{ $key }}-es" name="texts[{{ $key }}][es]" maxlength="120" placeholder="{{ __("tap.$key", [], 'es') }}" value="{{ old("texts.$key.es", $own['es'] ?? '') }}"></div>
                    <div><label for="t-{{ $key }}-en">English</label><input id="t-{{ $key }}-en" name="texts[{{ $key }}][en]" maxlength="120" placeholder="{{ __("tap.$key", [], 'en') }}" value="{{ old("texts.$key.en", $own['en'] ?? '') }}"></div>
                </div>
            </fieldset>
        @endforeach
    </section>

    <p><button type="submit">Guardar página</button></p>
</form>
@endsection
