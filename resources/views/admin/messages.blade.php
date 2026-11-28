@extends('admin.layout')
@section('title', 'Mensajes')
@section('content')
@php($tz = $restaurant->timezone ?: 'America/Mexico_City')
<h1>Mensajes para el gerente · {{ $restaurant->name }}</h1>

<div class="tabs">
    <a href="{{ route('admin.messages', [$restaurant, 'ver' => 'pendientes']) }}" @class(['on' => $filter === 'pendientes'])>Pendientes ({{ $pending }})</a>
    <a href="{{ route('admin.messages', [$restaurant, 'ver' => 'todos']) }}" @class(['on' => $filter === 'todos'])>Todos</a>
</div>

@forelse ($messages as $m)
<section @style(['opacity:.7' => $m->handled_at])>
    <div class="muted" style="margin-bottom:.4rem">
        {{ $m->created_at->timezone($tz)->locale('es')->isoFormat('ddd D MMM YYYY, HH:mm') }}
        @if ($m->branch) · {{ $m->branch->name }}@endif
        · {{ $m->waiter?->name ?? 'Sin mesero asignado' }}
        @if ($m->locale === 'en') · en inglés @endif
        @if ($m->handled_at) · <span class="pill ok">Atendido {{ $m->handled_at->timezone($tz)->locale('es')->isoFormat('D MMM') }}</span>@endif
    </div>
    <div style="white-space:pre-wrap;font-size:1.05rem;line-height:1.5;margin-bottom:.6rem">{{ $m->message }}</div>
    <div style="margin-bottom:.75rem">
        @if ($m->contact_name || $m->contact_phone || $m->contact_email)
            <strong>Contacto:</strong> {{ $m->contact_name ?: 'Sin nombre' }}
            @if ($m->contact_phone) · <a href="tel:{{ preg_replace('/[^0-9+]/', '', $m->contact_phone) }}">{{ $m->contact_phone }}</a>
                · <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $m->contact_phone) }}" target="_blank" rel="noopener">WhatsApp</a>@endif
            @if ($m->contact_email) · <a href="mailto:{{ $m->contact_email }}">{{ $m->contact_email }}</a>@endif
        @else
            <span class="muted">Sin datos de contacto (anónimo).</span>
        @endif
    </div>
    <form method="post" action="{{ route('admin.messages.update', [$restaurant, $m->id]) }}" class="row">
        @csrf
        <input type="hidden" name="handled" value="{{ $m->handled_at ? 0 : 1 }}">
        <div><label for="note{{ $m->id }}">Nota interna (qué se hizo)</label><input id="note{{ $m->id }}" name="note" maxlength="500" value="{{ $m->handled_note }}"></div>
        <div style="flex:0 0 auto"><button type="submit" class="{{ $m->handled_at ? 'secondary' : '' }}">{{ $m->handled_at ? 'Volver a pendiente' : 'Marcar como atendido' }}</button></div>
    </form>
</section>
@empty
<p class="muted">{{ $filter === 'pendientes' ? 'No hay mensajes pendientes.' : 'Todavía no hay mensajes.' }}</p>
@endforelse

{{ $messages->links() }}
<p class="muted">Los mensajes y datos de contacto se guardan 12 meses (aviso de privacidad). Úselos solo para responder al cliente.</p>
@endsection
