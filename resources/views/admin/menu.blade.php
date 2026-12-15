@extends('admin.layout')
@section('title', 'Menú')
@section('head')
.mn-row{display:flex;gap:.75rem;align-items:center;min-width:0}
.mn-row img,.mn-row .ph{width:48px;height:48px;border-radius:10px;object-fit:cover;flex:none;background:var(--wash)}
.mn-row b{font-weight:650}
.mn-row .pr{margin-left:auto;font-weight:650;white-space:nowrap}
details.dish{border-top:1px solid var(--field-line);padding:.55rem 0}
details.dish > summary{cursor:pointer;list-style:none}
details.dish > summary::-webkit-details-marker{display:none}
details.dish[open] > summary{margin-bottom:.7rem}
details.add > summary{cursor:pointer;font-weight:650;color:var(--heading);margin-top:.8rem}
.acts-inline{display:flex;gap:.4rem;flex-wrap:wrap;margin-top:.6rem}
.acts-inline form{margin:0}
@endsection
@section('content')
@php
    $es = fn ($v) => is_array($v) ? (string) ($v['es'] ?? '') : (string) $v;
    $en = fn ($v) => is_array($v) ? (string) ($v['en'] ?? '') : '';
    $price = fn ($p) => $p === null || $p === '' ? '' : (preg_match('/^\d+(\.\d{1,2})?$/', (string) $p) ? '$'.$p : (string) $p);
    $last = count($sections) - 1;
@endphp
<h1>Menú</h1>
<p class="muted">Lo que ve el cliente en <a href="{{ url('/'.$restaurant->slug) }}#menu" target="_blank" rel="noopener">/{{ $restaurant->slug }}</a>. Los cambios se ven al instante.</p>

<section>
    <h2>Cómo se muestra</h2>
    <form method="post" action="{{ route('admin.menu.mode', $restaurant) }}">
        @csrf
        <label style="display:flex;gap:.5rem;align-items:center;color:inherit"><input type="radio" name="mode" value="page" @checked(old('mode', $mode) === 'page') style="width:auto"> En la página: las secciones y platillos de abajo</label>
        <label style="display:flex;gap:.5rem;align-items:center;color:inherit;margin-top:.35rem"><input type="radio" name="mode" value="link" @checked(old('mode', $mode) === 'link') style="width:auto"> Botón a un menú externo (su sitio, un PDF…)</label>
        <div style="margin-top:.6rem"><label for="menu-link">Enlace del menú externo (con el menú en la página es opcional: aparece como «Ver el menú completo»)</label>
            <input id="menu-link" name="menu" type="text" inputmode="url" maxlength="500" placeholder="https://… o /brand/{{ $restaurant->slug }}/menu.pdf" value="{{ old('menu', $menuLink) }}"></div>
        <div style="margin-top:.75rem"><button type="submit">Guardar</button></div>
    </form>
</section>

