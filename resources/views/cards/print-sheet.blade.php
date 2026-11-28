<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Lote {{ $batch }} · {{ $restaurant->name }}</title>
<style>
    @page { size: letter; margin: 12mm; }
    * { box-sizing: border-box; }
    body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #111; margin: 0; }
    header { margin-bottom: 8mm; }
    h1 { font-size: 16pt; margin: 0 0 2mm; }
    header p { margin: 0; font-size: 10pt; color: #444; }
    .grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6mm 4mm; }
    .card { border: 0.3mm dashed #bbb; border-radius: 2mm; padding: 3mm; text-align: center; break-inside: avoid; }
    .card svg { width: 24mm; height: 24mm; display: block; margin: 0 auto 2mm; }
    .code { font: 700 14pt/1 ui-monospace, "SF Mono", Consolas, "Courier New", monospace; letter-spacing: 1.5pt; }
</style>
</head>
<body>
<header>
    <h1>{{ $restaurant->name }} · lote {{ $batch }} · {{ count($cards) }} tarjetas</h1>
    <p>Hoja de prueba: cada QR abre {{ $baseUrl }}/c/CÓDIGO?q. El código impreso debe coincidir con su QR.</p>
</header>
<div class="grid">
@foreach ($cards as $card)
    <div class="card">{!! $card['svg'] !!}<div class="code">{{ $card['code'] }}</div></div>
@endforeach
</div>
</body>
</html>
