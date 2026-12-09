@extends('admin.layout')
@section('title', 'Tarjetas')
@section('content')
<h1>Lotes de tarjetas</h1>

<section>
    <h2>Nuevo lote</h2>
    @unless ($worksHere)
    <div class="error" role="alert"><span>Este servidor no es el de las tarjetas. Sus URL apuntan a <code>{{ $baseUrl }}</code>, pero se guardarían en la base de datos de este servidor: impresas, no funcionarían. Cree los lotes en producción.</span></div>
    @endunless
    <form method="post" action="{{ route('admin.cards.store') }}">
        @csrf
        <div class="row">
            <div>
                <label for="restaurant_id">Restaurante</label>
                <select id="restaurant_id" name="restaurant_id" required>
                    @foreach ($restaurants as $r)
                        <option value="{{ $r->id }}" @selected(old('restaurant_id') ? old('restaurant_id') == $r->id : session('admin.restaurant') === $r->slug)>{{ $r->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="count">Cantidad de tarjetas</label>
                <input id="count" name="count" type="number" min="1" max="{{ $maxBatch }}" value="{{ old('count', 50) }}" required>
            </div>
            <div style="flex:0 0 auto"><button type="submit" @disabled(! $worksHere)>Crear lote</button></div>
        </div>
        <p class="muted">Las tarjetas nuevas abren la página del restaurante sin mesero asignado. Asignar meseros después es un cambio de datos, no una reimpresión. Las URL apuntan a <code>{{ $baseUrl }}</code>.</p>
    </form>
</section>

<section>
    <h2>Lotes</h2>
    @if ($batches->isEmpty())
        <p class="muted">Todavía no hay lotes.</p>
    @else
        <table>
            <thead><tr><th>Lote</th><th>Restaurante</th><th>Tarjetas</th><th>Revisadas</th><th></th></tr></thead>
            <tbody>
            @foreach ($batches as $b)
                <tr>
                    <td class="mono">{{ $b->batch }}</td>
                    <td>{{ $b->restaurant?->name ?? '—' }}</td>
                    <td>{{ $b->total }}</td>
                    <td>{{ $b->checked }} / {{ $b->total }}</td>
                    <td style="white-space:nowrap">
                        <a class="btn" href="{{ route('admin.cards.zip', $b->batch) }}">Zip imprenta</a>
                        <a class="btn secondary" href="{{ route('admin.cards.sheet', $b->batch) }}" target="_blank">Hoja de prueba</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <p class="muted">El zip trae los QR (SVG), <code>imprenta.csv</code>, <code>chips.csv</code> (URL para cada chip), la hoja de prueba y un LEEME con instrucciones.</p>
    @endif
</section>
@endsection
