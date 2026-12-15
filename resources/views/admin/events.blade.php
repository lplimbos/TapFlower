@extends('admin.layout')
@section('title', 'Eventos')
@section('head')
details.ev{border-top:1px solid var(--field-line);padding:.55rem 0}
details.ev > summary{cursor:pointer;display:flex;gap:.75rem;align-items:center;list-style:none}
details.ev > summary::-webkit-details-marker{display:none}
details.ev[open] > summary{margin-bottom:.7rem}
details.ev img,details.ev .ph{width:48px;height:48px;border-radius:10px;object-fit:cover;flex:none;background:var(--wash)}
.ev-date{font-variant-numeric:tabular-nums;white-space:nowrap;color:var(--muted);margin-left:auto}
@endsection
@section('content')
@php
    $es = fn ($v) => is_array($v) ? (string) ($v['es'] ?? '') : (string) $v;
    $en = fn ($v) => is_array($v) ? (string) ($v['en'] ?? '') : '';
    $hasSeries = $es($series['title'] ?? '') !== '';
@endphp
<h1>Eventos</h1>
<p class="muted">Lo que ve el cliente en <a href="{{ url('/'.$restaurant->slug) }}#events" target="_blank" rel="noopener">/{{ $restaurant->slug }}</a>: el próximo evento arriba y los anteriores como colección. Los cambios se ven al instante.</p>


<section>
    <h2>Nombre y presentación</h2>
    <form method="post" action="{{ route('admin.events.settings', $restaurant) }}">
        @csrf
        <div class="grid2">
            <div><label for="st">Nombre de los eventos (p. ej. Santo Palomazo)</label><input id="st" name="title_es" maxlength="60" value="{{ old('title_es', $es($series['title'] ?? '')) }}" required></div>
            <div><label for="sti">En inglés (opcional)</label><input id="sti" name="title_en" maxlength="60" value="{{ old('title_en', $en($series['title'] ?? '')) }}"></div>
            <div><label for="sk">Antetítulo (p. ej. «Cada mes»)</label><input id="sk" name="kicker_es" maxlength="60" value="{{ old('kicker_es', $es($series['kicker'] ?? '')) }}"></div>
            <div><label for="ski">Antetítulo en inglés</label><input id="ski" name="kicker_en" maxlength="60" value="{{ old('kicker_en', $en($series['kicker'] ?? '')) }}"></div>
            <div><label for="si">Presentación</label><textarea id="si" name="intro_es" maxlength="300" rows="2">{{ old('intro_es', $es($series['intro'] ?? '')) }}</textarea></div>
            <div><label for="sii">Presentación en inglés</label><textarea id="sii" name="intro_en" maxlength="300" rows="2">{{ old('intro_en', $en($series['intro'] ?? '')) }}</textarea></div>
            <div><label for="sh">Hora habitual (p. ej. 19:30)</label><input id="sh" name="time" type="time" value="{{ old('time', $series['time'] ?? '') }}"></div>
        </div>
        <label style="display:flex;gap:.4rem;align-items:center;color:inherit;margin-top:.6rem"><input type="hidden" name="sample" value="0"><input type="checkbox" name="sample" value="1" @checked(old('sample', ! empty($series['sample']))) style="width:auto"> Son datos de ejemplo (se marcan como tales en la página)</label>
        <div style="margin-top:.75rem"><button type="submit">Guardar</button></div>
    </form>
</section>

<section>
    <h2>Fechas <span class="pill off">{{ count($editions) }}</span></h2>
    @forelse ($editions as $ed)
    <details class="ev" id="e-{{ $ed['uid'] }}">
        <summary>
            @if (! empty($ed['photo']))<img src="{{ $ed['photo'] }}" alt="" width="48" height="48" loading="lazy">@else<span class="ph" aria-hidden="true"></span>@endif
            <span><b>{{ $es($ed['burger'] ?? '') }}</b>@if (! empty($ed['chef'])) · {{ $ed['chef'] }}@endif
                @if (($ed['date'] ?? '') >= $today)<span class="pill">Próximo</span>@endif</span>
            <span class="ev-date">{{ $ed['date'] ?? '' }}</span>
        </summary>
        <form method="post" action="{{ route('admin.events.update', [$restaurant, $ed['uid']]) }}" enctype="multipart/form-data">
            @csrf
            @include('admin.events._fields', ['ed' => $ed, 'k' => $ed['uid']])
            <div style="margin-top:.6rem"><button type="submit">Guardar evento</button></div>
        </form>
        <form method="post" action="{{ route('admin.events.destroy', [$restaurant, $ed['uid']]) }}" onsubmit="return confirm('¿Borrar este evento?')" style="margin-top:.5rem">@csrf<button type="submit" class="small danger">Borrar</button></form>
    </details>
    @empty
        <p class="muted">Todavía no hay fechas.</p>
    @endforelse
</section>

<section>
    <h2>Agregar fecha</h2>
    @if ($hasSeries)
    <form method="post" action="{{ route('admin.events.store', $restaurant) }}" enctype="multipart/form-data">
        @csrf
        @include('admin.events._fields', ['ed' => null, 'k' => 'new'])
        <div style="margin-top:.6rem"><button type="submit">Agregar evento</button></div>
    </form>
    @else
        <p class="muted">Primero ponga el nombre de los eventos (arriba).</p>
    @endif
</section>
@endsection
