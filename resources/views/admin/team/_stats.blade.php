@php
    $num = fn ($n) => \App\Services\Reports\WeeklyReport::num($n);
    $min = \App\Services\Reports\WeeklyReport::MIN_SAMPLE;
    $named = collect($stats)->whereNotNull('id');
    $most = $named->where('visits', '>', 0)->sortByDesc('visits')->first();
    $reviews = $named->where('review_clicks', '>', 0)->sortByDesc('review_clicks')->first();
    $best = $named->where('ratings', '>=', $min)->sortByDesc(fn ($r) => [$r['rating_avg'], $r['ratings']])->first();
    // Bars compare waiters with each other; the "no waiter" row doesn't set the scale.
    $top = max(1, (int) $named->max('visits'));
    $checks = $named->map(fn ($r) => ['name' => $r['name'], 'why' => \App\Services\Reports\WeeklyReport::reviewReasons($r)])->filter(fn ($c) => $c['why']);
@endphp
<section>
    <h2>Cómo va cada mesero</h2>
    <div class="tabs">
        @foreach ($periods as $n)
            <a href="{{ route('admin.team', [$restaurant, 'dias' => $n]) }}" @class(['on' => $days === $n]) @if ($days === $n) aria-current="true" @endif>Últimos {{ $n }} días</a>
        @endforeach
    </div>

    @if (collect($stats)->sum('visits') + collect($stats)->sum('messages') + collect($stats)->sum('responses') === 0)
        <p class="muted">Todavía no hay visitas en estos {{ $days }} días. En cuanto los clientes toquen o escaneen las tarjetas, aquí aparece cada mesero.</p>
    @else
        <div class="tops">
            <div><small>Más visitas</small><b>{{ $most['name'] ?? '—' }}</b><span>{{ $most ? $most['visits'].' '.($most['visits'] === 1 ? 'visita' : 'visitas') : 'Sin visitas' }}</span></div>
            <div><small>Más clics a reseñas</small><b>{{ $reviews['name'] ?? '—' }}</b><span>{{ $reviews ? (\App\Services\Reports\ReportLabels::reviewSplit($reviews['review_sites'] ?? []) ?: $reviews['review_clicks'].' '.($reviews['review_clicks'] === 1 ? 'clic' : 'clics')) : 'Sin clics todavía' }}</span></div>
            <div><small>Mejor calificación</small><b>{{ $best['name'] ?? '—' }}</b><span>{{ $best ? $num($best['rating_avg']).' ★ en '.$best['ratings'] : "Hacen falta {$min} calificaciones" }}</span></div>
        </div>

        <div style="overflow-x:auto">
        <table class="stats">
            <thead><tr><th>Mesero</th><th>Visitas</th><th title="Veces que un cliente abrió Google, TripAdvisor u otra página de reseñas, por sitio">Clics a reseñas</th><th>Calificación</th><th title="Clientes que dijeron que el mesero se presentó con su nombre">Se presentó</th><th>Mensajes</th></tr></thead>
            <tbody>
            @foreach ($stats as $s)
                <tr @class(['none' => $s['id'] === null])>
                    <td><b>{{ $s['name'] }}</b>@if ($s['branch'])<br><span class="muted">{{ $s['branch'] }}</span>@endif</td>
                    <td class="visits">
                        <b>{{ $s['visits'] }}</b>
                        @if ($s['id'] !== null)<span class="bar" aria-hidden="true"><i style="width:{{ round(100 * $s['visits'] / $top) }}%"></i></span>@else<br>@endif
                        @php($link = $s['visits'] - $s['tap'] - $s['scan'])
                        @if ($s['visits'])<span class="muted">{{ implode(' · ', array_filter([$s['tap'] ? $s['tap'].' NFC' : null, $s['scan'] ? $s['scan'].' QR' : null, $link ? $link.' por enlace' : null])) }}</span>@endif
                    </td>
                    <td>{{ $s['review_clicks'] }}@if ($s['review_clicks'] && ! empty($s['review_sites']))<br><span class="muted">{{ \App\Services\Reports\ReportLabels::reviewSplit($s['review_sites']) }}</span>@endif
                        @php($why = $s['id'] !== null ? \App\Services\Reports\WeeklyReport::reviewReasons($s) : [])
                        @if ($why)<br><span class="pill" title="{{ implode('; ', $why) }}">{{ ($s['review_flags']['flagged'] ?? 0) ? $s['review_flags']['flagged'].' por revisar' : 'Por revisar' }}</span>@endif</td>
                    <td>
                        @if ($s['ratings'])
                            <span @class(['pill', 'bad' => $s['ratings'] >= $min && $s['rating_avg'] < \App\Services\Reports\WeeklyReport::LOW_AVERAGE, 'ok' => $s['ratings'] >= $min && $s['rating_avg'] >= \App\Services\Reports\WeeklyReport::LOW_AVERAGE, 'off' => $s['ratings'] < $min])>{{ $num($s['rating_avg']) }} ★</span>
                            <span class="muted">({{ $s['ratings'] }})</span>
                        @else <span class="muted">—</span> @endif
                    </td>
                    <td>
                        @if ($s['intro_answers']) {{ round(100 * $s['intro_yes_share']) }}% <span class="muted">({{ $s['intro_answers'] }})</span>
                        @else <span class="muted">—</span> @endif
                    </td>
                    <td>{{ $s['messages'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        <p class="muted">Entre paréntesis: cuántas respuestas. Con menos de {{ $min }} calificaciones el promedio sale en gris, porque todavía dice poco.</p>

        @if ($checks->isNotEmpty())
            <h3>Clics a reseñas por revisar</h3>
            <ul>
                @foreach ($checks as $c)
                    <li><b>{{ $c['name'] }}</b>: {{ implode('; ', $c['why']) }}.</li>
                @endforeach
            </ul>
            <p class="muted">Puede ser el mesero tocando o escaneando su propia tarjeta para sumar clics a reseñas. No se bloquea ni se descuenta nada: los clics siguen contando, aquí solo se señalan. Un teléfono se reconoce por un número al azar guardado en el navegador, sin nombre ni datos personales.</p>
        @endif
    @endif
</section>
