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
        :root{--r:10px}
        *{box-sizing:border-box}
        [hidden]{display:none!important}
        html{background:var(--cream)}
        /* Two halves on a computer: the restaurant's header band with its logo, and the form on the
           page colour. On a phone the band shrinks to the top and the form rises over it like a sheet. */
        body{margin:0;min-height:100vh;min-height:100dvh;font-family:var(--body);color:var(--ink);line-height:1.5;-webkit-text-size-adjust:100%;
            display:grid;grid-template-columns:minmax(18rem,5fr) 7fr;background:var(--cream)}
        .head{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.9rem;background:var(--seed);color:var(--side-head);text-align:center;padding:3rem 2rem;overflow:hidden}
        .head img{display:block;max-height:150px;width:auto;max-width:min(300px,80%)}
        .head img.wide{max-height:none;width:min(300px,80%)}
        .head b{font-family:var(--serif);font-size:2.2rem;line-height:1.1;font-weight:600}
        .head small{font-size:.92rem;color:var(--side-muted)}
        .head svg{width:76px;height:76px}
        .badge-logo{display:grid;place-content:center;width:112px;height:112px;border-radius:50%;border:3px solid var(--sun);font:700 .95rem/1.1 var(--serif);text-transform:uppercase;padding:.6rem}
        .side-r{position:relative;z-index:1;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:3rem 1.5rem 1.5rem;min-width:0}
        .card{width:100%;max-width:24rem;margin-block:auto}
        h1{font-family:var(--serif);color:var(--heading);font-size:clamp(1.7rem,1.2rem + 1.4vw,2.2rem);font-weight:600;margin:0 0 .4rem;line-height:1.15;letter-spacing:-.015em}
        .lead{color:var(--muted);margin:0 0 1.5rem;font-size:.98rem}
        label{display:block;font-size:.9rem;color:var(--ink);margin:0 0 .35rem;font-weight:600}
        .field{margin-bottom:1.05rem}
        input{font:inherit;font-size:16px;color:var(--ink);width:100%;padding:.78rem .9rem;border:1px solid var(--field-line);border-radius:var(--r);background:var(--card-solid);transition:border-color .15s,box-shadow .15s}
        input:hover{border-color:color-mix(in srgb,var(--field-line) 60%,var(--ink) 25%)}
        input:focus{outline:none;border-color:var(--sun-deep);box-shadow:0 0 0 3px color-mix(in srgb,var(--sun-deep) 28%,transparent)}
        input.code{font:600 1.8rem/1 ui-monospace,"SF Mono",Consolas,monospace;letter-spacing:.45em;text-align:center;padding:.85rem .5rem .85rem 1rem}
        .check{display:flex;gap:.6rem;align-items:flex-start;font-size:.9rem;color:var(--ink);margin:0 0 1.2rem;font-weight:400}
        .check input{width:1.15rem;height:1.15rem;margin:.15rem 0 0;accent-color:var(--sun-deep);flex:none}
        button{font:inherit;font-weight:650;width:100%;padding:.85rem 1rem;border:0;border-radius:var(--r);background:var(--sun);color:var(--sun-ink);cursor:pointer;font-size:1rem;transition:background .15s}
        button:hover{background:var(--sun-hover)}
        button:disabled{opacity:.6;cursor:progress}
        button.link{background:none;color:var(--link);width:auto;padding:0;font-weight:600;font-size:.92rem;text-decoration:underline;text-underline-offset:.18em}
        :focus-visible{outline:2px solid var(--sun-deep);outline-offset:2px}
        a{color:var(--link);text-underline-offset:.18em}
        .alt{margin:1.2rem 0 0;font-size:.92rem;text-align:center;color:var(--muted)}
        .msg{border-radius:var(--r);padding:.75rem .9rem;margin:0 0 1.1rem;font-size:.93rem;font-weight:500}
        .msg.ok{background:#e7f1df;color:#2f5521;border:1px solid #cfe2c2}
        .msg.err{background:#fbe7e1;color:#9a3521;border:1px solid #f1c9bd}
        .pwrow{position:relative}
        .pwrow input{padding-right:5.8rem}
        .pwrow .show{position:absolute;right:.35rem;top:50%;transform:translateY(-50%);width:auto;padding:.42rem .65rem;font-size:.84rem;background:transparent;color:var(--link);border-radius:calc(var(--r) - 3px)}
        .pwrow .show:hover{background:var(--sun-soft)}
        .hint{font-size:.84rem;color:var(--muted);margin:.4rem 0 0}
        .lock{display:flex;gap:.5rem;align-items:flex-start;color:var(--muted);font-size:.82rem;margin-top:2rem;padding-top:1.1rem;border-top:1px solid var(--line)}
        .lock svg{width:15px;height:15px;flex:none;margin-top:.15rem}
        footer{padding-top:2.5rem;font-size:.78rem;color:var(--muted);text-align:center}
        @media (max-width:52rem){
            body{grid-template-columns:minmax(0,1fr);grid-template-rows:auto 1fr;background:var(--seed)}
            .head{padding:max(2rem,env(safe-area-inset-top)) 1.5rem 3.2rem;gap:.6rem}
            .head img{max-height:92px}
            .head img.wide{width:min(220px,70vw)}
            .head b{font-size:1.8rem}
            .head svg{width:56px;height:56px}
            .badge-logo{width:88px;height:88px;font-size:.8rem}
            .card{margin-block:0}
            footer{margin-top:auto}
            .side-r{background:var(--cream);border-radius:22px 22px 0 0;margin-top:-1.6rem;justify-content:flex-start;padding:2rem 1.25rem max(1.25rem,env(safe-area-inset-bottom))}
        }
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
        <small>@if ($theme->branded())Panel de administración de {{ $theme->restaurant->name }}@else Panel de administración @endif</small>
    </div>
    <div class="side-r">
    <main class="card">
        @if (session('status'))<div class="msg ok" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="msg err" role="alert">{{ $errors->first() }}</div>@endif
        @yield('content')
        <div class="lock"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 018 0v3"/></svg>Su conexión va cifrada. Nunca le pediremos su contraseña por mensaje ni por teléfono.</div>
    </main>
    <footer>Con TapFlower, de Marketing Sunflower</footer>
    </div>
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
