<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Reporte semanal TapFlower</title></head>
<body style="margin:0;padding:0;background:#f1f5f8;font-family:-apple-system,'Segoe UI',Helvetica,Arial,sans-serif;color:#10263f;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f8;padding:24px 12px;">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;background:#ffffff;border-radius:14px;overflow:hidden;">
    <tr><td style="background:#163a63;color:#f1f5f8;padding:18px 22px;">
        <div style="font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#a9c0d6;">Reporte semanal TapFlower</div>
        <div style="font-size:20px;font-weight:700;margin-top:4px;">{{ $d['restaurant']['name'] }}</div>
        <div style="font-size:14px;color:#a9c0d6;margin-top:2px;">{{ $d['period']['label'] }}</div>
    </td></tr>
    <tr><td style="padding:20px 22px 4px;">
        @include('reports.body', ['d' => $d, 'summary' => $summary])
    </td></tr>
    <tr><td style="padding:4px 22px 22px;font-size:12px;color:#586d82;line-height:1.5;">
        Las encuestas son anónimas. Visitas = toques del chip, escaneos del QR y aperturas del enlace del restaurante (sin bots ni repeticiones del mismo teléfono en un minuto).
        @if ($summary) El resumen lo redacta una IA a partir de estos números; revíselo con criterio. @endif
        <br>Este correo se envía desde una dirección que no recibe respuestas. TapFlower · Marketing Sunflower.
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
