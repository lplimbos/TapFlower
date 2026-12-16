@extends('admin.layout')
@section('title', 'Inicio')
@section('head')
    .lede .now{display:inline-flex;align-items:center;gap:.4rem;color:var(--ink);font-weight:600;margin-left:.6rem}
    .lede .now::before{content:"";width:.5rem;height:.5rem;border-radius:50%;background:var(--leaf);box-shadow:0 0 0 3px color-mix(in srgb,var(--leaf) 22%,transparent)}
    /* The week's numbers as one strip, read left to right like the bottom of a ticket. */
    .kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));padding:0;overflow:hidden}
    .kpi{padding:1.1rem 1.3rem 1.15rem;border-left:1px solid var(--line);min-width:0}
    .kpi:first-child{border-left:0}
    .kpi .k{font-size:.86rem;color:var(--muted);font-weight:600}
    .kpi .v{font-family:var(--serif);font-size:clamp(2rem,1.4rem + 1.4vw,2.6rem);line-height:1.05;color:var(--heading);margin:.4rem 0 .35rem;font-weight:600;letter-spacing:-.02em}
    .kpi .v small{font-size:.95rem;color:var(--muted);font-family:var(--body);font-weight:500;letter-spacing:0}
    .kpi .d{font-size:.82rem;color:var(--muted);line-height:1.35}
    .up{color:var(--leaf);font-weight:650}.down{color:var(--bad);font-weight:650}
    .kpi.alert{background:var(--bad-soft)}
    .kpi.alert .v{color:var(--bad)}
    @media (max-width:72rem){.kpis{grid-template-columns:repeat(3,minmax(0,1fr))}.kpi:nth-child(4){border-left:0}.kpi:nth-child(n+4){border-top:1px solid var(--line)}}
    @media (max-width:40rem){.kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.kpi{padding:.9rem 1rem}.kpi:nth-child(n){border-left:1px solid var(--line);border-top:1px solid var(--line)}.kpi:nth-child(odd){border-left:0}.kpi:nth-child(-n+2){border-top:0}.kpi:last-child:nth-child(odd){grid-column:1/-1}}
    .cols{display:grid;grid-template-columns:1.4fr 1fr;gap:1.1rem;margin-bottom:1.1rem;align-items:start}
    @media (max-width:60rem){.cols{grid-template-columns:1fr}}
    .cols>section,.cols>.pile>section{margin:0}
    .pile{display:flex;flex-direction:column;gap:1.1rem}
    .chart{width:100%;height:auto;display:block}
    .chart text{font:11px var(--body);fill:var(--muted)}
    .chart .val{font-weight:650;fill:var(--heading)}
    .chart .now{fill:var(--heading);font-weight:650}
    .days{display:grid;grid-template-columns:repeat(7,1fr);gap:.45rem;align-items:end;height:8.5rem;margin-top:.4rem}
    .day{display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;font-size:.78rem;color:var(--muted);gap:.3rem}
    .day i{display:block;width:100%;max-width:2.2rem;border-radius:5px 5px 2px 2px;background:var(--sun-deep);min-height:3px}
    .day.zero i{background:var(--line)}
    .day.today{color:var(--heading);font-weight:650}
    .day b{color:var(--heading);font-size:.82rem;min-height:1.1em}
    .pain{display:flex;gap:.6rem;align-items:flex-start;padding:.6rem 0;border-bottom:1px solid var(--line);font-size:.95rem}
    .pain:last-child{border-bottom:0;padding-bottom:0}
    .pain:first-of-type{padding-top:0}
    .pain::before{content:"";flex:none;width:.55rem;height:.55rem;border-radius:50%;background:var(--bad);margin-top:.5rem}
    .calm{display:flex;gap:.6rem;align-items:baseline;color:var(--ink);font-size:.95rem}
    .calm::before{content:"";flex:none;width:.55rem;height:.55rem;border-radius:50%;background:var(--leaf)}
    .wtable td{padding-top:.55rem;padding-bottom:.55rem}
    .wtable .who{display:flex;flex-direction:column;gap:.3rem;min-width:7rem}
    @media (max-width:40rem){.wtable{font-size:.88rem}.wtable th,.wtable td{padding-left:.3rem;padding-right:.3rem}.wtable .who{min-width:0}}
    .wbar{height:5px;border-radius:3px;background:var(--wash);overflow:hidden}
    .wbar i{display:block;height:100%;background:var(--sun-deep);border-radius:3px}
    .msg{padding:.8rem 0;border-bottom:1px solid var(--line)}
    .msg:first-of-type{padding-top:0}
    .msg:last-of-type{border-bottom:0}
    .msg .meta{font-size:.84rem;color:var(--muted)}
    .msg p{margin:.25rem 0 0;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
    .sec-head{display:flex;justify-content:space-between;align-items:baseline;gap:1rem;margin-bottom:.85rem}
    .sec-head h2{margin:0}
    .sec-head a{font-size:.9rem;font-weight:600;white-space:nowrap}
@endsection
@section('content')
@use('App\Services\Reports\WeeklyReport', 'WR')
@php
    $prev = $d['previous'];
    $complete = $d['period']['complete'] ?? true;
    // While the week is still running, a count can't be compared with a whole week: show last
    // week's total as a reference instead of a red arrow every Monday.
    $delta = function ($now, $before, bool $higherIsBetter = true, int $dec = 0, bool $count = true) use ($complete) {
        if ($now === null || $before === null) return '';
        if ($count && ! $complete) return 'La semana pasada: '.WR::num($before);
        $diff = round($now - $before, $dec);
        if ($diff == 0) return '<span>Igual que la semana pasada</span>';
        $good = ($diff > 0) === $higherIsBetter;
        return '<span class="'.($good ? 'up' : 'down').'">'.($diff > 0 ? '▲ ' : '▼ ').WR::num(abs($diff)).'</span> vs. la semana pasada';
    };
    $maxTrend = max(1, max(array_column($trend, 'visits')));
    $maxDay = max(1, max(array_column($d['visits']['by_day'], 'visits') ?: [0]));
    $waiters = collect($d['waiters'])->filter(fn ($w) => $w['id'] !== null)->take(5);
    $maxW = max(1, $waiters->max('visits') ?? 0);
    $perWaiter = $restaurant->hasModule('waiters');
    $tz = $restaurant->timezone ?: 'America/Mexico_City';
    $today = \Carbon\CarbonImmutable::now($tz)->toDateString();
@endphp

@if ($failedAlerts)
<div class="error" role="alert">{{ $failedAlerts === 1 ? 'Un aviso por correo no se pudo enviar' : $failedAlerts.' avisos por correo no se pudieron enviar' }} (calificaciones bajas o mensajes al gerente). Revise los <a href="{{ route('admin.messages', $restaurant) }}">mensajes</a> y las respuestas de la semana.</div>
@endif

<div class="page-head">
    <div>
        <h1>{{ $greeting }}{{ auth()->user()->is_admin ? '' : ', '.explode(' ', auth()->user()->name)[0] }}</h1>
        <p class="lede">{{ $d['period']['label'] }}@unless ($complete) <span class="now">en curso</span>@endunless</p>
    </div>
    <div class="acts">
        <a @class(['btn', 'secondary' => $restaurant->hasModule('reports')]) href="{{ url('/'.$restaurant->slug) }}" target="_blank" rel="noopener">Ver la página del restaurante</a>
        @if ($restaurant->hasModule('reports'))
            <a class="btn" href="{{ route('admin.reports.show', [$restaurant, $d['period']['start']]) }}">Reporte de la semana</a>
        @endif
    </div>
</div>

<section class="kpis" aria-label="Números de la semana">
    <div class="kpi">
        <div class="k">Visitas</div>
        <div class="v">{{ $d['visits']['total'] }}</div>
        <div class="d">{!! $delta($d['visits']['total'], $prev['visits']) !!}</div>
    </div>
    <div class="kpi">
        <div class="k">Encuestas</div>
        <div class="v">{{ $d['survey']['responses'] }}</div>
        <div class="d">@if ($d['survey']['response_rate'] !== null){{ round($d['survey']['response_rate'] * 100) }}% de las visitas<br>@endif{!! $delta($d['survey']['responses'], $prev['responses']) !!}</div>
    </div>
    <div class="kpi">
        <div class="k">Calificación</div>
        <div class="v">{{ $d['survey']['rating_avg'] !== null ? WR::num($d['survey']['rating_avg']) : '—' }}<small> de 5</small></div>
        <div class="d">{!! $delta($d['survey']['rating_avg'], $prev['rating_avg'], true, 2, false) ?: ($d['survey']['rating_avg'] === null ? 'Sin calificaciones aún' : 'Sin datos de la semana pasada') !!}</div>
    </div>
    <div class="kpi">
        <div class="k">Clics a reseñas</div>
        <div class="v">{{ $d['clicks']['reviews'] }}</div>
        <div class="d">{!! $delta($d['clicks']['reviews'], $prev['review_clicks']) !!}</div>
    </div>
    <div @class(['kpi', 'alert' => $pendingCount > 0])>
        <div class="k">Mensajes pendientes</div>
        <div class="v">{{ $pendingCount }}</div>
        <div class="d">@if ($pendingCount)<a href="{{ route('admin.messages', $restaurant) }}">{{ $pendingCount === 1 ? 'Atenderlo' : 'Atenderlos' }}</a>@else Todo al día @endif</div>
    </div>
</section>

<div class="cols">
    <section>
        <h2>Visitas por semana</h2>
        <svg class="chart" viewBox="0 0 400 170" role="img" aria-label="Visitas de las últimas {{ count($trend) }} semanas">
            <line x1="0" x2="400" y1="140" y2="140" style="stroke:var(--line)"/>
            @foreach ($trend as $i => $w)
                @php($h = round($w['visits'] / $maxTrend * 110, 1))
                @php($x = $i * 400 / count($trend) + 400 / count($trend) * .2)
                @php($bwpx = 400 / count($trend) * .6)
                <rect x="{{ round($x, 1) }}" y="{{ 140 - max($h, 2) }}" width="{{ round($bwpx, 1) }}" height="{{ max($h, 2) }}" rx="4" style="fill:{{ $w['current'] ? 'var(--sun-deep)' : 'color-mix(in srgb,var(--sun-deep) 38%,var(--card-solid))' }}"><title>{{ $w['label'] }}: {{ $w['visits'] }} visitas</title></rect>
                <text class="val" x="{{ round($x + $bwpx / 2, 1) }}" y="{{ 134 - max($h, 2) }}" text-anchor="middle">{{ $w['visits'] }}</text>
                <text @class(['now' => $w['current']]) x="{{ round($x + $bwpx / 2, 1) }}" y="158" text-anchor="middle">{{ $w['current'] ? 'Esta' : $w['label'] }}</text>
            @endforeach
        </svg>
        <p class="muted" style="margin:.4rem 0 0">Esta semana: {{ $d['visits']['tap'] }} con el chip, {{ $d['visits']['scan'] }} con el QR y {{ $d['visits']['link'] }} por enlace.</p>
    </section>
    <section>
        <h2>Esta semana, día por día</h2>
        <div class="days">
            @foreach ($d['visits']['by_day'] as $day)
                <div @class(['day', 'zero' => ! $day['visits'], 'today' => ($day['date'] ?? null) === $today])><b>{{ $day['visits'] ?: '' }}</b><i style="height:{{ max(3, round($day['visits'] / $maxDay * 100)) }}%"></i>{{ \Illuminate\Support\Str::before($day['weekday'], ' ') }}</div>
            @endforeach
        </div>
    </section>
</div>

<div class="cols">
    <div class="pile">
        <section>
            <h2>Puntos a atender</h2>
            @forelse ($d['pain_points'] as $p)
                <div class="pain">{{ $p['text'] }}</div>
            @empty
                <div class="calm"><span>Nada que destaque por ahora.@if ($d['survey']['ratings'] < WR::MIN_SAMPLE) <span class="muted">Todavía hay pocas respuestas para sacar conclusiones.</span>@endif</span></div>
            @endforelse
        </section>
        @if ($perWaiter)
        <section>
            <div class="sec-head"><h2>Meseros esta semana</h2>@if (auth()->user()->allows('manage', $restaurant))<a href="{{ route('admin.team', $restaurant) }}">Ver todos</a>@endif</div>
            @if ($waiters->isEmpty())
                <p class="muted">Aún no hay visitas con tarjetas asignadas a meseros. @if (auth()->user()->is_admin)<a href="{{ route('admin.rcards', $restaurant) }}">Asignar tarjetas</a>@endif</p>
            @else
                <table class="wtable keep">
                    <thead><tr><th>Mesero</th><th>Visitas</th><th>Calif.</th><th>Reseñas</th></tr></thead>
                    <tbody>
                    @foreach ($waiters as $w)
                        <tr>
                            <td><div class="who">{{ $w['name'] }}<div class="wbar" aria-hidden="true"><i style="width:{{ round($w['visits'] / $maxW * 100) }}%"></i></div></div></td>
                            <td>{{ $w['visits'] }}</td>
                            <td>{{ $w['rating_avg'] !== null ? WR::num($w['rating_avg']) : '—' }}</td>
                            <td>{{ $w['review_clicks'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </section>
        @endif
    </div>
    <section>
        <div class="sec-head"><h2>Mensajes para el gerente</h2><a href="{{ route('admin.messages', $restaurant) }}">Ir a mensajes</a></div>
        @forelse ($pending as $m)
            <div class="msg">
                <div class="meta">{{ $m->created_at->timezone($tz)->locale('es')->isoFormat('ddd D MMM, HH:mm') }}{{ $perWaiter ? ', '.($m->waiter?->name ?? 'sin mesero') : '' }}@if ($m->contact_phone || $m->contact_email) <span class="pill">Dejó contacto</span>@endif</div>
                <p>{{ $m->message }}</p>
            </div>
        @empty
            <div class="calm">No hay mensajes pendientes.</div>
        @endforelse
        @if ($pendingCount > $pending->count())<p class="muted" style="margin-bottom:0">Y {{ $pendingCount - $pending->count() }} más.</p>@endif
    </section>
</div>
@endsection
