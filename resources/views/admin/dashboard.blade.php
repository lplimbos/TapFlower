@extends('admin.layout')
@section('title', 'Inicio')
@section('head')
    .lede .now{display:inline-flex;align-items:center;gap:6px;color:var(--ink);font-weight:500;margin-left:var(--s2)}
    .lede .now::before{content:"";width:8px;height:8px;border-radius:50%;background:var(--leaf)}
    /* The week's numbers as one strip, read left to right like the bottom of a ticket. */
    .kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));padding:0;overflow:hidden}
    .kpi{padding:var(--s4) var(--s5);border-left:1px solid var(--line);min-width:0}
    .kpi:first-child{border-left:0}
    .kpi .k{font-size:var(--t-sm);color:var(--muted);font-weight:500}
    .kpi .v{font-family:var(--serif);font-size:var(--t-xl);line-height:1.1;color:var(--heading);margin:var(--s2) 0 var(--s1);font-weight:500;letter-spacing:-.01em}
    .kpi .v small{font-size:var(--t-md);color:var(--muted);font-family:var(--body);font-weight:400;letter-spacing:0}
    .kpi .d{font-size:var(--t-sm);color:var(--muted);line-height:1.4}
    .kpi .d>br.sep:first-child{display:none}
    .kpis:has(+.versus){margin-bottom:var(--s2)}
    .versus{margin:0 0 var(--s4)}
    .kpi.alert .v{color:var(--bad)}
    @media (max-width:72rem){.kpis{grid-template-columns:repeat(3,minmax(0,1fr))}.kpi:nth-child(4){border-left:0}.kpi:nth-child(n+4){border-top:1px solid var(--line)}}
    @media (max-width:40rem){.kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.kpi{padding:var(--s3) var(--s4)}.kpi:nth-child(n){border-left:1px solid var(--line);border-top:1px solid var(--line)}.kpi:nth-child(odd){border-left:0}.kpi:nth-child(-n+2){border-top:0}.kpi:last-child:nth-child(odd){grid-column:1/-1}}
    /* The one chart: visits per week, this week marked; the week day by day under it. */
    .trend .sec-head{margin-bottom:var(--s2)}
    /* Lines and area stretch with the card (SVG, preserveAspectRatio none); dots and numbers are
       HTML placed by percent, so text stays 12–14px at any width. */
    .plot{position:relative;height:208px;margin:var(--s6) var(--s2) 0 var(--s10)}
    .plot svg{position:absolute;inset:0;width:100%;height:100%;overflow:visible}
    .plot .grid{stroke:var(--line);stroke-width:1}
    .plot .area{fill:color-mix(in srgb,var(--sun-deep) 9%,transparent)}
    .plot .ln{fill:none;stroke:color-mix(in srgb,var(--ink) 50%,var(--card-solid));stroke-width:2;stroke-linejoin:round;stroke-linecap:round}
    .plot .ln.part{stroke:var(--sun-deep);stroke-dasharray:4 4}
    .plot .y{position:absolute;right:calc(100% + var(--s3));transform:translateY(-50%);font-size:var(--t-xs);color:var(--muted);font-variant-numeric:tabular-nums}
    .plot .pt{position:absolute;width:10px;height:10px;margin:-5px 0 0 -5px;border-radius:50%;background:var(--card-solid);border:2px solid color-mix(in srgb,var(--ink) 50%,var(--card-solid))}
    .plot .pt.now{width:12px;height:12px;margin:-6px 0 0 -6px;background:var(--sun-deep);border-color:var(--sun-deep)}
    .plot .v{position:absolute;transform:translate(-50%,calc(-100% - 10px));font-size:var(--t-sm);font-weight:500;color:var(--ink);font-variant-numeric:tabular-nums;white-space:nowrap}
    .plot .v.now{font-weight:600;color:var(--heading)}
    .xs{position:relative;height:20px;margin:var(--s2) var(--s2) 0 var(--s10)}
    .xs span{position:absolute;transform:translateX(-50%);font-size:var(--t-xs);color:var(--muted);white-space:nowrap}
    .xs span:last-child{transform:translateX(-100%)}
    .xs span.now{color:var(--heading);font-weight:600}
    @media (max-width:40rem){.plot{height:160px;margin-left:var(--s6)}.xs{margin-left:var(--s6)}.xs span:nth-child(even):not(.now),.xs span:nth-last-child(2){display:none}.plot .v:not(.now):not(.max){display:none}}
    .empty{display:grid;place-items:center;text-align:center;min-height:160px;padding:var(--s6);border:1px dashed var(--line);border-radius:var(--r-md);color:var(--muted);font-size:var(--t-md)}
    .empty b{display:block;color:var(--ink);font-weight:500;font-size:var(--t-base);margin-bottom:var(--s1)}
    .week{display:grid;grid-template-columns:auto repeat(7,minmax(0,1fr));gap:var(--s1) var(--s2);align-items:center;margin-top:var(--s5);padding-top:var(--s4);border-top:1px solid var(--line)}
    .week h3{margin:0 var(--s3) 0 0;font-size:var(--t-md);font-weight:500;color:var(--muted)}
    .wd{display:flex;flex-direction:column;align-items:center;gap:2px;padding:var(--s2) 0;border-radius:var(--r-md);font-size:var(--t-xs);color:var(--muted)}
    .wd b{font-size:var(--t-lg);font-weight:500;color:var(--ink);font-variant-numeric:tabular-nums}
    .wd.zero b{color:var(--muted);font-weight:400}
    .wd.today{background:var(--wash);color:var(--heading)}
    .wd.today b{color:var(--heading);font-weight:600}
    .src{margin:var(--s3) 0 0}
    @media (max-width:40rem){.week{grid-template-columns:repeat(7,minmax(0,1fr))}.week h3{grid-column:1/-1;margin:0 0 var(--s1)}}
    .cols{display:grid;grid-template-columns:1.4fr 1fr;gap:var(--s4);margin-bottom:var(--s4);align-items:start}
    @media (max-width:60rem){.cols{grid-template-columns:1fr}}
    .cols>section,.cols>.pile>section{margin:0}
    .pile{display:flex;flex-direction:column;gap:var(--s4)}
    .pain{display:flex;gap:var(--s3);align-items:flex-start;padding:var(--s3) 0;border-bottom:1px solid var(--line)}
    .pain:last-child{border-bottom:0;padding-bottom:0}
    .pain:first-of-type{padding-top:0}
    .pain::before{content:"";flex:none;width:8px;height:8px;border-radius:50%;background:var(--bad);margin-top:8px}
    .good{display:flex;gap:var(--s3);align-items:flex-start;padding:var(--s3) 0;border-bottom:1px solid var(--line)}
    .good:last-child{border-bottom:0;padding-bottom:0}
    .good:first-of-type{padding-top:0}
    .good::before{content:"";flex:none;width:8px;height:8px;border-radius:50%;background:var(--leaf);margin-top:8px}
    /* When people come: one bar per weekday / stretch of hours, the busiest one in the accent. */
    .rhythm{display:grid;grid-template-columns:repeat(auto-fit,minmax(16rem,1fr));gap:var(--s4) var(--s8)}
    .rhythm h3{margin:0 0 var(--s2);font-size:var(--t-md);font-weight:500;color:var(--muted)}
    .rb{display:grid;grid-template-columns:8.5rem minmax(0,1fr) 2.5rem;gap:var(--s3);align-items:center;font-size:var(--t-md);line-height:1.9}
    .rb b{font-weight:500;text-align:right;font-variant-numeric:tabular-nums}
    .rb .wbar{height:8px;border-radius:4px}
    .rb .wbar i{border-radius:4px}
    .rb.max .wbar i{background:var(--sun-deep)}
    .rb.max{color:var(--heading);font-weight:600}
    .calm{display:flex;gap:var(--s3);align-items:baseline;color:var(--ink)}
    .calm::before{content:"";flex:none;width:8px;height:8px;border-radius:50%;background:var(--leaf)}
    .wtable td{padding-top:var(--s2);padding-bottom:var(--s2)}
    .wtable .split{font-size:var(--t-sm);color:var(--muted);white-space:nowrap}
    .wtable .who{display:flex;flex-direction:column;gap:var(--s1);min-width:7rem}
    @media (max-width:40rem){.wtable{font-size:var(--t-sm)}.wtable th,.wtable td{padding-left:var(--s1);padding-right:var(--s1)}.wtable .who{min-width:0}}
    .wbar{height:4px;border-radius:2px;background:var(--wash);overflow:hidden}
    .wbar i{display:block;height:100%;background:color-mix(in srgb,var(--ink) 45%,var(--card-solid));border-radius:2px}
    .msg{padding:var(--s3) 0;border-bottom:1px solid var(--line)}
    .msg:first-of-type{padding-top:0}
    .msg:last-of-type{border-bottom:0}
    .msg .meta{font-size:var(--t-sm);color:var(--muted)}
    .msg p{margin:var(--s1) 0 0;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
    .sec-head{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:baseline;gap:0 var(--s4);margin-bottom:var(--s3)}
    .sec-head h2{margin:0}
    .sec-head a{font-size:var(--t-md);white-space:nowrap}
@endsection
@section('content')
@use('App\Services\Reports\WeeklyReport', 'WR')
@use('App\Services\Reports\ReportLabels')
@php
    $prev = $d['previous'];
    // Like for like: the filter compares a period still running with the same stretch before it.
    $delta = function ($now, $before, int $dec = 0) use ($prev, $filter) {
        if ($now === null || $before === null || ! $prev['visits']) return '';
        $diff = round($now - $before, $dec);
        if ($diff == 0) return '<span title="'.e($filter->versus()).'">Igual</span>';
        return '<span class="'.($diff > 0 ? 'up' : 'down').'" title="'.e($filter->versus()).'">'.($diff > 0 ? '▲ ' : '▼ ').WR::num(abs($diff)).'</span>';
    };
    // The chart's scale: a round top (1, 2 or 5 × 10ⁿ) so the guide lines read as plain numbers.
    $maxTrend = max(1, max(array_column($trend, 'visits')));
    $mag = 10 ** floor(log10($maxTrend));
    $top = collect([1, 2, 5, 10])->map(fn ($f) => $f * $mag)->first(fn ($v) => $v >= $maxTrend);
    $noVisits = array_sum(array_column($trend, 'visits')) === 0;
    $n = count($trend);
    $px = fn ($i) => round($n > 1 ? $i * 100 / ($n - 1) : 0, 2);   // percent of the plot's width
    $py = fn ($v) => round(100 * (1 - $v / $top), 2);              // percent of its height
    $peak = collect($trend)->search(fn ($w) => $w['visits'] === max(array_column($trend, 'visits')));
    $waiters = collect($d['waiters'])->filter(fn ($w) => $w['id'] !== null)->take(5);
    $branchRows = ! $filter->filtered() && $filter->branches->count() > 1
        ? $filter->branches->map(fn ($b) => ['branch' => $b, 'row' => collect($d['branches'])->firstWhere('id', $b->id)]) : collect();
    $maxB = max(1, $branchRows->max(fn ($b) => $b['row']['visits'] ?? 0) ?? 0);
    $share = fn ($r) => $r['visits'] ? round(100 * ($r['review_visits'] ?? 0) / $r['visits']) : 0;
    $maxW = max(1, $waiters->max('visits') ?? 0);
    $perWaiter = $restaurant->hasModule('waiters') && ! $filter->waiter;
    $tz = $restaurant->timezone ?: 'America/Mexico_City';
    $today = \Carbon\CarbonImmutable::now($tz)->toDateString();
@endphp

@if ($failedAlerts)
<div class="error" role="alert">{{ $failedAlerts === 1 ? 'Un aviso por correo no se pudo enviar' : $failedAlerts.' avisos por correo no se pudieron enviar' }} (calificaciones bajas o mensajes al gerente). Revise los <a href="{{ route('admin.messages', $restaurant) }}">mensajes</a> y las respuestas de la semana.</div>
@endif

<div class="page-head">
    <div>
        <h1>{{ $filter->waiter?->name ?? $filter->title() }}</h1>
        <p class="lede">{{ implode(' · ', array_filter([$filter->waiter ? $filter->title() : null, $filter->dates(), $filter->branch?->name])) }}@if ($filter->running() && $filter->period === 'semana') <span class="now">en curso</span>@endif</p>
    </div>
    <div class="acts">
        <a @class(['btn', 'secondary' => $restaurant->hasModule('reports')]) href="{{ url('/'.$restaurant->slug) }}" target="_blank" rel="noopener">Ver la página del restaurante</a>
        @if ($restaurant->hasModule('reports') && in_array($filter->period, ['semana', 'pasada'], true) && ! $filter->filtered())
            <a class="btn" href="{{ route('admin.reports.show', [$restaurant, $filter->start->toDateString()]) }}">Reporte de la semana</a>
        @endif
    </div>
</div>

@include('admin._filters', ['route' => 'admin.dashboard'])

<section class="kpis" aria-label="Números del periodo">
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
        <div class="d">{!! ($d['survey']['ratings'] >= WR::MIN_SAMPLE && $prev['ratings'] >= WR::MIN_SAMPLE ? $delta($d['survey']['rating_avg'], $prev['rating_avg'], 2) : '') ?: ($d['survey']['rating_avg'] === null ? 'Sin calificaciones aún' : '') !!}@if ($d['survey']['ratings'])<br class="sep">{{ $d['survey']['ratings'] === 1 ? '1 calificación' : $d['survey']['ratings'].' calificaciones' }}@endif</div>
    </div>
    <div class="kpi">
        <div class="k">Clics a reseñas</div>
        <div class="v">{{ $d['clicks']['reviews'] }}</div>
        <div class="d">@if ($d['clicks']['reviews']){{ ReportLabels::reviewSplit($d['clicks']['review_sites'] ?? []) }}<br>@endif @if ($d['clicks']['review_visits'] && $d['visits']['total']){{ round(100 * $d['clicks']['review_visits'] / $d['visits']['total']) }}% de las visitas<br>@endif{!! $delta($d['clicks']['reviews'], $prev['review_clicks']) !!}</div>
    </div>
    <div @class(['kpi', 'alert' => $pendingCount > 0])>
        <div class="k">Mensajes pendientes</div>
        <div class="v">{{ $pendingCount }}</div>
        <div class="d">@if ($pendingCount)<a href="{{ route('admin.messages', $restaurant) }}">{{ $pendingCount === 1 ? 'Atenderlo' : 'Atenderlos' }}</a>@else Todo al día @endif</div>
    </div>
</section>
@if ($prev['visits'])<p class="muted versus">▲ ▼ {{ $filter->versus() }}</p>@endif

<section class="trend">
    <div class="sec-head"><h2>Visitas por semana</h2><span class="muted">{{ $filter->filtered() ? implode(', ', array_filter([$filter->waiter?->name, $filter->branch?->name])).' · ' : '' }}Últimas {{ $n }} semanas</span></div>
    @if ($noVisits)
        <div class="empty"><div><b>Aún no hay visitas</b>Cuando alguien toque una tarjeta o escanee el QR, la semana aparecerá aquí.</div></div>
    @else
        @php
            $pts = collect($trend)->map(fn ($w, $i) => $px($i).','.$py($w['visits']));
            $full = $pts->slice(0, $n - 1)->implode(' ');
            $last = $pts->slice($n - 2)->implode(' ');
            $area = 'M'.$pts->implode(' L').' L100,100 L0,100 Z';
        @endphp
        <div class="plot" role="img" aria-label="Visitas de las últimas {{ $n }} semanas: {{ collect($trend)->map(fn ($w) => ($w['current'] ? 'esta semana' : $w['label']).' '.$w['visits'])->implode(', ') }}">
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                @foreach (array_filter([0, $top / 2, $top], fn ($g) => $g == floor($g)) as $g)
                    <line class="grid" x1="0" x2="100" y1="{{ $py($g) }}" y2="{{ $py($g) }}" vector-effect="non-scaling-stroke"/>
                @endforeach
                <path class="area" d="{{ $area }}"/>
                @if ($n > 2)<polyline class="ln" points="{{ $full }}" vector-effect="non-scaling-stroke"/>@endif
                <polyline @class(['ln', 'part' => true]) points="{{ $last }}" vector-effect="non-scaling-stroke"/>
            </svg>
            @foreach (array_filter([0, $top / 2, $top], fn ($g) => $g == floor($g)) as $g)
                <span class="y" style="top:{{ $py($g) }}%" aria-hidden="true">{{ WR::num($g) }}</span>
            @endforeach
            @foreach ($trend as $i => $w)
                <span @class(['pt', 'now' => $w['current']]) style="left:{{ $px($i) }}%;top:{{ $py($w['visits']) }}%" title="{{ $w['label'] }}: {{ $w['visits'] }} visitas" aria-hidden="true"></span>
                <span @class(['v', 'now' => $w['current'], 'max' => $i === $peak]) style="left:{{ $px($i) }}%;top:{{ $py($w['visits']) }}%" aria-hidden="true">{{ $w['visits'] }}</span>
            @endforeach
        </div>
        <div class="xs" aria-hidden="true">
            @foreach ($trend as $i => $w)
                <span @class(['now' => $w['current']]) style="left:{{ $px($i) }}%">{{ $w['current'] ? 'Esta semana' : $w['label'] }}</span>
            @endforeach
        </div>
    @endif
    @if ($filter->days() > 1 && $filter->days() <= 7)
    <div class="week" aria-label="{{ $filter->title() }}, día por día">
        <h3>{{ $filter->title() }}, día por día</h3>
        @foreach ($d['visits']['by_day'] as $day)
            <div @class(['wd', 'zero' => ! $day['visits'], 'today' => ($day['date'] ?? null) === $today])><b>{{ $day['visits'] }}</b>{{ \Illuminate\Support\Str::before($day['weekday'], ' ') }}</div>
        @endforeach
    </div>
    @endif
    @if ($d['visits']['total'])<p class="muted src">{{ $filter->title() }}: {{ $d['visits']['tap'] }} con el chip, {{ $d['visits']['scan'] }} con el QR y {{ $d['visits']['link'] }} por enlace.</p>@endif
</section>

@if ($rhythm['total'])
<section>
    <div class="sec-head"><h2>Cuándo hay más visitas</h2><span class="muted">{{ $filter->title() }}</span></div>
    <div class="rhythm">
        @foreach (array_filter(['Por día' => $filter->days() > 7 ? $rhythm['days'] : null, 'Por hora' => $rhythm['hours']]) as $title => $rows)
        @php($most = max(array_column($rows, 'visits')))
        <div>
            <h3>{{ $title }}</h3>
            @foreach ($rows as $r)
            <div @class(['rb', 'max' => $r['visits'] === $most])><span>{{ ucfirst($r['label']) }}</span><span class="wbar" aria-hidden="true"><i style="width:{{ round(100 * $r['visits'] / $most) }}%"></i></span><b>{{ $r['visits'] }}</b></div>
            @endforeach
        </div>
        @endforeach
    </div>
</section>
@endif

<div class="cols">
    <div class="pile">
        @if ($highlights)
        <section>
            <h2>Lo más destacado</h2>
            @foreach ($highlights as $h)<div class="good">{{ $h }}</div>@endforeach
        </section>
        @endif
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
            <div class="sec-head"><h2>Meseros</h2>@if (auth()->user()->allows('manage', $restaurant))<a href="{{ route('admin.team', [$restaurant] + $filter->query()) }}">Ver todos</a>@endif</div>
            @if ($waiters->isEmpty())
                <p class="muted">Aún no hay visitas con tarjetas de meseros en este periodo. @if (auth()->user()->is_admin)<a href="{{ route('admin.rcards', $restaurant) }}">Asignar tarjetas</a>@endif</p>
            @else
                <table class="wtable keep">
                    <thead><tr><th>Mesero</th><th>Visitas</th><th>Calif.</th><th>Reseñas</th></tr></thead>
                    <tbody>
                    @foreach ($waiters as $w)
                        <tr>
                            <td><div class="who"><a href="{{ route('admin.dashboard', [$restaurant] + $filter->query(['mesero' => $w['id']])) }}">{{ $w['name'] }}</a><div class="wbar" aria-hidden="true"><i style="width:{{ round($w['visits'] / $maxW * 100) }}%"></i></div></div></td>
                            <td>{{ $w['visits'] }}</td>
                            <td>{{ $w['rating_avg'] !== null ? WR::num($w['rating_avg']) : '—' }}</td>
                            <td>{{ $w['review_clicks'] }}@if ($w['review_clicks'] && ! empty($w['review_sites']))<br><span class="split">{{ ReportLabels::reviewSplit($w['review_sites']) }}</span>@endif
                                @php($why = WR::reviewReasons($w))
                                @if ($why)<br><span class="pill" title="{{ implode('; ', $why) }}">Por revisar</span>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </section>
        @endif
    </div>
    <div class="pile">
    <section>
        <div class="sec-head"><h2>Mensajes para el gerente</h2><a href="{{ route('admin.messages', $restaurant) }}">Ir a mensajes</a></div>
        @forelse ($pending as $m)
            <div class="msg">
                <div class="meta">{{ $m->created_at->timezone($tz)->locale('es')->isoFormat('ddd D MMM, HH:mm') }}{{ $filter->branches->count() > 1 && $m->branch ? ', '.$m->branch->name : '' }}{{ $restaurant->hasModule('waiters') ? ', '.($m->waiter?->name ?? 'sin mesero') : '' }}@if ($m->contact_phone || $m->contact_email) <span class="pill">Dejó contacto</span>@endif</div>
                <p>{{ $m->message }}</p>
            </div>
        @empty
            <div class="calm">No hay mensajes pendientes.</div>
        @endforelse
        @if ($pendingCount > $pending->count())<p class="muted" style="margin:var(--s3) 0 0">Y {{ $pendingCount - $pending->count() }} más.</p>@endif
    </section>
        @if ($branchRows->isNotEmpty())
        <section>
            <h2>Comparar sucursales</h2>
            <table class="wtable keep">
                <thead><tr><th>Sucursal</th><th>Visitas</th><th>Calif.</th><th>Reseñas</th></tr></thead>
                <tbody>
                @foreach ($branchRows as ['branch' => $b, 'row' => $r])
                    <tr>
                        <td><div class="who"><a href="{{ route('admin.dashboard', [$restaurant] + $filter->query(['sucursal' => $b->slug])) }}">{{ $b->name }}</a><div class="wbar" aria-hidden="true"><i style="width:{{ round(($r['visits'] ?? 0) / $maxB * 100) }}%"></i></div></div></td>
                        <td>{{ $r['visits'] ?? 0 }}</td>
                        <td>{{ WR::num($r['rating_avg'] ?? null) }}</td>
                        <td>{{ $r['review_clicks'] ?? 0 }}@if ($r && $r['review_visits'])<br><span class="split">{{ $share($r) }}% de las visitas</span>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>
        @endif
    </div>
</div>
@include('admin._glossary')
@endsection
