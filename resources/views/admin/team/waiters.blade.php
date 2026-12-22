@extends('admin.layout')
@section('title', 'Equipo')
@section('head')
.tops{display:grid;grid-template-columns:repeat(auto-fit,minmax(11rem,1fr));gap:12px;margin-bottom:16px}
.tops div{background:var(--wash);border-radius:var(--r-md);padding:12px 16px;display:flex;flex-direction:column;gap:2px}
.tops small{font-size:13px;font-weight:600;color:var(--muted)}
.tops b{font-family:var(--serif);font-size:20px;color:var(--heading);overflow-wrap:anywhere;line-height:1.2}
.tops span{font-size:14px;color:var(--muted)}
@media (max-width:40rem){.tops{gap:8px}.tops div{display:grid;grid-template-columns:minmax(0,1fr) auto;padding:8px 12px;align-items:baseline}.tops small{grid-column:1/-1}.tops b{font-size:18px}}
.stats td.visits{min-width:9rem}
.stats .bar{display:block;height:5px;border-radius:3px;background:var(--wash);margin:4px 0;max-width:14rem}
.stats .bar i{display:block;height:100%;border-radius:3px;background:var(--sun-deep)}
.stats td .muted{font-size:13px}
.stats tr.none td{opacity:.7}
.stats tr.total td{background:var(--wash)}
.stats tr.total td:first-child{padding-left:var(--s2)}
@endsection
@section('content')
<div class="page-head"><div>
    <h1>Meseros</h1>
    <p class="lede">{{ implode(' · ', array_filter([$filter->title(), $filter->dates(), $filter->branch?->name])) }}</p>
</div></div>

@if (session('new_card') && auth()->user()->is_admin && \App\Support\CardTemplate::for($restaurant))
<section>
    <h2>Tarjeta de {{ session('new_card.name') }}</h2>
    <p class="inline"><a class="btn" href="{{ route('admin.print.pdf', [$restaurant, 'codes' => [session('new_card.code')]]) }}">Descargar PDF para imprenta</a>
    <a class="btn secondary" href="{{ route('admin.print', $restaurant) }}">Ver todas las tarjetas</a></p>
</section>
@endif

@if ($hasWaiters)
    @include('admin._filters', ['route' => 'admin.team', 'extra' => $sort === 'visitas' ? [] : ['orden' => $sort]])
    @include('admin.team._stats')
    @include('admin._glossary')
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
                    @foreach ($branches as $b)<option value="{{ $b->id }}" @selected(old('branch_id', $filter->branch?->id ?? $restaurant->defaultBranch()?->id) == $b->id)>{{ $b->name }}</option>@endforeach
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
    <h2>Editar meseros{{ $filter->branch ? ' de '.$filter->branch->name : '' }}</h2>
    @if ($hasWaiters && $waiters->isEmpty())
        <p class="muted">No hay meseros en esta sucursal.</p>
    @elseif ($waiters->isEmpty())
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
                <td class="codes">
                    @forelse ($cards->get($w->id, collect()) as $c)
                        @if (auth()->user()->is_admin && $printable)<a class="code" href="{{ route('admin.print.pdf', [$restaurant, 'codes' => [$c->code]]) }}" title="Descargar PDF de la tarjeta">{{ $c->code }} ↓</a>@else<span class="code">{{ $c->code }}</span>@endif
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
