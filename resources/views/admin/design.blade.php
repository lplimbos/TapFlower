@extends('admin.layout')
@section('title', 'Diseño')
@section('head')
    .design{display:grid;grid-template-columns:minmax(0,1fr) 400px;gap:1.25rem;align-items:start}
    @media (max-width:72rem){.design{grid-template-columns:minmax(0,1fr)}.phone-col{display:none}}
    .phone-col{position:sticky;top:1rem}
    .phone{width:390px;height:780px;border-radius:44px;padding:12px;background:#1d150d;box-shadow:0 24px 60px -24px rgba(58,39,22,.55),inset 0 0 0 2px #4a3824}
    .phone iframe{width:100%;height:100%;border:0;border-radius:34px;background:#fff;display:block}
    .phone-col p{text-align:center;margin:.6rem 0 0}
    .imgrow{display:grid;grid-template-columns:9rem 1fr;gap:1rem;align-items:center;padding:.6rem 0;border-bottom:1px solid var(--line)}
    .imgrow:last-child{border-bottom:0}
    @media (max-width:40rem){.imgrow{grid-template-columns:minmax(0,1fr)}.design>div{min-width:0}.imgrow .thumb{width:100%;height:9rem}}
    .mobile-preview{display:none}
    @media (max-width:72rem){.mobile-preview{display:block}}
    .thumb{width:9rem;height:6rem;border-radius:12px;background:#f1ebe0 center/cover no-repeat;border:1px solid var(--line);display:grid;place-items:center;color:var(--muted);font-size:.8rem;text-align:center;overflow:hidden}
    .thumb.logo{background-size:contain;background-color:var(--seed)}
    .swatches{display:flex;flex-wrap:wrap;gap:.6rem;align-items:center}
    .sw{position:relative;display:inline-flex;align-items:center;gap:.4rem;margin:0;cursor:pointer}
    .sw input{position:absolute;opacity:0;inset:0;margin:0;cursor:pointer}
    .sw i{width:2.6rem;height:2.6rem;border-radius:50%;border:3px solid #fff;box-shadow:0 0 0 1px var(--line),var(--shadow);display:block}
    .sw input:checked + i{box-shadow:0 0 0 3px var(--seed),var(--shadow)}
    .sw input:focus-visible + i{outline:3px solid var(--sun-deep);outline-offset:3px}
    .sw input[type=color]{position:static;opacity:1;width:2.6rem;height:2.6rem;padding:2px;border-radius:50%;cursor:pointer}
    .opts{display:flex;flex-wrap:wrap;gap:.5rem}
    .opt{position:relative;margin:0}
    .opt input{position:absolute;opacity:0;inset:0;margin:0;cursor:pointer}
    .opt span{display:inline-block;padding:.45rem .9rem;border-radius:2em;border:1px solid var(--line);background:var(--card-solid);color:var(--ink);font-size:.92rem}
    .opt input:checked + span{background:var(--seed);color:var(--side-head);border-color:var(--seed)}
    .opt input:focus-visible + span{outline:3px solid var(--sun-deep);outline-offset:2px}
@endsection
@section('content')
@use('App\Support\Theme', 'Theme')
@php
    $badge = array_values(array_filter((array) ($b['logo_badge'] ?? []), 'is_string'));
    $customOn = old('color', in_array(strtolower((string) $current), $choices, true) ? strtolower((string) $current) : 'custom') === 'custom';
@endphp
<h1>Diseño · {{ $restaurant->name }}</h1>
<p class="muted">Lo que puede ajustar usted mismo. La vista previa de la derecha es la página real, pero no cuenta visitas ni guarda respuestas. Para un cambio de diseño más grande (otra paleta, otras letras), escríbanos.</p>

<p class="mobile-preview"><a class="btn small secondary" href="{{ route('admin.design.preview', $restaurant) }}" target="_blank" rel="noopener">Ver la vista previa ↗</a></p>

<div class="design">
<div>
    <section>
        <h2>Fotos</h2>
        <div class="imgrow">
            <div class="thumb" @if (! empty($b['hero_image'])) style="background-image:url('{{ $b['hero_image'] }}')" @endif>@if (empty($b['hero_image']))Sin foto: encabezado de color @endif</div>
            <div>
                <b>Foto del encabezado</b>
                <p class="muted" style="margin:.2rem 0 .5rem">Una foto horizontal o cuadrada del lugar, la comida o un mural. La ajustamos y comprimimos para que cargue rápido.</p>
                <form method="post" action="{{ route('admin.design.upload', [$restaurant, 'hero']) }}" enctype="multipart/form-data" class="inline">
                    @csrf
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required aria-label="Foto del encabezado">
                    <button type="submit" class="small">Subir foto</button>
                </form>
                @if (! empty($b['hero_image']))
                <form method="post" action="{{ route('admin.design.remove', [$restaurant, 'hero']) }}" style="margin-top:.4rem" onsubmit="return confirm('¿Quitar la foto del encabezado?')">@csrf<button type="submit" class="small secondary">Quitar foto</button></form>
                @endif
            </div>
        </div>
        <div class="imgrow">
            <div class="thumb logo" @if (! empty($b['logo'])) style="background-image:url('{{ $b['logo'] }}')" @endif>@if (empty($b['logo']))<span style="color:#fff4d6">{{ $badge ? implode(' ', $badge) : $restaurant->name }}</span>@endif</div>
            <div>
                <b>Logo</b>
                <p class="muted" style="margin:.2rem 0 .5rem">Mejor en PNG con fondo transparente. Sin logo se muestra {{ $badge ? '«'.implode(' ', $badge).'» en un círculo' : 'el nombre' }}.</p>
                <form method="post" action="{{ route('admin.design.upload', [$restaurant, 'logo']) }}" enctype="multipart/form-data" class="inline">
                    @csrf
                    <input type="file" name="image" accept="image/png,image/webp,image/jpeg" required aria-label="Logo">
                    <button type="submit" class="small">Subir logo</button>
                </form>
                @if (! empty($b['logo']))
                <form method="post" action="{{ route('admin.design.remove', [$restaurant, 'logo']) }}" style="margin-top:.4rem" onsubmit="return confirm('¿Quitar el logo?')">@csrf<button type="submit" class="small secondary">Quitar logo</button></form>
                @endif
            </div>
        </div>
    </section>

    <form method="post" action="{{ route('admin.design.update', $restaurant) }}">
        @csrf
        <section>
            <h2>Color principal</h2>
            <p class="muted">El del botón del menú, la respuesta elegida en la encuesta y el selector de idioma. El texto encima se pone negro o blanco solo, para que se lea.</p>
            <div class="swatches" role="radiogroup" aria-label="Color principal">
                @foreach ($choices as $c)
                    <label class="sw" title="{{ $c }}"><input type="radio" name="color" value="{{ $c }}" @checked(! $customOn && old('color', strtolower((string) $current)) === $c)><i style="background:{{ $c }}"></i></label>
                @endforeach
                <label class="sw" title="Otro color"><input type="radio" name="color" value="custom" @checked($customOn) id="color-custom"><i style="background:conic-gradient(red,yellow,lime,cyan,blue,magenta,red)"></i></label>
                <label class="sw" style="font-size:.9rem;color:var(--muted)">Otro:
                    <input type="color" name="custom_color" value="{{ old('custom_color', Theme::isHex($current) ? $current : '#f5b700') }}" oninput="document.getElementById('color-custom').checked=true" aria-label="Elegir otro color">
                </label>
            </div>
        </section>

        <section>
            <h2>Estilo</h2>
            <div class="grid2">
                <div>
                    <label>Modo</label>
                    <div class="opts">
                        @foreach ($modes as $k => $label)
                            <label class="opt"><input type="radio" name="mode" value="{{ $k }}" @checked(old('mode', $mode) === $k)><span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label>Bordes y separadores</label>
                    <div class="opts">
                        @foreach (Theme::EDGES as $k => $label)
                            <label class="opt"><input type="radio" name="edge" value="{{ $k }}" @checked(old('edge', $edge) === $k)><span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label for="tagline">Frase bajo el logo (opcional)</label>
                    <input id="tagline" name="tagline" maxlength="60" value="{{ old('tagline', $b['tagline'] ?? '') }}" placeholder="TACOS | MARISQUERÍA | BAR">
                </div>
                <div>
                    <label for="hero_position">Parte de la foto que se ve</label>
                    <select id="hero_position" name="hero_position" @disabled(empty($b['hero_image']))>
                        @foreach (Theme::POSITIONS as $k => $label)
                            <option value="{{ $k }}" @selected(old('hero_position', $b['hero_position'] ?? '50% 40%') === $k)>{{ $label }}</option>
                        @endforeach
                        @if (! empty($b['hero_position']) && ! isset(Theme::POSITIONS[$b['hero_position']]))
                            <option value="" selected>Como la dejó el diseñador</option>
                        @endif
                    </select>
                </div>
            </div>
            <p style="margin:1rem 0 0"><button type="submit">Guardar diseño</button></p>
        </section>
    </form>

    @if ($restaurant->branding_original)
    <section>
        <h2>Diseño original</h2>
        <p class="muted">{{ $changed ? 'Hizo cambios al diseño que le entregamos.' : 'La página tiene el diseño que le entregamos.' }} Restaurar regresa fotos, logo, colores y estilo a ese diseño.</p>
        <form method="post" action="{{ route('admin.design.restore', $restaurant) }}" onsubmit="return confirm('¿Regresar al diseño original? Se pierden los cambios de esta página.')">
            @csrf
            <button type="submit" class="secondary" @disabled(! $changed)>Restaurar diseño original</button>
        </form>
    </section>
    @endif
</div>

<div class="phone-col">
    <div class="phone"><iframe src="{{ route('admin.design.preview', $restaurant) }}" title="Vista previa de la página" loading="lazy"></iframe></div>
    <p class="muted"><a href="{{ route('admin.design.preview', $restaurant) }}" target="_blank" rel="noopener">Abrir la vista previa en otra pestaña</a></p>
</div>
</div>
@endsection
