@extends('admin.layout')
@section('title', 'Restaurantes')
@section('head')
    .rgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(17rem,1fr));gap:1rem;margin-bottom:1.1rem}
    .rcard{margin:0;display:flex;flex-direction:column;gap:.7rem;position:relative;overflow:hidden}
    .rcard .sw{position:absolute;inset:0 0 auto 0;height:6px}
    .rcard h2{margin:.2rem 0 0;font-family:var(--serif);font-size:1.3rem;font-weight:600}
    .rcard h2 a{color:var(--seed);text-decoration:none}
    .rcard h2 a:hover{text-decoration:underline}
    .stats{display:flex;gap:1.2rem}
    .stats b{display:block;font-family:var(--serif);font-size:1.5rem;color:var(--seed);line-height:1.1}
    .stats span{font-size:.78rem;color:var(--muted)}
    .rlinks{display:flex;flex-wrap:wrap;gap:.4rem;margin-top:auto}
@endsection
@section('content')
<h1>Restaurantes</h1>
<p class="muted">Todos los restaurantes del sistema. Entre a cualquiera para ver su inicio, reportes y ajustes; el selector de arriba a la izquierda cambia de restaurante sin salir de la página en la que está.</p>

<div class="rgrid">
@foreach ($restaurants as $r)
    @php($c = (array) ($r->branding['colors'] ?? []))
    <section class="rcard">
        <i class="sw" style="background:linear-gradient(90deg,{{ \App\Support\Theme::isHex($c['band'] ?? null) ? $c['band'] : '#3a2716' }} 0 60%,{{ \App\Support\Theme::isHex($c['sun'] ?? null) ? $c['sun'] : '#f5b700' }} 60%)"></i>
        <div>
            <h2><a href="{{ route('admin.dashboard', $r) }}">{{ $r->name }}</a></h2>
            <span class="muted">/{{ $r->slug }}</span>
            @unless ($r->active)<span class="pill off">inactivo</span>@endunless
        </div>
        <div class="stats">
            <div><b>{{ $visits[$r->id] ?? 0 }}</b><span>visitas (7 días)</span></div>
            <div><b>{{ $pending[$r->id] ?? 0 }}</b><span>mensajes pendientes</span></div>
            <div><b>{{ $users[$r->id] ?? 0 }}</b><span>usuarios</span></div>
        </div>
        <div class="rlinks">
            <a class="btn small" href="{{ route('admin.dashboard', $r) }}">Entrar</a>
            <a class="btn small secondary" href="{{ route('admin.design', $r) }}">Diseño</a>
            <a class="btn small secondary" href="{{ route('admin.page', $r) }}">Página</a>
            <a class="btn small secondary" href="{{ url('/'.$r->slug) }}" target="_blank" rel="noopener">Ver ↗</a>
        </div>
    </section>
@endforeach
</div>

<section>
    <h2>Nuevo restaurante</h2>
    <p class="muted">Se crea con un diseño inicial de girasol, la encuesta estándar y una sucursal. Después se completan la página, las sucursales y el diseño (o lo diseñamos con Claude en un archivo de <code>database/seed-data/</code>).</p>
    <form method="post" action="{{ route('admin.restaurants.store') }}" class="row">
        @csrf
        <div><label for="name">Nombre</label><input id="name" name="name" maxlength="120" value="{{ old('name') }}" required></div>
        <div><label for="slug">Enlace (tap.marketingsunflower.com/…)</label><input id="slug" name="slug" maxlength="40" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="{{ old('slug') }}" placeholder="mirestaurante" required></div>
        <div><label for="alert_email">Correo de alertas (opcional)</label><input id="alert_email" name="alert_email" type="email" maxlength="200" value="{{ old('alert_email') }}"></div>
        <div style="flex:0 0 auto"><button type="submit">Crear</button></div>
    </form>
</section>
@endsection
