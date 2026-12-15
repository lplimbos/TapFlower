@php($a = $alert)
<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Alerta TapFlower</title></head>
<body style="margin:0;padding:0;background:#f1f5f8;font-family:-apple-system,'Segoe UI',Helvetica,Arial,sans-serif;color:#10263f;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f8;padding:24px 12px;">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:14px;overflow:hidden;">
    <tr><td style="background:#163a63;color:#f1f5f8;padding:18px 22px;">
        <div style="font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#a9c0d6;">Alerta TapFlower</div>
        <div style="font-size:20px;font-weight:700;margin-top:4px;">{{ $a['restaurant'] }}@if ($a['branch']) · {{ $a['branch'] }}@endif</div>
        @if ($a['when'])<div style="font-size:14px;color:#a9c0d6;margin-top:2px;">{{ ucfirst($a['when']) }}</div>@endif
    </td></tr>

    @if ($a['low'])
    <tr><td style="padding:20px 22px 4px;">
        <div style="font-size:13px;font-weight:700;color:#c43f22;text-transform:uppercase;letter-spacing:.06em;">Calificación baja</div>
        @foreach ($a['low'] as $l)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:10px;background:#fdf1ee;border-radius:10px;">
            <tr><td style="padding:12px 14px;font-size:15px;">{{ $l['question'] }}</td>
                <td style="padding:12px 14px;font-size:22px;font-weight:800;color:#c43f22;white-space:nowrap;text-align:right;">{{ $l['score'] }}/5</td></tr>
        </table>
        @endforeach
    </td></tr>
    @endif

    @foreach ($a['messages'] as $m)
    <tr><td style="padding:20px 22px 4px;">
        <div style="font-size:13px;font-weight:700;color:#163a63;text-transform:uppercase;letter-spacing:.06em;">Mensaje para el gerente</div>
        <div style="margin-top:10px;padding:14px;background:#f1f5f8;border-left:4px solid #f6b33c;border-radius:8px;font-size:16px;line-height:1.5;white-space:pre-wrap;">{{ $m['text'] }}</div>
        <div style="margin-top:10px;font-size:14px;line-height:1.6;">
            @if ($m['name'] || $m['phone'] || $m['email'])
                <strong>Contacto:</strong>
                {{ $m['name'] ?: 'Sin nombre' }}
                @if ($m['phone']) · <a href="tel:{{ preg_replace('/[^0-9+]/', '', $m['phone']) }}" style="color:#0b5fa5;">{{ $m['phone'] }}</a>@endif
                @if ($m['email']) · <a href="mailto:{{ $m['email'] }}" style="color:#0b5fa5;">{{ $m['email'] }}</a>@endif
            @else
                <span style="color:#586d82;">Sin datos de contacto (mensaje anónimo).</span>
            @endif
        </div>
    </td></tr>
    @endforeach

    <tr><td style="padding:18px 22px 6px;">
        <table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:1.7;color:#10263f;">
            @if ($a['per_waiter'] ?? true)<tr><td style="color:#586d82;padding-right:14px;">Mesero</td><td>{{ $a['waiter'] ?: 'Sin asignar' }}</td></tr>@endif
            @if ($a['card'])<tr><td style="color:#586d82;padding-right:14px;">Tarjeta</td><td>{{ $a['card'] }}@if ($a['via']) ({{ $a['via'] }})@endif</td></tr>@endif
            @if ($a['language'])<tr><td style="color:#586d82;padding-right:14px;">Idioma</td><td>{{ $a['language'] === 'en' ? 'Inglés' : 'Español' }}</td></tr>@endif
            @foreach ($a['others'] as $o)
            <tr><td style="color:#586d82;padding-right:14px;vertical-align:top;">{{ $o['question'] }}</td><td style="vertical-align:top;">{{ $o['answer'] }}</td></tr>
            @endforeach
        </table>
    </td></tr>

    <tr><td style="padding:16px 22px 22px;font-size:12px;color:#586d82;line-height:1.5;">
        @if (collect($a['messages'])->pluck('email')->filter()->isNotEmpty())
        Si responde a este correo, la respuesta le llega al cliente.
        @else
        Este correo se envía desde una dirección que no recibe respuestas.
        @endif
        Las encuestas son anónimas; solo hay datos de contacto si el cliente decidió dejarlos.
    </td></tr>
</table>
<div style="font-size:12px;color:#586d82;margin-top:12px;">TapFlower · Marketing Sunflower</div>
</td></tr>
</table>
</body>
</html>
