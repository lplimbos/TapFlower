@extends('admin.layout')
@section('title', 'Inicio')
@section('head')
    .hero{display:flex;align-items:center;gap:1.25rem;justify-content:space-between;flex-wrap:wrap;padding:1.4rem 1.5rem;background:linear-gradient(120deg,color-mix(in srgb,var(--sun-soft) 95%,transparent),var(--card) 60%);position:relative;overflow:hidden}
    .hero .tile{flex:none;display:grid;place-items:center;width:132px;height:92px;border-radius:16px;background:var(--seed);padding:.7rem;box-shadow:var(--shadow)}
    .hero .tile img{max-width:100%;max-height:100%;width:auto;height:auto}
    .hero .tile b{color:var(--side-head);font:600 1rem/1.1 var(--serif);text-align:center}
    @media (max-width:900px){.hero .tile{width:84px;height:60px;position:absolute;right:.9rem;top:.9rem;padding:.45rem;border-radius:12px}}
    .hero h1{margin:0 0 .2rem}
    .hero .sub{color:var(--muted)}
    .hero .emblem{width:92px;height:92px;flex:none;animation:spin 90s linear infinite}
    @keyframes spin{to{transform:rotate(360deg)}}
    @media (prefers-reduced-motion:reduce){.hero .emblem{animation:none}}
    @media (max-width:900px){.hero .emblem{width:60px;height:60px;position:absolute;right:.9rem;top:.9rem}.hero>div{padding-right:4.2rem}.hero.branded>div{padding-right:5.6rem}}
    .kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(10.5rem,1fr));gap:.9rem;margin-bottom:1.1rem}
    .kpi{margin:0;padding:1rem 1.1rem;position:relative;overflow:hidden}
    .kpi::after{content:"";position:absolute;right:-18px;top:-18px;width:64px;height:64px;border-radius:50%;background:radial-gradient(circle,var(--seed) 0 34%,var(--sun) 35% 100%);opacity:.12}
    .kpi .k{font-size:.78rem;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);font-weight:600}
    .kpi .v{font-family:var(--serif);font-size:2.2rem;line-height:1.1;color:var(--heading);margin:.3rem 0 .15rem;font-weight:600}
    .kpi .v small{font-size:1rem;color:var(--muted);font-family:var(--body)}
    .kpi .d{font-size:.82rem;color:var(--muted)}
    .up{color:var(--leaf);font-weight:650}.down{color:var(--bad);font-weight:650}
    .kpi.alert{border-color:#f1c9bd;background:linear-gradient(180deg,var(--bad-soft),var(--card))}
    .cols{display:grid;grid-template-columns:1.4fr 1fr;gap:1.1rem}
    @media (max-width:60rem){.cols{grid-template-columns:1fr}}
    .cols>section{margin:0}
    .stack{display:flex;flex-direction:column;gap:1.1rem}
    .chart{width:100%;height:auto;display:block}
    .chart text{font:11px var(--body);fill:var(--muted)}
    .chart .val{font-weight:650;fill:var(--heading)}
    .days{display:grid;grid-template-columns:repeat(7,1fr);gap:.4rem;align-items:end;height:7.5rem;margin-top:.4rem}
    .day{display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;font-size:.75rem;color:var(--muted);gap:.25rem}
    .day i{display:block;width:100%;max-width:2.2rem;border-radius:8px 8px 3px 3px;background:linear-gradient(180deg,var(--petal),var(--sun-deep));min-height:3px}
    .day b{color:var(--heading);font-size:.8rem}
    .pain{padding:.65rem .8rem;border-radius:10px;background:var(--bad-soft);border-left:4px solid var(--bad);margin-bottom:.5rem;font-size:.93rem}
    .calm{display:flex;gap:.6rem;align-items:center;color:var(--leaf);font-size:.95rem}
    .wbar{height:.45rem;border-radius:1em;background:var(--sun-soft);overflow:hidden;margin-top:.25rem}
    .wbar i{display:block;height:100%;background:linear-gradient(90deg,var(--sun),var(--sun-deep));border-radius:1em}
    .msg{padding:.7rem 0;border-bottom:1px solid var(--line)}
    .msg:last-child{border-bottom:0}
    .msg p{margin:.2rem 0 0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
    .quick{display:flex;gap:.5rem;flex-wrap:wrap}
@endsection
@section('content')
@use('App\Services\Reports\WeeklyReport', 'WR')
@php
    $prev = $d['previous'];
    $delta = function ($now, $before, bool $higherIsBetter = true, int $dec = 0) {
        if ($now === null || $before === null) return '';
        $diff = round($now - $before, $dec);
        if ($diff == 0) return '<span>igual que la semana pasada</span>';
        $good = ($diff > 0) === $higherIsBetter;
        return '<span class="'.($good ? 'up' : 'down').'">'.($diff > 0 ? '▲ ' : '▼ ').WR::num(abs($diff)).'</span> vs. semana pasada';
    };
    $maxTrend = max(1, max(array_column($trend, 'visits')));
    $maxDay = max(1, max(array_column($d['visits']['by_day'], 'visits') ?: [0]));
    $waiters = collect($d['waiters'])->filter(fn ($w) => $w['id'] !== null)->take(5);
    $maxW = max(1, $waiters->max('visits') ?? 0);
    $look = \App\Support\AdminTheme::for($restaurant);
    $emblem = '<svg class="emblem" viewBox="-50 -50 100 100" aria-hidden="true">'
        .collect(range(0, 23))->map(fn ($i) => '<ellipse rx="5.5" ry="15" cy="-30" fill="'.($i % 2 ? '#f5b700' : '#ffcf3f').'" transform="rotate('.($i * 15).')"/>')->implode('')
        .'<circle r="19" fill="#3a2716"/>'
        .collect(range(1, 150))->map(function ($i) { $r = 1.45 * sqrt($i); $a = $i * 2.39996; $t = $i / 150; return '<circle cx="'.round($r * cos($a), 2).'" cy="'.round($r * sin($a), 2).'" r="'.round(.5 + .5 * $t, 2).'" fill="'.($t > .6 ? '#c98a1b' : '#7a4f1d').'"/>'; })->implode('')
        .'</svg>';
@endphp

@if ($failedAlerts)
<div class="error" role="alert">{{ $failedAlerts === 1 ? 'Un aviso por correo no se pudo enviar' : $failedAlerts.' avisos por correo no se pudieron enviar' }} (calificaciones bajas o mensajes al gerente). Revise los <a href="{{ route('admin.messages', $restaurant) }}">mensajes</a> y las respuestas de la semana.</div>
@endif

<section @class(['hero', 'branded' => $look->branded()])>
    <div>
        <h1>{{ $greeting }}{{ auth()->user()->is_admin ? '' : ', '.explode(' ', auth()->user()->name)[0] }}</h1>
        <div class="sub">{{ $restaurant->name }} · {{ $d['period']['label'] }} <span class="pill">semana en curso</span></div>
        <div class="quick" style="margin-top:.9rem">
            <a class="btn small" href="{{ route('admin.reports.show', [$restaurant, $d['period']['start']]) }}">Ver el reporte de la semana</a>
            <a class="btn small secondary" href="{{ url('/'.$restaurant->slug) }}" target="_blank" rel="noopener">Abrir la página del restaurante ↗</a>
        </div>
    </div>
    @if ($look->branded())
        <div class="tile" aria-hidden="true">@if ($look->logo)<img src="{{ $look->logo }}" alt="">@else<b>{{ $restaurant->name }}</b>@endif</div>
    @else
        {!! $emblem !!}
    @endif
</section>

<div class="kpis">
    <section class="kpi">
        <div class="k">Visitas</div>
        <div class="v">{{ $d['visits']['total'] }}</div>
        <div class="d">{!! $delta($d['visits']['total'], $prev['visits']) !!}</div>
    </section>
    <section class="kpi">
        <div class="k">Encuestas</div>
        <div class="v">{{ $d['survey']['responses'] }}@if ($d['survey']['response_rate'] !== null) <small>{{ round($d['survey']['response_rate'] * 100) }}%</small>@endif</div>
        <div class="d">{!! $delta($d['survey']['responses'], $prev['responses']) !!}</div>
    </section>
    <section class="kpi">
        <div class="k">Calificación</div>
        <div class="v">{{ $d['survey']['rating_avg'] !== null ? WR::num($d['survey']['rating_avg']) : '—' }}<small> / 5</small></div>
        <div class="d">{!! $delta($d['survey']['rating_avg'], $prev['rating_avg'], true, 2) ?: ($d['survey']['rating_avg'] === null ? 'sin calificaciones aún' : 'sin datos de la semana pasada') !!}</div>
    </section>
    <section class="kpi">
        <div class="k">Clics a reseñas</div>
        <div class="v">{{ $d['clicks']['reviews'] }}</div>
        <div class="d">{!! $delta($d['clicks']['reviews'], $prev['review_clicks']) !!}</div>
    </section>
    <section @class(['kpi', 'alert' => $pendingCount > 0])>
        <div class="k">Mensajes pendientes</div>
        <div class="v">{{ $pendingCount }}</div>
        <div class="d">@if ($pendingCount)<a href="{{ route('admin.messages', $restaurant) }}">Atenderlos →</a>@else Todo al día @endif</div>
    </section>
</div>

<div class="cols" style="margin-bottom:1.1rem">
    <section>
        <h2>Visitas por semana</h2>
        <svg class="chart" viewBox="0 0 400 170" role="img" aria-label="Visitas de las últimas {{ count($trend) }} semanas">
            <defs>
                <linearGradient id="gSun" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color:var(--sun-hover)"/><stop offset="1" style="stop-color:var(--sun-deep)"/></linearGradient>
                <linearGradient id="gPale" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color:var(--sun-soft)"/><stop offset="1" style="stop-color:color-mix(in srgb,var(--sun-soft) 55%,var(--sun))"/></linearGradient>
            </defs>
            <line x1="0" x2="400" y1="140" y2="140" style="stroke:var(--line)"/>
            @foreach ($trend as $i => $w)
                @php($h = round($w['visits'] / $maxTrend * 110, 1))
                @php($x = $i * 400 / count($trend) + 400 / count($trend) * .18)
                @php($bwpx = 400 / count($trend) * .64)
                <rect x="{{ round($x, 1) }}" y="{{ 140 - $h }}" width="{{ round($bwpx, 1) }}" height="{{ max($h, 2) }}" rx="6" fill="url(#{{ $w['current'] ? 'gSun' : 'gPale' }})"><title>{{ $w['label'] }}: {{ $w['visits'] }} visitas</title></rect>
                <text class="val" x="{{ round($x + $bwpx / 2, 1) }}" y="{{ 134 - $h }}" text-anchor="middle">{{ $w['visits'] }}</text>
                <text x="{{ round($x + $bwpx / 2, 1) }}" y="158" text-anchor="middle">{{ $w['current'] ? 'Esta' : $w['label'] }}</text>
            @endforeach
        </svg>
        <p class="muted" style="margin:.3rem 0 0">{{ $d['visits']['tap'] }} con el chip · {{ $d['visits']['scan'] }} con el QR · {{ $d['visits']['link'] }} por enlace esta semana.</p>
    </section>
    <section>
        <h2>Esta semana, día por día</h2>
        <div class="days">
            @foreach ($d['visits']['by_day'] as $day)
                <div class="day"><b>{{ $day['visits'] ?: '' }}</b><i style="height:{{ max(3, round($day['visits'] / $maxDay * 100)) }}%"></i>{{ \Illuminate\Support\Str::before($day['weekday'], ' ') }}</div>
            @endforeach
        </div>
    </section>
</div>

<div class="cols">
    <div class="stack">
        <section>
            <h2>Puntos a atender</h2>
            @forelse ($d['pain_points'] as $p)
                <div class="pain">{{ $p['text'] }}</div>
            @empty
                <div class="calm">✿ Nada que destaque por ahora.@if ($d['survey']['ratings'] < WR::MIN_SAMPLE) <span class="muted">(Todavía pocas respuestas para sacar conclusiones.)</span>@endif</div>
            @endforelse
        </section>
        <section>
            <h2>Meseros esta semana</h2>
            @if ($waiters->isEmpty())
                <p class="muted">Aún no hay visitas con tarjetas asignadas a meseros. @if (auth()->user()->allows('manage', $restaurant))<a href="{{ route('admin.rcards', $restaurant) }}">Asignar tarjetas</a>@endif</p>
            @else
                <table>
                    <thead><tr><th>Mesero</th><th>Visitas</th><th>Calif.</th><th>Reseñas</th></tr></thead>
                    <tbody>
                    @foreach ($waiters as $w)
                        <tr>
                            <td>{{ $w['name'] }}<div class="wbar"><i style="width:{{ round($w['visits'] / $maxW * 100) }}%"></i></div></td>
                            <td>{{ $w['visits'] }}</td>
                            <td>{{ $w['rating_avg'] !== null ? WR::num($w['rating_avg']) : '—' }}</td>
                            <td>{{ $w['review_clicks'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </div>
    <section>
        <h2>Mensajes para el gerente</h2>
        @forelse ($pending as $m)
            <div class="msg">
                <div class="muted">{{ $m->created_at->timezone($restaurant->timezone ?: 'America/Mexico_City')->locale('es')->isoFormat('ddd D MMM, HH:mm') }} · {{ $m->waiter?->name ?? 'Sin mesero' }}@if ($m->contact_phone || $m->contact_email) · <span class="pill">dejó contacto</span>@endif</div>
                <p>{{ $m->message }}</p>
            </div>
        @empty
            <div class="calm">✿ No hay mensajes pendientes.</div>
        @endforelse
        @if ($pendingCount > $pending->count())<p class="muted">y {{ $pendingCount - $pending->count() }} más…</p>@endif
        <p style="margin:.8rem 0 0"><a class="btn small secondary" href="{{ route('admin.messages', $restaurant) }}">Ir a mensajes</a></p>
    </section>
</div>
@endsection
