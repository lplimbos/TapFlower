@use('App\Services\Reports\WeeklyReport', 'WR')
REPORTE SEMANAL TAPFLOWER
{!! $d['restaurant']['name'] !!} · {!! $d['period']['label'] !!}
@if (! $d['period']['complete'])
(Semana en curso: números parciales.)
@endif

@if ($summary)
RESUMEN
{!! $summary !!}

@endif
NÚMEROS
Visitas: {!! $d['visits']['total'] !!} (chip {!! $d['visits']['tap'] !!}, QR {!! $d['visits']['scan'] !!}, enlace {!! $d['visits']['link'] !!}); semana anterior: {!! $d['previous']['visits'] !!}
Encuestas: {!! $d['survey']['responses'] !!}; semana anterior: {!! $d['previous']['responses'] !!}
Calificación promedio: {!! WR::num($d['survey']['rating_avg']) !!}/5; semana anterior: {!! WR::num($d['previous']['rating_avg']) !!}/5
Clics a reseñas: {!! $d['clicks']['reviews'] !!}; semana anterior: {!! $d['previous']['review_clicks'] !!}

PUNTOS A ATENDER
@forelse ($d['pain_points'] as $p)
- {!! $p['text'] !!}
@empty
Nada que destaque esta semana.
@endforelse

ENCUESTA
@foreach ($d['survey']['questions'] as $q)
@if ($q['type'] === 'rating')
- {!! $q['prompt'] !!}: {!! WR::num($q['avg']) !!}/5 ({!! $q['answers'] !!} respuestas, {!! $q['low'] !!} en 1–2)
@elseif ($q['type'] === 'yesno')
- {!! $q['prompt'] !!}: {!! $q['yes_share'] === null ? '—' : round(100 * $q['yes_share']).'%' !!} sí ({!! $q['answers'] !!} respuestas)
@elseif ($q['type'] === 'choice' && $q['answers'])
- {!! $q['prompt'] !!}: {!! collect($q['choices'])->where('count', '>', 0)->map(fn ($c) => $c['label'].' '.$c['count'])->implode(', ') !!}
@endif
@endforeach

POR MESERO (visitas / encuestas / calificación / reseñas)
@foreach ($d['waiters'] as $w)
- {!! $w['name'] !!}: {!! $w['visits'] !!} / {!! $w['responses'] !!} / {!! WR::num($w['rating_avg']) !!} / {!! $w['review_clicks'] !!}
@endforeach
@if ($d['messages'])

MENSAJES PARA EL GERENTE
@foreach ($d['messages'] as $m)
- {!! $m['at'] !!}{!! $m['branch'] ? ' · '.$m['branch'] : '' !!} · {!! $m['waiter'] ?: 'Sin mesero asignado' !!}: {!! $m['message'] !!}
@endforeach
@endif

Las encuestas son anónimas.@if ($summary) El resumen lo redacta una IA a partir de estos números.@endif

TapFlower · Marketing Sunflower
