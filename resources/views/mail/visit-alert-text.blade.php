@php($a = $alert)
ALERTA TAPFLOWER
{{ $a['restaurant'] }}@if ($a['branch']) · {{ $a['branch'] }}@endif

@if ($a['when']){{ ucfirst($a['when']) }}
@endif

@if ($a['low'])
CALIFICACIÓN BAJA
@foreach ($a['low'] as $l)
- {{ $l['question'] }}: {{ $l['score'] }}/5
@endforeach

@endif
@foreach ($a['messages'] as $m)
MENSAJE PARA EL GERENTE
{{ $m['text'] }}

@if ($m['name'] || $m['phone'] || $m['email'])
Contacto: {{ implode(' · ', array_filter([$m['name'], $m['phone'], $m['email']])) }}
@else
Sin datos de contacto (mensaje anónimo).
@endif

@endforeach
@if ($a['per_waiter'] ?? true)
Mesero: {{ $a['waiter'] ?: 'Sin asignar' }}
@endif
@if ($a['card'])
Tarjeta: {{ $a['card'] }}@if ($a['via']) ({{ $a['via'] }})@endif

@endif
@foreach ($a['others'] as $o)
{{ $o['question'] }}: {{ $o['answer'] }}
@endforeach

-- 
TapFlower · Marketing Sunflower
