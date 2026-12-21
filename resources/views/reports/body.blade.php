{{-- Weekly report body, inline styles so it works in email clients and on the admin page.
     Expects $d (WeeklyReport::build() data) and $summary (string|null). --}}
@use('App\Services\Reports\WeeklyReport', 'WR')
@use('App\Services\Reports\ReportLabels')
@php
    $num = fn ($n) => WR::num($n === null ? null : (float) $n);
    $pct = fn ($n) => $n === null ? '—' : round(100 * $n).'%';
    $delta = function ($now, $before) {
        if ($before === null || $now === null) return '';
        $diff = $now - $before;
        if (abs($diff) < 0.005) return 'igual que la semana anterior';
        $sign = $diff > 0 ? '+' : '−';
        return $sign.WR::num(abs(round($diff, 2))).' vs. semana anterior';
    };
    $h2 = 'font-size:13px;font-weight:700;color:#163a63;text-transform:uppercase;letter-spacing:.06em;margin:0 0 10px;';
    $th = 'text-align:left;padding:6px 8px;border-bottom:1px solid #dfe6ee;color:#586d82;font-size:12px;font-weight:600;';
    $thr = $th.'text-align:right;';
    $td = 'padding:6px 8px;border-bottom:1px solid #eef2f6;font-size:14px;';
    $tdr = $td.'text-align:right;white-space:nowrap;';
    $maxDay = max(1, collect($d['visits']['by_day'])->max('visits'));
@endphp

@if (! $d['period']['complete'])
<div style="background:#fff6e0;color:#7a5200;border-radius:8px;padding:10px 12px;font-size:14px;margin-bottom:14px;">Semana en curso: los números son parciales.</div>
@endif

@if ($summary)
<div style="margin-bottom:22px;">
    <div style="{{ $h2 }}">Resumen</div>
    <div style="font-size:15px;line-height:1.55;white-space:pre-wrap;">{{ $summary }}</div>
</div>
@endif

