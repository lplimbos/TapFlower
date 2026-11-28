<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @unless (app()->environment("production"))<meta name="robots" content="noindex,nofollow">@endunless
    <title>{{ $restaurant->name ?? 'TapFlower' }}</title>
    <style>body{font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;color:#123}</style>
</head>
<body>
    <main style="text-align:center">
        <h1>{{ $restaurant->name ?? 'TapFlower' }}</h1>
        <p>Próximamente · Coming soon</p>
    </main>
</body>
</html>
