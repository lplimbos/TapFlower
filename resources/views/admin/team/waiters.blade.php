@extends('admin.layout')
@section('title', 'Equipo')
@section('head')
.tops{display:grid;grid-template-columns:repeat(auto-fit,minmax(11rem,1fr));gap:.7rem;margin-bottom:1rem}
.tops div{background:var(--wash);border-radius:var(--r-md);padding:.75rem .95rem;display:flex;flex-direction:column;gap:.1rem}
.tops small{font-size:.84rem;font-weight:600;color:var(--muted)}
.tops b{font-family:var(--serif);font-size:1.35rem;color:var(--heading);overflow-wrap:anywhere;line-height:1.2}
.tops span{font-size:.86rem;color:var(--muted)}
.stats td.visits{min-width:9rem}
.stats .bar{display:block;height:5px;border-radius:3px;background:var(--wash);margin:.25rem 0;max-width:14rem}
.stats .bar i{display:block;height:100%;border-radius:3px;background:var(--sun-deep)}
.stats td .muted{font-size:.8rem}
.stats tr.none td{opacity:.7}
@endsection
@section('content')
<h1>Meseros</h1>

@if (session('new_card') && auth()->user()->is_admin && \App\Support\CardTemplate::for($restaurant))
<section>
    <h2>Tarjeta de {{ session('new_card.name') }}</h2>
    <p class="inline"><a class="btn" href="{{ route('admin.print.pdf', [$restaurant, 'codes' => [session('new_card.code')]]) }}">Descargar PDF para imprenta</a>
    <a class="btn secondary" href="{{ route('admin.print', $restaurant) }}">Ver todas las tarjetas</a></p>
</section>
@endif

@if ($waiters->isNotEmpty())
    @include('admin.team._stats')
@endif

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
            @if (auth()->user()->is_admin)
            <div>
                <label for="card">Tarjeta</label>
                <select id="card" name="card">
                    @foreach ($spares as $code)<option value="{{ $code }}" @selected(old('card', $spares->first()) === $code)>{{ $code }} (libre)</option>@endforeach
                    <option value="" @selected($spares->isEmpty())>{{ $spares->isEmpty() ? 'No hay tarjetas libres' : 'Sin tarjeta por ahora' }}</option>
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
        <thead><tr><th>Nombre</th>@if ($branches->count() > 1)<th>Sucursal</th>@endif<th>Activo</th><th>{{ auth()->user()->is_admin ? 'Tarjetas' : 'Código de su tarjeta' }}</th><th></th></tr></thead>
        <tbody>
        @php($printable = \App\Support\CardTemplate::for($restaurant) !== null)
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
                    @forelse ($cards->get($w->id, collect()) as $c)
                        @if (auth()->user()->is_admin && $printable)<a class="pill" href="{{ route('admin.print.pdf', [$restaurant, 'codes' => [$c->code]]) }}" title="Descargar PDF de la tarjeta">{{ $c->code }} ↓</a>@else<span class="pill">{{ $c->code }}</span>@endif
                    @empty<span class="muted">—</span>@endforelse
                </td>
                <td style="text-align:right">
                    <form id="w{{ $w->id }}" method="post" action="{{ route('admin.team.update', [$restaurant, $w]) }}">@csrf<button type="submit" class="small secondary">Guardar</button></form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="muted">@unless (auth()->user()->is_admin)El código de la tarjeta viene impreso en ella: así sabe de quién es cada una. @endunless Cambiar de sucursal mueve también sus tarjetas. Desactivar a un mesero deja sus tarjetas sin mesero (siguen funcionando). Las visitas y respuestas pasadas se quedan con quien tenía la tarjeta en ese momento.</p>
    @endif
</section>
@endsection
