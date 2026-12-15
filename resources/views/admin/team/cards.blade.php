@extends('admin.layout')
@section('title', 'Tarjetas')
@section('content')
@php
    $holderSelect = function ($name, $selected, $form = null) use ($waiters, $branches, $perWaiter) {
        $html = '<select name="'.e($name).'"'.($form ? ' form="'.e($form).'"' : '').' aria-label="Quién la tiene">';
        if ($waiters->isNotEmpty()) {
            $html .= '<optgroup label="Mesero">';
            foreach ($waiters as $w) {
                $v = 'w:'.$w->id;
                $label = $w->name.($branches->count() > 1 && $w->branch ? ' · '.$w->branch->name : '');
                $html .= '<option value="'.$v.'"'.($selected === $v ? ' selected' : '').'>'.e($label).'</option>';
            }
            $html .= '</optgroup>';
        }
        $html .= '<optgroup label="'.($perWaiter ? 'Sin mesero' : 'Sucursal').'">';
        foreach ($branches as $b) {
            $v = 'b:'.$b->id;
            $text = $perWaiter ? 'Sin mesero'.($branches->count() > 1 ? ' · '.e($b->name) : '') : e($b->name);
            $html .= '<option value="'.$v.'"'.($selected === $v ? ' selected' : '').'>'.$text.'</option>';
        }
        return $html.'</optgroup></select>';
    };
    $default = $restaurant->defaultBranch();
    $tz = $restaurant->timezone ?: 'America/Mexico_City';
@endphp
<h1>Tarjetas</h1>

<section>
    <h2>Dar una tarjeta</h2>
    <form method="post" action="{{ route('admin.rcards.assign', $restaurant) }}">
        @csrf
        <div class="row">
            <div style="flex:0 1 9rem"><label for="code">Código impreso</label><input id="code" name="code" class="mono" maxlength="12" value="{{ old('code') }}" placeholder="K7Q2MX" autocapitalize="characters" autocomplete="off" required></div>
            <div><label>Para</label>{!! $holderSelect('holder', old('holder', $waiters->isNotEmpty() ? 'w:'.$waiters->first()->id : 'b:'.$default?->id)) !!}</div>
            <div style="flex:0 0 auto"><button type="submit">Asignar</button></div>
        </div>
        <p class="muted">Escriba el código de 6 letras impreso en la tarjeta. Reasignar es un cambio de datos: no hay que reimprimir ni reescribir el chip. @if (! $perWaiter){{ $restaurant->name }} no tiene el módulo Meseros: cada tarjeta es de una sucursal.@elseif ($waiters->isEmpty())Agregue meseros en <a href="{{ route('admin.team', $restaurant) }}">Meseros</a>.@endif</p>
    </form>
</section>

<section>
    <div class="tabs">
        @foreach (array_filter(['todas' => 'Todas', 'sin-mesero' => $perWaiter ? 'Sin mesero' : null, 'desactivadas' => 'Desactivadas']) as $k => $label)
            <a href="{{ route('admin.rcards', [$restaurant, 'ver' => $k]) }}" @class(['on' => $filter === $k])>{{ $label }} ({{ $counts[$k] }})</a>
        @endforeach
    </div>
    @if ($cards->isEmpty())
        <p class="muted">No hay tarjetas aquí. Los lotes se crean en <a href="{{ route('admin.cards') }}">Lotes</a>.</p>
    @else
    <table>
        <thead><tr><th>Código</th><th>{{ $perWaiter ? 'Quién la tiene' : 'Sucursal' }}</th><th>Uso</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        @foreach ($cards as $c)
            @php($u = $use->get($c->id))
            <tr>
                <td class="mono"><strong>{{ $c->code }}</strong><br><span class="muted">{{ $c->batch }}</span></td>
                <td>
                    @if ($c->status === 'active')
                        <div class="inline">
                            {!! $holderSelect('holder', $c->waiter_id ? 'w:'.$c->waiter_id : 'b:'.($c->branch_id ?? $default?->id), 'c'.$c->code) !!}
                            <form id="c{{ $c->code }}" method="post" action="{{ route('admin.rcards.assign', $restaurant) }}">@csrf<input type="hidden" name="code" value="{{ $c->code }}"><button type="submit" class="small secondary">Guardar</button></form>
                        </div>
                    @else
                        <span class="muted">—</span>
                    @endif
                </td>
                <td class="muted" style="white-space:nowrap">
                    @if ($u){{ $u->uses }} visitas<br>última {{ \Carbon\CarbonImmutable::parse($u->last_use, 'UTC')->setTimezone($tz)->locale('es')->isoFormat('D MMM') }}@else sin uso @endif
                </td>
                <td>
                    @if ($c->status === 'disabled')<span class="pill bad">Desactivada</span>
                    @else<span class="pill ok">Activa</span>@endif
                    @if ($c->checked_at)<br><span class="pill" title="Chip y QR revisados">Revisada</span>@endif
                </td>
                <td style="text-align:right">
                    <form method="post" action="{{ route('admin.rcards.status', [$restaurant, $c->code]) }}"
                          @if ($c->status === 'active') onsubmit="return confirm('¿Desactivar {{ $c->code }}? Dejará de abrir la página (por ejemplo, si se perdió).')" @endif>
                        @csrf
                        <input type="hidden" name="action" value="{{ $c->status === 'active' ? 'desactivar' : 'activar' }}">
                        <button type="submit" class="small {{ $c->status === 'active' ? 'secondary' : '' }}">{{ $c->status === 'active' ? 'Desactivar' : 'Activar' }}</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="muted">Desactive una tarjeta perdida o rota: deja de abrir la página y sus visitas pasadas se conservan. Una tarjeta de reemplazo sale de un lote nuevo.</p>
    @endif
</section>
@endsection
