@extends('admin.layout')
@section('title', 'Reportes')
@section('content')
<h1>Reportes semanales</h1>

@if ($restaurants->count() > 1)
<form method="get" action="{{ route('admin.reports') }}" style="margin-bottom:16px">
    <label for="r">Restaurante</label>
    <select id="r" name="r" onchange="this.form.submit()">
        @foreach ($restaurants as $r)
            <option value="{{ $r->slug }}" @selected($r->id === $restaurant->id)>{{ $r->name }}</option>
        @endforeach
    </select>
</form>
@endif

<section>
    <h2>{{ $restaurant->name }}</h2>
    <table>
        <thead><tr><th>Semana</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        @foreach ($weeks as $w)
            <tr>
                <td><a href="{{ route('admin.reports.show', [$restaurant, $w['start']]) }}">{{ $w['label'] }}</a>@if ($w['current']) <span class="muted">(en curso)</span>@endif</td>
                <td class="muted">
                    @if ($w['report']?->emailed_at)
                        Enviado {{ $w['report']->emailed_at->timezone($restaurant->timezone)->locale('es')->isoFormat('D MMM, HH:mm') }}
                    @elseif ($w['report'])
                        Generado, sin enviar
                    @else
                        —
                    @endif
                </td>
                <td style="white-space:nowrap;text-align:right"><a class="btn secondary" href="{{ route('admin.reports.show', [$restaurant, $w['start']]) }}">Ver</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="muted">El reporte de la semana anterior se genera y envía solo, cada {{ $sendDay }} a las {{ config('tapflower.report.send_time') }} (hora del restaurante). Las semanas sin actividad no se envían.</p>
</section>

@if (auth()->user()->allows('content', $restaurant))
<section>
    <h2>Destinatarios</h2>
    <form method="post" action="{{ route('admin.reports.recipients', $restaurant) }}">
        @csrf
        <div class="row">
            <div>
                <label for="report_email">Correos (separados por coma). Vacío: el correo de alertas.</label>
                <input id="report_email" name="report_email" value="{{ old('report_email', $restaurant->report_email) }}" placeholder="{{ $restaurant->alert_email }}">
            </div>
            <div style="flex:0 0 auto"><button type="submit">Guardar</button></div>
        </div>
        <p class="muted">Ahora se envía a: {{ implode(', ', $recipients) ?: 'nadie (sin correos válidos)' }}</p>
    </form>
</section>
@else
<p class="muted">El reporte se envía cada {{ $sendDay }} a: {{ implode(', ', $recipients) ?: 'nadie' }}.</p>
@endif

@if (! $summaries && auth()->user()->is_admin)
<p class="muted">El resumen escrito por Claude está desactivado: falta <code>ANTHROPIC_API_KEY</code> en el <code>.env</code> del servidor. Los reportes salen solo con los números.</p>
@endif
@endsection
