@php($theme = \App\Support\AdminTheme::for($restaurant ?? null))
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow">
    <meta name="referrer" content="same-origin">
    <meta name="theme-color" content="{{ $theme->vars['seed-2'] }}">
    <title>@yield('title') · {{ $theme->branded() ? $theme->restaurant->name : 'TapFlower' }}</title>
    @if ($theme->icon)<link rel="icon" href="{{ $theme->icon }}">@else<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Cg fill='%23f5b700'%3E%3Cellipse cx='16' cy='6' rx='3.2' ry='6'/%3E%3Cellipse cx='16' cy='26' rx='3.2' ry='6'/%3E%3Cellipse cx='6' cy='16' rx='6' ry='3.2'/%3E%3Cellipse cx='26' cy='16' rx='6' ry='3.2'/%3E%3C/g%3E%3Ccircle cx='16' cy='16' r='6.5' fill='%233a2716'/%3E%3C/svg%3E">@endif
    @if ($theme->fontsUrl)<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="{{ $theme->fontsUrl }}">@endif
    <style>
        {!! $theme->css() !!}
        *{box-sizing:border-box}
        [hidden]{display:none!important}
        html{background:var(--seed)}
        body{margin:0;min-height:100vh;min-height:100dvh;font-family:var(--body);color:var(--ink);line-height:1.45;-webkit-text-size-adjust:100%;
            display:flex;flex-direction:column;align-items:center;justify-content:flex-start;
            background:linear-gradient(180deg,var(--seed-2) 0,var(--seed) 34vh,var(--cream) 34vh,var(--cream) 100%);
            padding:max(2rem,env(safe-area-inset-top)) 1rem max(2rem,env(safe-area-inset-bottom))}
        .head{display:flex;flex-direction:column;align-items:center;gap:.5rem;color:var(--side-head);text-align:center;margin:1rem 0 1.5rem;min-height:110px;justify-content:center}
        .head img{display:block;max-height:110px;width:auto;max-width:min(260px,70vw)}
        .head img.wide{max-height:none;width:min(260px,70vw)}
        .head b{font-family:var(--serif);font-size:1.9rem;line-height:1.1}
        .head small{font-size:.75rem;letter-spacing:.12em;text-transform:uppercase;color:var(--side-muted)}
        .head svg{width:64px;height:64px}
        .badge-logo{display:grid;place-content:center;width:96px;height:96px;border-radius:50%;border:3px solid var(--sun);font:700 .85rem/1.1 var(--serif);text-transform:uppercase;padding:.6rem}
        .card{width:100%;max-width:25rem;background:var(--card-solid);border:1px solid var(--line);border-radius:18px;padding:1.6rem 1.4rem;
            box-shadow:0 1px 2px rgba(0,0,0,.06),0 18px 40px -18px rgba(0,0,0,.35)}
        h1{font-family:var(--serif);color:var(--heading);font-size:1.5rem;font-weight:600;margin:0 0 .35rem;line-height:1.2}
        .lead{color:var(--muted);margin:0 0 1.2rem;font-size:.95rem}
        label{display:block;font-size:.88rem;color:var(--muted);margin:0 0 .3rem;font-weight:500}
        .field{margin-bottom:1rem}
        input{font:inherit;font-size:16px;color:var(--ink);width:100%;padding:.75rem .85rem;border:1px solid var(--field-line);border-radius:12px;background:#fff}
        input:focus{outline:none;border-color:var(--sun-deep);box-shadow:0 0 0 3px color-mix(in srgb,var(--sun-deep) 30%,transparent)}
        input.code{font:600 1.7rem/1 ui-monospace,"SF Mono",Consolas,monospace;letter-spacing:.45em;text-align:center;padding:.8rem .5rem .8rem 1rem}
        .check{display:flex;gap:.55rem;align-items:flex-start;font-size:.9rem;color:var(--ink);margin:0 0 1.1rem}
        .check input{width:1.15rem;height:1.15rem;margin:.1rem 0 0;accent-color:var(--sun-deep);flex:none}
        button{font:inherit;font-weight:650;width:100%;padding:.85rem 1rem;border:0;border-radius:12px;background:var(--sun);color:var(--sun-ink);cursor:pointer;font-size:1rem;box-shadow:inset 0 -2px 0 rgba(0,0,0,.1)}
        button:hover{background:var(--sun-hover)}
        button.link{background:none;box-shadow:none;color:var(--link);width:auto;padding:0;font-weight:600;font-size:.9rem;text-decoration:underline}
        :focus-visible{outline:2px solid var(--sun-deep);outline-offset:2px}
        a{color:var(--link)}
        .alt{margin:1.1rem 0 0;font-size:.9rem;text-align:center;color:var(--muted)}
        .msg{border-radius:12px;padding:.75rem .9rem;margin:0 0 1rem;font-size:.92rem}
        .msg.ok{background:#e7f1df;color:#2f5521;border:1px solid #cfe2c2}
        .msg.err{background:#fbe7e1;color:#9a3521;border:1px solid #f1c9bd}
        .pwrow{position:relative}
        .pwrow input{padding-right:5.5rem}
        .pwrow .show{position:absolute;right:.4rem;top:50%;transform:translateY(-50%);width:auto;padding:.4rem .6rem;font-size:.82rem;background:var(--sun-soft);color:var(--ink);box-shadow:none}
        .hint{font-size:.82rem;color:var(--muted);margin:.35rem 0 0}
        .lock{display:flex;gap:.5rem;align-items:center;justify-content:center;color:var(--muted);font-size:.78rem;margin-top:1.4rem}
        .lock svg{width:14px;height:14px}
        footer{margin-top:auto;padding-top:2rem;font-size:.75rem;color:var(--muted);letter-spacing:.04em;text-align:center}
    </style>
</head>
<body>
    <div class="head">
        @if ($theme->branded() && $theme->logo)
            <img src="{{ $theme->logo }}" alt="{{ $theme->restaurant->name }}" @class(['wide' => $theme->wideLogo()])>
        @elseif ($theme->branded() && $theme->badge)
            <span class="badge-logo">@foreach ($theme->badge as $line)<span>{{ $line }}</span>@endforeach</span>
        @elseif ($theme->branded())
            <b>{{ $theme->restaurant->name }}</b>
        @else
            <svg viewBox="0 0 40 40" aria-hidden="true"><g transform="translate(20 20)">@foreach (range(0, 15) as $i)<ellipse rx="3.4" ry="9" cy="-10.5" fill="{{ $i % 2 ? '#f5b700' : '#ffcf3f' }}" transform="rotate({{ $i * 22.5 }})"/>@endforeach<circle r="8" fill="#3a2716"/></g></svg>
            <b>TapFlower</b>
        @endif
        <small>Panel de administración</small>
    </div>
    <main class="card">
        @if (session('status'))<div class="msg ok" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="msg err" role="alert">{{ $errors->first() }}</div>@endif
        @yield('content')
        <div class="lock"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 018 0v3"/></svg>Conexión cifrada · nunca le pediremos su contraseña por mensaje</div>
    </main>
    <footer>TapFlower · Marketing Sunflower</footer>
    <script>
    document.querySelectorAll('.pwrow .show').forEach(b => b.addEventListener('click', () => {
        const i = b.previousElementSibling; const show = i.type === 'password';
        i.type = show ? 'text' : 'password'; b.textContent = show ? 'Ocultar' : 'Mostrar'; i.focus();
    }));
    document.querySelectorAll('form').forEach(f => f.addEventListener('submit', () => {
        const b = f.querySelector('button[type=submit]'); if (b) setTimeout(() => { b.disabled = true; }, 0);
    }));
    </script>
</body>
</html>
