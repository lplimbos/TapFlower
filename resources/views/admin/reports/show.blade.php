@extends('admin.layout')
@section('title', 'Reporte '.$d['period']['start'])
@section('content')
<p class="muted" style="margin:.25rem 0"><a href="{{ route('admin.reports', ['r' => $restaurant->slug]) }}">← Reportes de {{ $restaurant->name }}</a></p>
<h1 style="margin-bottom:.25rem">{{ $d['period']['label'] }}</h1>
<p class="muted" style="margin-top:0">
    <a href="{{ route('admin.reports.show', [$restaurant, $prev]) }}">← Semana anterior</a>
    @if ($next) · <a href="{{ route('admin.reports.show', [$restaurant, $next]) }}">Semana siguiente →</a>@endif
</p>

<section>
    <div class="row" style="align-items:center">
        <div class="muted" style="flex:1 1 18rem">
            @if ($report)
                Generado {{ $report->generated_at->timezone($restaurant->timezone)->locale('es')->isoFormat('D MMM YYYY, HH:mm') }}.
                @if ($report->emailed_at) Enviado a {{ $report->recipients }} el {{ $report->emailed_at->timezone($restaurant->timezone)->locale('es')->isoFormat('D MMM, HH:mm') }}. @else Sin enviar. @endif
                @if ($report->summary_error)<br><span style="color:var(--bad)">Resumen: {{ $report->summary_error }}</span>@endif
                @if ($report->email_error && ! $report->emailed_at)<br><span style="color:var(--bad)">Correo: {{ $report->email_error }}</span>@endif
            @else
                Vista previa con los datos de ahora (no guardada).
            @endif
        </div>
        <form method="post" action="{{ route('admin.reports.generate', [$restaurant, $d['period']['start']]) }}" style="flex:0 0 auto">
            @csrf
            <input type="hidden" name="summary" value="{{ $summaries ? 1 : 0 }}">
            <button type="submit" class="secondary">{{ $report ? 'Actualizar' : 'Generar' }}{{ $summaries ? ' con resumen' : '' }}</button>
        </form>
        <form method="post" action="{{ route('admin.reports.send', [$restaurant, $d['period']['start']]) }}" style="flex:0 0 auto"
              onsubmit="return confirm({{ \Illuminate\Support\Js::from('¿Enviar el reporte a '.implode(', ', $recipients).'?') }})">
            @csrf
            <button type="submit">{{ $report?->emailed_at ? 'Reenviar' : 'Enviar' }} por correo</button>
        </form>
    </div>
    <p class="muted" style="margin-bottom:0">
        Descargar: <a href="{{ route('admin.reports.json', [$restaurant, $d['period']['start']]) }}">JSON</a>
        · CSV:
        @foreach (['meseros' => 'meseros', 'sucursales' => 'sucursales', 'preguntas' => 'preguntas', 'dias' => 'días', 'clics' => 'clics', 'mensajes' => 'mensajes'] as $t => $label)
            <a href="{{ route('admin.reports.csv', [$restaurant, $d['period']['start'], 'tabla' => $t]) }}">{{ $label }}</a>@unless ($loop->last), @endunless
        @endforeach
    </p>
</section>

<section>
    @include('reports.body', ['d' => $d, 'summary' => $summary])
</section>
@endsection