@foreach ($sections as $si => $sec)
<section @style(['opacity:.7' => ! empty($sec['hidden'])])>
    <h2>{{ $es($sec['title'] ?? '') }} @if (! empty($sec['hidden']))<span class="pill off">Oculta</span>@endif <span class="pill off">{{ count($sec['items'] ?? []) }} platillos</span></h2>
    @if ($es($sec['note'] ?? '') !== '')<p class="muted">{{ $es($sec['note']) }}</p>@endif

    @foreach (($sec['items'] ?? []) as $ii => $item)
    <details class="dish" id="p-{{ $item['uid'] }}">
        <summary class="mn-row">
            @if (! empty($item['photo']))<img src="{{ $item['photo'] }}" alt="" width="48" height="48" loading="lazy">@else<span class="ph" aria-hidden="true"></span>@endif
            <span><b>{{ $es($item['name'] ?? '') }}</b>
                @if (! empty($item['sold_out']))<span class="pill bad">Agotado</span>@endif
                @if (! empty($item['hidden']))<span class="pill off">Oculto</span>@endif
                @if ($es($item['tag'] ?? '') !== '')<span class="pill">{{ $es($item['tag']) }}</span>@endif
            </span>
            <span class="pr">{{ $price($item['price'] ?? null) }}</span>
        </summary>
        <form method="post" action="{{ route('admin.menu.items.update', [$restaurant, $item['uid']]) }}" enctype="multipart/form-data">
            @csrf
            @include('admin.menu._item-fields', ['item' => $item, 'k' => $item['uid']])
            <div class="row" style="margin-top:.6rem">
                @if (count($sections) > 1)
                <div style="flex:0 1 16rem"><label for="ms{{ $item['uid'] }}">Sección</label>
                    <select id="ms{{ $item['uid'] }}" name="section">@foreach ($sections as $s2)<option value="{{ $s2['id'] }}" @selected($s2['id'] === $sec['id'])>{{ $es($s2['title'] ?? '') }}</option>@endforeach</select></div>
                @endif
                <div style="flex:0 0 auto;margin-left:auto"><button type="submit">Guardar platillo</button></div>
            </div>
        </form>
        <div class="acts-inline">
            @if ($ii > 0)<form method="post" action="{{ route('admin.menu.items.move', [$restaurant, $item['uid']]) }}">@csrf<input type="hidden" name="dir" value="up"><button type="submit" class="small secondary">Subir</button></form>@endif
            @if ($ii < count($sec['items']) - 1)<form method="post" action="{{ route('admin.menu.items.move', [$restaurant, $item['uid']]) }}">@csrf<input type="hidden" name="dir" value="down"><button type="submit" class="small secondary">Bajar</button></form>@endif
            <form method="post" action="{{ route('admin.menu.items.destroy', [$restaurant, $item['uid']]) }}" onsubmit="return confirm('¿Borrar este platillo del menú?')">@csrf<button type="submit" class="small danger">Borrar</button></form>
        </div>
    </details>
    @endforeach

    <details class="add">
        <summary>Agregar platillo a {{ $es($sec['title'] ?? '') }}</summary>
        <form method="post" action="{{ route('admin.menu.items.store', [$restaurant, $sec['id']]) }}" enctype="multipart/form-data" style="margin-top:.6rem">
            @csrf
            @include('admin.menu._item-fields', ['item' => null, 'k' => 'new-'.$sec['id']])
            <div style="margin-top:.6rem"><button type="submit">Agregar platillo</button></div>
        </form>
    </details>

    <details class="add">
        <summary>Editar la sección</summary>
        <form method="post" action="{{ route('admin.menu.sections.update', [$restaurant, $sec['id']]) }}" style="margin-top:.6rem">
            @csrf
            <div class="grid2">
                <div><label for="st{{ $si }}">Nombre de la sección</label><input id="st{{ $si }}" name="title_es" maxlength="60" value="{{ $es($sec['title'] ?? '') }}" required></div>
                <div><label for="sti{{ $si }}">En inglés</label><input id="sti{{ $si }}" name="title_en" maxlength="60" value="{{ $en($sec['title'] ?? '') }}"></div>
                <div><label for="sn{{ $si }}">Nota (opcional)</label><input id="sn{{ $si }}" name="note_es" maxlength="200" value="{{ $es($sec['note'] ?? '') }}"></div>
                <div><label for="sni{{ $si }}">Nota en inglés</label><input id="sni{{ $si }}" name="note_en" maxlength="200" value="{{ $en($sec['note'] ?? '') }}"></div>
            </div>
            <label style="display:flex;gap:.4rem;align-items:center;color:inherit;margin-top:.6rem"><input type="hidden" name="hidden" value="0"><input type="checkbox" name="hidden" value="1" @checked(! empty($sec['hidden'])) style="width:auto"> Ocultar la sección completa</label>
            <div style="margin-top:.6rem"><button type="submit">Guardar sección</button></div>
        </form>
        <div class="acts-inline">
            @if ($si > 0)<form method="post" action="{{ route('admin.menu.sections.move', [$restaurant, $sec['id']]) }}">@csrf<input type="hidden" name="dir" value="up"><button type="submit" class="small secondary">Subir sección</button></form>@endif
            @if ($si < $last)<form method="post" action="{{ route('admin.menu.sections.move', [$restaurant, $sec['id']]) }}">@csrf<input type="hidden" name="dir" value="down"><button type="submit" class="small secondary">Bajar sección</button></form>@endif
            <form method="post" action="{{ route('admin.menu.sections.destroy', [$restaurant, $sec['id']]) }}" onsubmit="return confirm('¿Borrar la sección y sus {{ count($sec['items'] ?? []) }} platillos?')">@csrf<button type="submit" class="small danger">Borrar sección</button></form>
        </div>
    </details>
</section>
@endforeach

<section>
    <h2>Agregar sección</h2>
    <form method="post" action="{{ route('admin.menu.sections.store', $restaurant) }}">
        @csrf
        <div class="grid2">
            <div><label for="ns">Nombre (p. ej. Bebidas)</label><input id="ns" name="title_es" maxlength="60" required></div>
            <div><label for="nsi">En inglés (opcional)</label><input id="nsi" name="title_en" maxlength="60"></div>
        </div>
        <div style="margin-top:.6rem"><button type="submit">Agregar sección</button></div>
    </form>
</section>
@endsection
