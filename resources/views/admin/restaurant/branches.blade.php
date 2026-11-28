@extends('admin.layout')
@section('title', 'Sucursales')
@section('content')
@use('App\Http\Controllers\Admin\RestaurantController', 'RC')
<h1>Sucursales · {{ $restaurant->name }}</h1>
<p class="muted">La sucursal principal es la que abre /{{ $restaurant->slug }} y la de las tarjetas sin mesero. Una sucursal sin enlaces de reseña propios muestra los de la principal.</p>

@foreach ($branches as $b)
<section @style(['opacity:.65' => ! $b->active])>
    <h2>{{ $b->name }} @if ($b->is_default)<span class="pill">Principal</span>@endif @unless ($b->active)<span class="pill off">Desactivada</span>@endunless</h2>
    <form method="post" action="{{ route('admin.branches.update', [$restaurant, $b]) }}">
        @csrf
        <div class="grid2">
            <div><label for="n{{ $b->id }}">Nombre</label><input id="n{{ $b->id }}" name="name" maxlength="80" value="{{ $b->name }}" required></div>
            <div><label for="p{{ $b->id }}">Teléfono (botón «Llamar»)</label><input id="p{{ $b->id }}" name="phone" maxlength="32" value="{{ $b->phone }}" placeholder="+52 322 000 0000"></div>
            <div><label for="ae{{ $b->id }}">Dirección (español)</label><input id="ae{{ $b->id }}" name="address_es" maxlength="200" value="{{ $b->address['es'] ?? '' }}"></div>
            <div><label for="ai{{ $b->id }}">Dirección (inglés)</label><input id="ai{{ $b->id }}" name="address_en" maxlength="200" value="{{ $b->address['en'] ?? '' }}"></div>
            <div style="grid-column:1/-1"><label for="d{{ $b->id }}">Cómo llegar (enlace de Google Maps)</label><input id="d{{ $b->id }}" name="directions" type="url" maxlength="500" placeholder="https://maps.google.com/…" value="{{ $b->links['directions'] ?? '' }}"></div>
            @foreach (RC::REVIEW_SITES as $site => $label)
            <div style="grid-column:1/-1"><label for="r{{ $site }}{{ $b->id }}">{{ $label }}</label><input id="r{{ $site }}{{ $b->id }}" name="reviews[{{ $site }}]" type="url" maxlength="500" placeholder="https://…" value="{{ $b->links['reviews'][$site] ?? '' }}"></div>
            @endforeach
        </div>
        @if (! $b->is_default && $b->ownReviewLinks() === [])
            <p class="muted">Sin enlaces de reseña propios: se muestran los de la sucursal principal.</p>
        @endif
        <div class="row" style="margin-top:.75rem">
            <div style="flex:0 1 7rem"><label for="o{{ $b->id }}">Orden</label><input id="o{{ $b->id }}" type="number" name="position" min="0" max="99" value="{{ $b->position }}"></div>
            <label style="display:flex;gap:.4rem;align-items:center;color:inherit;flex:0 1 auto"><input type="hidden" name="is_default" value="0"><input type="checkbox" name="is_default" value="1" @checked($b->is_default) style="width:auto"> Principal</label>
            <label style="display:flex;gap:.4rem;align-items:center;color:inherit;flex:0 1 auto"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked($b->active) style="width:auto"> Activa</label>
            <div style="flex:0 0 auto;margin-left:auto"><button type="submit">Guardar {{ $b->name }}</button></div>
        </div>
    </form>
</section>
@endforeach

<section>
    <h2>Agregar sucursal</h2>
    <form method="post" action="{{ route('admin.branches.store', $restaurant) }}" class="row">
        @csrf
        <div><label for="new-name">Nombre</label><input id="new-name" name="name" maxlength="80" required></div>
        <div style="flex:0 0 auto"><button type="submit">Agregar</button></div>
    </form>
</section>
@endsection
