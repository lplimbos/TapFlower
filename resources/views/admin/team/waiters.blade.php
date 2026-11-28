@extends('admin.layout')
@section('title', 'Equipo')
@section('content')
<h1>Equipo · {{ $restaurant->name }}</h1>

<section>
    <h2>Agregar mesero</h2>
    <form method="post" action="{{ route('admin.team.store', $restaurant) }}">
        @csrf
        <div class="row">
            <div><label for="name">Nombre (como lo verá el dueño en los reportes)</label><input id="name" name="name" maxlength="80" value="{{ old('name') }}" required></div>
            @if ($branches->count() > 1)
            <div>
                <label for="branch_id">Sucursal</label>
                <select id="branch_id" name="branch_id">
                    @foreach ($branches as $b)<option value="{{ $b->id }}" @selected(old('branch_id', $restaurant->defaultBranch()?->id) == $b->id)>{{ $b->name }}</option>@endforeach
                </select>
            </div>
            @endif
            <div style="flex:0 0 auto"><button type="submit">Agregar</button></div>
        </div>
    </form>
</section>

<section>
    <h2>Meseros</h2>
    @if ($waiters->isEmpty())
        <p class="muted">Todavía no hay meseros. Las tarjetas funcionan igual sin mesero: abren la página del restaurante y sus visitas cuentan como «Sin mesero asignado».</p>
    @else
    <table>
        <thead><tr><th>Nombre</th>@if ($branches->count() > 1)<th>Sucursal</th>@endif<th>Activo</th><th>Tarjetas</th><th></th></tr></thead>
        <tbody>
        @foreach ($waiters as $w)
            <tr @style(['opacity:.6' => ! $w->active])>
                <td><input name="name" form="w{{ $w->id }}" value="{{ $w->name }}" maxlength="80" required aria-label="Nombre"></td>
                @if ($branches->count() > 1)
                <td>
                    <select name="branch_id" form="w{{ $w->id }}" aria-label="Sucursal">
                        @foreach ($branches as $b)<option value="{{ $b->id }}" @selected($w->branch_id == $b->id)>{{ $b->name }}</option>@endforeach
                    </select>
                </td>
                @endif
                <td><input type="hidden" name="active" value="0" form="w{{ $w->id }}"><input type="checkbox" name="active" value="1" form="w{{ $w->id }}" @checked($w->active) style="width:auto" aria-label="Activo"></td>
                <td class="mono">
                    @forelse ($cards->get($w->id, collect()) as $c)<span class="pill">{{ $c->code }}</span> @empty<span class="muted">—</span>@endforelse
                </td>
                <td style="text-align:right">
                    <form id="w{{ $w->id }}" method="post" action="{{ route('admin.team.update', [$restaurant, $w]) }}">@csrf<button type="submit" class="small secondary">Guardar</button></form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="muted">Cambiar de sucursal mueve también sus tarjetas. Desactivar a un mesero deja sus tarjetas sin mesero (siguen funcionando). Las visitas y respuestas pasadas se quedan con quien tenía la tarjeta en ese momento.</p>
    @endif
</section>
@endsection