{{-- Key numbers --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:22px;border-collapse:separate;border-spacing:6px;">
<tr>
    @foreach ([
        ['Visitas', $d['visits']['total'], $delta($d['visits']['total'], $d['previous']['visits'])],
        ['Encuestas', $d['survey']['responses'], $delta($d['survey']['responses'], $d['previous']['responses'])],
        ['Calificación', $d['survey']['rating_avg'] === null ? '—' : $num($d['survey']['rating_avg']).'/5', $delta($d['survey']['rating_avg'], $d['previous']['rating_avg'])],
        ['Clics a reseñas', $d['clicks']['reviews'], implode('; ', array_filter([ReportLabels::reviewSplit($d['clicks']['review_sites'] ?? []), $delta($d['clicks']['reviews'], $d['previous']['review_clicks'])]))],
    ] as [$label, $value, $sub])
    <td width="25%" style="background:#f1f5f8;border-radius:10px;padding:12px 10px;vertical-align:top;">
        <div style="font-size:12px;color:#586d82;">{{ $label }}</div>
        <div style="font-size:24px;font-weight:800;color:#10263f;margin-top:2px;">{{ $value }}</div>
        @if ($sub)<div style="font-size:11px;color:#586d82;margin-top:2px;">{{ $sub }}</div>@endif
    </td>
    @endforeach
</tr>
</table>

{{-- Pain points --}}
<div style="margin-bottom:22px;">
    <div style="{{ $h2 }}">Puntos a atender</div>
    @forelse ($d['pain_points'] as $p)
        <div style="padding:10px 12px;background:#fdf1ee;border-left:4px solid #c43f22;border-radius:8px;font-size:14px;margin-bottom:6px;">{{ $p['text'] }}</div>
    @empty
        <div style="font-size:14px;color:#586d82;">Nada que destaque esta semana.@if ($d['survey']['ratings'] < WR::MIN_SAMPLE) (Pocas respuestas para sacar conclusiones.)@endif</div>
    @endforelse
</div>

{{-- Visits --}}
<div style="margin-bottom:22px;">
    <div style="{{ $h2 }}">Visitas</div>
    <div style="font-size:14px;line-height:1.6;margin-bottom:8px;">
        {{ $d['visits']['tap'] }} con el chip · {{ $d['visits']['scan'] }} con el QR · {{ $d['visits']['link'] }} por enlace directo
        · {{ $d['visits']['unique_phones'] }} teléfonos distintos
        @if ($d['visits']['total']) · {{ $pct($d['visits']['english'] / $d['visits']['total']) }} en inglés @endif
    </div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        @foreach ($d['visits']['by_day'] as $day)
        <tr>
            <td style="font-size:13px;color:#586d82;padding:2px 8px 2px 0;width:64px;white-space:nowrap;">{{ $day['weekday'] }}</td>
            <td style="padding:2px 0;"><div style="background:#2f6fa8;height:12px;border-radius:3px;width:{{ max(1, round(100 * $day['visits'] / $maxDay)) }}%;{{ $day['visits'] ? '' : 'background:#dfe6ee;' }}"></div></td>
            <td style="font-size:13px;padding:2px 0 2px 8px;width:36px;text-align:right;">{{ $day['visits'] }}</td>
        </tr>
        @endforeach
    </table>
</div>

{{-- Survey --}}
<div style="margin-bottom:22px;">
    <div style="{{ $h2 }}">Encuesta</div>
    <div style="font-size:14px;margin-bottom:8px;">
        {{ $d['survey']['responses'] }} clientes respondieron
        @if ($d['survey']['response_rate'] !== null)({{ $pct($d['survey']['response_rate']) }} de las visitas)@endif
        · {{ $d['survey']['low_ratings'] }} calificaciones en 1–2 · {{ $d['alerts_sent'] }} alertas enviadas
    </div>
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
        <tr><th style="{{ $th }}">Pregunta</th><th style="{{ $thr }}">Respuestas</th><th style="{{ $thr }}">Resultado</th></tr>
        @foreach ($d['survey']['questions'] as $q)
            @continue($q['type'] === 'choice' || $q['type'] === 'text')
            <tr>
                <td style="{{ $td }}">{{ $q['prompt'] }}</td>
                <td style="{{ $tdr }}">{{ $q['answers'] }}</td>
                <td style="{{ $tdr }}">
                    @if ($q['type'] === 'rating')
                        <strong>{{ $num($q['avg']) }}</strong>/5 @if ($q['low'])<span style="color:#c43f22;">· {{ $q['low'] }} en 1–2</span>@endif
                    @else
                        <strong>{{ $pct($q['yes_share']) }}</strong> sí
                    @endif
                </td>
            </tr>
        @endforeach
    </table>
    @foreach ($d['survey']['questions'] as $q)
        @continue($q['type'] !== 'choice' || $q['answers'] === 0)
        <div style="font-size:14px;margin-top:14px;"><strong>{{ $q['prompt'] }}</strong> ({{ $q['answers'] }})</div>
        <div style="font-size:14px;line-height:1.6;color:#10263f;">
            {{ collect($q['choices'])->where('count', '>', 0)->map(fn ($c) => $c['label'].' '.$c['count'])->implode(' · ') }}
        </div>
        @if ($q['other_texts'])<div style="font-size:13px;color:#586d82;">Otro: {{ implode(' · ', $q['other_texts']) }}</div>@endif
    @endforeach
</div>

{{-- Waiters --}}
@if ($d['waiters'])
<div style="margin-bottom:22px;">
    <div style="{{ $h2 }}">Por mesero</div>
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
        <tr><th style="{{ $th }}">Mesero</th><th style="{{ $thr }}">Visitas</th><th style="{{ $thr }}">Encuestas</th><th style="{{ $thr }}">Calif.</th><th style="{{ $thr }}">Se presentó</th><th style="{{ $thr }}">Reseñas</th></tr>
        @foreach ($d['waiters'] as $w)
        <tr>
            <td style="{{ $td }}{{ $w['id'] === null ? 'color:#586d82;' : '' }}">{{ $w['name'] }}</td>
            <td style="{{ $tdr }}">{{ $w['visits'] }}</td>
            <td style="{{ $tdr }}">{{ $w['responses'] }}</td>
            <td style="{{ $tdr }}">{{ $num($w['rating_avg']) }}@if ($w['low_ratings'])<span style="color:#c43f22;"> ({{ $w['low_ratings'] }} baja{{ $w['low_ratings'] > 1 ? 's' : '' }})</span>@endif</td>
            <td style="{{ $tdr }}">{{ $pct($w['intro_yes_share']) }}</td>
            <td style="{{ $tdr }}">{{ $w['review_clicks'] }}@if ($w['review_clicks'] && ! empty($w['review_sites']))<div style="font-size:11px;color:#586d82;white-space:nowrap;">{{ ReportLabels::reviewSplit($w['review_sites']) }}</div>@endif @if ($w['id'] !== null && WR::reviewReasons($w))<div style="font-size:11px;color:#a8550f;white-space:nowrap;">Por revisar</div>@endif</td>
        </tr>
        @endforeach
    </table>
    <div style="font-size:12px;color:#586d82;margin-top:6px;">"Reseñas" = clics a Google/TripAdvisor desde la página, con el detalle por sitio debajo; "Por revisar" = clics que podrían ser del propio mesero (mismo teléfono que repite, o clic inmediato sin hacer nada más; ver puntos a atender). "Se presentó" = respuestas "sí" a si el mesero dijo su nombre. Con menos de {{ WR::MIN_SAMPLE }} respuestas los promedios son orientativos.</div>
</div>
@endif

{{-- Branches --}}
@if ($d['branches'])
<div style="margin-bottom:22px;">
    <div style="{{ $h2 }}">Por sucursal</div>
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
        <tr><th style="{{ $th }}">Sucursal</th><th style="{{ $thr }}">Visitas</th><th style="{{ $thr }}">Encuestas</th><th style="{{ $thr }}">Calif.</th><th style="{{ $thr }}">Mensajes</th><th style="{{ $thr }}">Reseñas</th></tr>
        @foreach ($d['branches'] as $b)
        <tr>
            <td style="{{ $td }}">{{ $b['name'] }}</td>
            <td style="{{ $tdr }}">{{ $b['visits'] }}</td>
            <td style="{{ $tdr }}">{{ $b['responses'] }}</td>
            <td style="{{ $tdr }}">{{ $num($b['rating_avg']) }}</td>
            <td style="{{ $tdr }}">{{ $b['messages'] }}</td>
            <td style="{{ $tdr }}">{{ $b['review_clicks'] }}@if ($b['review_clicks'] && ! empty($b['review_sites']))<div style="font-size:11px;color:#586d82;white-space:nowrap;">{{ ReportLabels::reviewSplit($b['review_sites']) }}</div>@endif</td>
        </tr>
        @endforeach
    </table>
</div>
@endif

{{-- Clicks --}}
@if ($d['clicks']['total'])
<div style="margin-bottom:22px;">
    <div style="{{ $h2 }}">Clics en la página</div>
    <div style="font-size:14px;line-height:1.6;">
        {{ collect($d['clicks']['by_target'])->map(fn ($n, $t) => ReportLabels::target($t).' '.$n)->implode(' · ') }}
    </div>
</div>
@endif

{{-- Manager messages --}}
@if ($d['messages'])
<div style="margin-bottom:22px;">
    <div style="{{ $h2 }}">Mensajes para el gerente</div>
    @foreach ($d['messages'] as $m)
        <div style="padding:10px 12px;background:#f1f5f8;border-left:4px solid #f6b33c;border-radius:8px;margin-bottom:8px;">
            <div style="font-size:12px;color:#586d82;margin-bottom:4px;">{{ $m['at'] }}@if ($m['branch']) · {{ $m['branch'] }}@endif · {{ $m['waiter'] ?: 'Sin mesero asignado' }}@if ($m['has_contact']) · dejó datos de contacto (ver la alerta)@endif</div>
            <div style="font-size:14px;line-height:1.5;white-space:pre-wrap;">{{ $m['message'] }}</div>
        </div>
    @endforeach
</div>
@endif
