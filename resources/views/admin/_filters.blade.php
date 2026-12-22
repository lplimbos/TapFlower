{{-- Filter bar of Inicio and Meseros. $filter: App\Support\StatsFilter; $route; $extra: other
     parameters to keep; $sorts / $sort: optional "Ordenar por". --}}
@php
    $extra = $extra ?? [];
    $sorts = $sorts ?? [];
@endphp
<div class="filters">
    @if ($filter->branches->count() > 1)
    <nav class="tabs" aria-label="Sucursal">
        <a href="{{ route($route, [$restaurant] + $filter->query(['sucursal' => null, 'mesero' => null]) + $extra) }}" @class(['on' => ! $filter->branch]) @if (! $filter->branch) aria-current="true" @endif>Todas las sucursales</a>
        @foreach ($filter->branches as $b)
            @php($on = $filter->branch?->id === $b->id)
            <a href="{{ route($route, [$restaurant] + $filter->query(['sucursal' => $b->slug, 'mesero' => null]) + $extra) }}" @class(['on' => $on]) @if ($on) aria-current="true" @endif>{{ $b->name }}</a>
        @endforeach
    </nav>
    @endif
    <form method="get" action="{{ route($route, $restaurant) }}">
        @if ($filter->branch)<input type="hidden" name="sucursal" value="{{ $filter->branch->slug }}">@endif
        <div><label for="f-periodo">Periodo</label>
            <select id="f-periodo" name="periodo" onchange="this.form.submit()">
                @foreach ($filter::PERIODS as $key => $label)<option value="{{ $key }}" @selected($filter->period === $key)>{{ $label }}</option>@endforeach
            </select></div>
        @if ($filter->period === 'fechas')
            <div><label for="f-desde">Desde</label><input id="f-desde" type="date" name="desde" value="{{ $filter->start->toDateString() }}" max="{{ now($filter->start->getTimezone())->toDateString() }}"></div>
            <div><label for="f-hasta">Hasta</label><input id="f-hasta" type="date" name="hasta" value="{{ $filter->end->subDay()->toDateString() }}" max="{{ now($filter->start->getTimezone())->toDateString() }}"></div>
        @endif
        @if ($filter->waiters->isNotEmpty())
            <div><label for="f-mesero">Mesero</label>
                <select id="f-mesero" name="mesero" onchange="this.form.submit()">
                    <option value="">Todos</option>
                    @foreach ($filter->waiters as $w)<option value="{{ $w->id }}" @selected($filter->waiter?->id === $w->id)>{{ $w->name }}{{ $w->active ? '' : ' (inactivo)' }}</option>@endforeach
                </select></div>
        @endif
        @if ($sorts)
            <div><label for="f-orden">Ordenar por</label>
                <select id="f-orden" name="orden" onchange="this.form.submit()">
                    @foreach ($sorts as $key => $label)<option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>@endforeach
                </select></div>
        @endif
        @if ($filter->period === 'fechas')<div class="go"><button type="submit">Aplicar</button></div>@else<noscript><button type="submit">Aplicar</button></noscript>@endif
    </form>
</div>
