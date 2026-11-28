<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · TapFlower</title>
    <style>
        :root{--ok:#137333;--bad:#b3261e;--muted:#5f6368;--line:#dadce0;--brand:#0b5fa5}
        *{box-sizing:border-box}
        body{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;margin:0;color:#202124;background:#f8f9fa;line-height:1.4}
        nav{background:#fff;border-bottom:1px solid var(--line);padding:.75rem 1rem;display:flex;gap:1rem;align-items:center;flex-wrap:wrap}
        nav strong{margin-right:auto}
        nav a{color:var(--brand);text-decoration:none}
        nav a.on{font-weight:700}
        main{max-width:56rem;margin:0 auto;padding:1rem}
        h1{font-size:1.35rem;margin:.5rem 0 1rem}
        h2{font-size:1.05rem;margin:0 0 .75rem}
        section{background:#fff;border:1px solid var(--line);border-radius:10px;padding:1rem;margin-bottom:1rem}
        table{width:100%;border-collapse:collapse;font-size:.95rem}
        th,td{text-align:left;padding:.5rem .4rem;border-bottom:1px solid var(--line)}
        th{color:var(--muted);font-weight:600;font-size:.85rem}
        label{display:block;font-size:.9rem;color:var(--muted);margin-bottom:.25rem}
        input,select{font:inherit;padding:.55rem .6rem;border:1px solid var(--line);border-radius:8px;width:100%;background:#fff}
        button,.btn{font:inherit;font-weight:600;padding:.7rem 1rem;border-radius:8px;border:0;background:var(--brand);color:#fff;cursor:pointer;text-decoration:none;display:inline-block}
        button.secondary,.btn.secondary{background:#e8f0fe;color:var(--brand)}
        button.danger{background:var(--bad)}
        button:disabled{opacity:.45;cursor:not-allowed}
        .row{display:flex;gap:.75rem;flex-wrap:wrap;align-items:end}
        .row>*{flex:1 1 10rem}
        .flash{background:#e6f4ea;color:var(--ok);border-radius:8px;padding:.75rem 1rem;margin-bottom:1rem}
        .error{background:#fce8e6;color:var(--bad);border-radius:8px;padding:.75rem 1rem;margin-bottom:1rem}
        .muted{color:var(--muted);font-size:.9rem}
        .badge{display:inline-block;min-width:1.4em;padding:0 .4em;border-radius:1em;background:var(--bad);color:#fff;font-size:.75rem;font-weight:700;text-align:center}
        .pill{display:inline-block;padding:.1rem .5rem;border-radius:1em;font-size:.8rem;background:#e8f0fe;color:var(--brand)}
        .pill.off{background:#f1f3f4;color:var(--muted)}
        .pill.bad{background:#fce8e6;color:var(--bad)}
        .pill.ok{background:#e6f4ea;color:var(--ok)}
        .tabs{display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:.75rem}
        .tabs a{padding:.35rem .75rem;border-radius:1em;text-decoration:none;color:var(--brand);background:#fff;border:1px solid var(--line)}
        .tabs a.on{background:var(--brand);color:#fff;border-color:var(--brand)}
        td form{margin:0}
        .inline{display:flex;gap:.4rem;align-items:center;flex-wrap:wrap}
        .inline>*{flex:0 1 auto;width:auto}
        button.small,.btn.small{padding:.4rem .7rem;font-size:.9rem}
        textarea{font:inherit;padding:.55rem .6rem;border:1px solid var(--line);border-radius:8px;width:100%;background:#fff}
        fieldset{border:1px solid var(--line);border-radius:8px;padding:.75rem;margin:0 0 .75rem}
        legend{font-weight:600;padding:0 .3rem}
        .grid2{display:grid;grid-template-columns:1fr 1fr;gap:.5rem .75rem}
        @media (max-width:40rem){.grid2{grid-template-columns:1fr}}
        code,.mono{font-family:ui-monospace,"SF Mono",Consolas,monospace}
    </style>
</head>
<body>
<nav>
    <strong>TapFlower admin</strong>
    @php
        $navUser = auth()->user();
        $navList = $navUser?->accessibleRestaurants() ?? collect();
        $navR = request()->route('restaurant');
        $navR = $navR instanceof \App\Models\Restaurant ? $navR
            : ($navList->firstWhere('slug', request()->query('r')) ?? $navList->first());
        $navPending = $navR ? \App\Models\ManagerMessage::where('restaurant_id', $navR->id)->whereNull('handled_at')->count() : 0;
        $navCan = fn (string $a) => $navUser && $navUser->allows($a, $navR);
    @endphp
    @if ($navList->count() > 1 && $navR)
    <select aria-label="Restaurante" style="width:auto" onchange="location.href=this.value">
        @foreach ($navList as $r)
            @php($sameRoute = request()->route('restaurant') && request()->route()->getName() && ! str_contains((string) request()->route()->uri(), '{week}') ? route(request()->route()->getName(), $r) : route('admin.reports', ['r' => $r->slug]))
            <option value="{{ $sameRoute }}" @selected($r->id === $navR->id)>{{ $r->name }}</option>
        @endforeach
    </select>
    @endif
    <a href="{{ route('admin.reports', $navR ? ['r' => $navR->slug] : []) }}" @class(['on' => request()->routeIs('admin.reports*')])>Reportes</a>
    @if ($navR && $navCan('manage'))
    <a href="{{ route('admin.messages', $navR) }}" @class(['on' => request()->routeIs('admin.messages*')])>Mensajes @if ($navPending)<span class="badge">{{ $navPending }}</span>@endif</a>
    <a href="{{ route('admin.team', $navR) }}" @class(['on' => request()->routeIs('admin.team*')])>Equipo</a>
    <a href="{{ route('admin.rcards', $navR) }}" @class(['on' => request()->routeIs('admin.rcards*')])>Tarjetas</a>
    @endif
    @if ($navR && $navCan('content'))
    <a href="{{ route('admin.page', $navR) }}" @class(['on' => request()->routeIs('admin.page*')])>Página</a>
    <a href="{{ route('admin.branches', $navR) }}" @class(['on' => request()->routeIs('admin.branches*')])>Sucursales</a>
    <a href="{{ route('admin.survey', $navR) }}" @class(['on' => request()->routeIs('admin.survey*')])>Encuesta</a>
    @endif
    @if ($navUser?->is_admin)
    <a href="{{ route('admin.cards') }}" @class(['on' => request()->routeIs('admin.cards*')])>Lotes</a>
    <a href="{{ route('admin.check') }}" @class(['on' => request()->routeIs('admin.check*')])>Revisar tarjeta</a>
    <a href="{{ route('admin.users') }}" @class(['on' => request()->routeIs('admin.users*')])>Usuarios</a>
    @endif
    @if ($navUser)
    <form method="post" action="{{ route('admin.logout') }}" style="margin:0"><input type="hidden" name="_token" value="{{ csrf_token() }}"><button type="submit" class="small secondary" title="{{ $navUser->email }}">Salir</button></form>
    @endif
</nav>
<main>
    @if (session('status'))<div class="flash">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
    @yield('content')
</main>
</body>
</html>
