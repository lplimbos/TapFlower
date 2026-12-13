@php
    $navUser = auth()->user();
    $navList = $navUser?->accessibleRestaurants() ?? collect();
    $navR = request()->route('restaurant');
    // Pages that belong to no restaurant (Marketing Sunflower's) keep the one you were on.
    $agencyPage = ! $navR instanceof \App\Models\Restaurant;
    $navR = ! $agencyPage ? $navR
        : ($navList->firstWhere('slug', request()->query('r'))
            ?? $navList->firstWhere('slug', session('admin.restaurant'))
            ?? $navList->first());
    if ($navR) {
        session(['admin.restaurant' => $navR->slug, 'login.theme' => $navR->slug]);
    }
    // The restaurant's own look; Marketing Sunflower's pages (Restaurantes, Usuarios, Lotes…) keep the sunflower.
    $theme = \App\Support\AdminTheme::for($agencyPage && $navUser?->is_admin && ! request()->routeIs('admin.reports*', 'admin.account*') ? null : $navR);
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $theme->vars['seed-2'] }}">
    <title>@yield('title') · {{ $theme->branded() ? $theme->restaurant->name : 'TapFlower' }}</title>
    @if ($theme->icon)
    <link rel="icon" href="{{ $theme->icon }}">
    @else
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Cg fill='%23f5b700'%3E%3Cellipse cx='16' cy='6' rx='3.2' ry='6'/%3E%3Cellipse cx='16' cy='26' rx='3.2' ry='6'/%3E%3Cellipse cx='6' cy='16' rx='6' ry='3.2'/%3E%3Cellipse cx='26' cy='16' rx='6' ry='3.2'/%3E%3C/g%3E%3Ccircle cx='16' cy='16' r='6.5' fill='%233a2716'/%3E%3C/svg%3E">
    @endif
    @if ($theme->fontsUrl)
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="{{ $theme->fontsUrl }}">
    @endif
    <style>
        :root{
            --sun:#f5b700;--sun-deep:#e08e0b;--sun-soft:#fff1c4;--sun-ink:#3a2716;--sun-hover:#ffc61a;
            --seed:#3a2716;--seed-2:#2e2014;--ink:#2b2118;--muted:#7a6a58;--link:#8a5a00;--heading:#3a2716;
            --side-ink:#f1e3c6;--side-head:#fff4d6;--side-muted:#a8916d;--glow-a:#ffe8a3;--glow-b:#f7e3b5;
            --cream:#fff8e7;--card-solid:#fffdf6;--line:#efe3c8;--field-line:#e4d5b4;
            --leaf:#4e7d3a;--leaf-soft:#e7f1df;--bad:#b3402a;--bad-soft:#fbe7e1;
            --radius:16px;--shadow:0 1px 2px rgba(20,14,8,.06),0 8px 24px -12px rgba(20,14,8,.2);
            --serif:"Iowan Old Style","Palatino Linotype",Palatino,"Book Antiqua",Georgia,serif;
            --body:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;
        }
        {!! $theme->css() !!}
        :root{
            --card:color-mix(in srgb,var(--card-solid) 92%,transparent);
            /* names the page views already use */
            --ok:var(--leaf);--brand:var(--seed);--petal:var(--sun);
        }
        *{box-sizing:border-box}
        html{background:var(--cream)}
        body{font-family:var(--body);margin:0;color:var(--ink);line-height:1.45;min-height:100vh;-webkit-text-size-adjust:100%;
            background:radial-gradient(1200px 700px at 105% -10%,var(--glow-a) 0%,transparent 60%),radial-gradient(900px 600px at -10% 110%,var(--glow-b) 0%,transparent 55%),var(--cream);background-attachment:fixed}
        #petals{position:fixed;inset:0;width:100vw;height:100vh;z-index:0;pointer-events:none}
        [hidden]{display:none!important}

        /* Shell: sidebar + content */
        .shell{position:relative;z-index:1;display:grid;grid-template-columns:15.5rem 1fr;min-height:100vh}
        .side{position:sticky;top:0;height:100vh;height:100dvh;overflow:auto;background:linear-gradient(180deg,var(--seed-2),var(--seed));color:var(--side-ink);padding:1.25rem .9rem;display:flex;flex-direction:column;gap:.25rem}
        .brand{display:flex;align-items:center;gap:.6rem;color:var(--side-head);text-decoration:none;padding:.25rem .5rem 1rem}
        .brand svg{width:34px;height:34px;flex:none;filter:drop-shadow(0 2px 6px rgba(245,183,0,.35))}
        .brand b{font-family:var(--serif);font-size:1.3rem;letter-spacing:.01em;line-height:1.15}
        .brand small{display:block;font-size:.72rem;color:var(--side-muted);letter-spacing:.08em;text-transform:uppercase}
        .brand.logo{flex-direction:column;align-items:flex-start;gap:.5rem}
        .brand.logo img{display:block;max-width:100%;height:auto;max-height:88px;width:auto}
        .brand.logo img.wide{max-height:none;width:180px}
        .brand .badge-logo{display:grid;place-content:center;width:64px;height:64px;border-radius:50%;border:2px solid var(--sun);font:700 .7rem/1.1 var(--serif);text-align:center;text-transform:uppercase;letter-spacing:.04em;padding:.4rem}
        .side select{background:rgba(255,255,255,.08);color:var(--side-head);border:1px solid rgba(255,255,255,.16);margin:0 0 .75rem}
        .side select option{color:#1a1a1a;background:#fff}
        .side .grp{font-size:.7rem;letter-spacing:.12em;text-transform:uppercase;color:var(--side-muted);padding:.9rem .6rem .3rem}
        .side a.nav{display:flex;align-items:center;gap:.65rem;padding:.6rem .65rem;border-radius:10px;color:var(--side-ink);text-decoration:none;font-size:.95rem}
        .side a.nav svg{width:18px;height:18px;flex:none;opacity:.8}
        .side a.nav:hover{background:rgba(255,255,255,.07)}
        .side a.nav.on{background:var(--sun);color:var(--sun-ink);font-weight:650}
        .side a.nav.on svg{opacity:1}
        .side .badge{margin-left:auto}
        .side .agency{margin-top:.9rem;border-top:1px solid rgba(255,255,255,.1);display:flex;flex-direction:column;gap:.25rem}
        .side .foot{margin-top:auto;padding-top:1rem;border-top:1px solid rgba(255,255,255,.1);font-size:.8rem;color:var(--side-muted);overflow-wrap:anywhere}
        .side .foot b{color:var(--side-head);font-weight:600}
        .side .foot .acts{display:flex;gap:.4rem;margin-top:.6rem}
        .side .foot .acts>*{flex:1}
        .side .foot button,.side .foot a.btn{width:100%;background:rgba(255,255,255,.08);color:var(--side-head);box-shadow:none;text-align:center}
        .side .foot button:hover,.side .foot a.btn:hover{background:rgba(255,255,255,.16);color:var(--side-head)}
        .side .powered{margin-top:.8rem;font-size:.7rem;letter-spacing:.06em;opacity:.75}
        .top{display:none}
        main{padding:2rem clamp(1rem,3vw,2.5rem) 3rem;max-width:72rem;width:100%;min-width:0}
        #navt{display:none}
        @media (max-width:900px){
            .shell{grid-template-columns:minmax(0,1fr)}
            .top{display:flex;align-items:center;justify-content:space-between;gap:.75rem;position:sticky;top:0;z-index:5;background:var(--seed-2);color:var(--side-head);padding:.55rem 1rem;padding-top:max(.55rem,env(safe-area-inset-top));min-height:3.4rem;box-shadow:0 2px 12px rgba(0,0,0,.18)}
            .top .brand{padding:0;min-width:0}
            .top .brand b{font-size:1.1rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
            .top .brand img{display:block;height:34px;width:auto;max-width:150px;object-fit:contain}
            .top label{cursor:pointer;display:flex;align-items:center;gap:.4rem;padding:.5rem .75rem;border-radius:10px;background:rgba(255,255,255,.12);color:var(--side-head);margin:0;font-size:.9rem;font-weight:600;flex:none}
            .top label svg{width:20px;height:20px}
            .side{display:none;position:fixed;inset:3.4rem 0 0 0;height:auto;z-index:4;padding-bottom:max(1.25rem,env(safe-area-inset-bottom))}
            .side>.brand{display:none}
            #navt:checked ~ .shell .side{display:flex}
            main{padding:1.1rem 1rem 3rem}
            section,.card{padding:1rem;border-radius:14px}
        }
        input[type=file]{max-width:100%;min-width:0}
        img,svg,video,iframe{max-width:100%}
        /* Phones: table rows become small cards, each cell labelled with its column (see the script
           at the bottom, which copies the headers into data-label). */
        @media (max-width:40rem){
            table.stack,table.stack tbody,table.stack tr,table.stack td{display:block;width:100%}
            table.stack thead{display:none}
            table.stack tr{padding:.55rem 0;border-bottom:1px solid var(--line)}
            table.stack tbody tr:last-child{border-bottom:0}
            table.stack td{border:0;padding:.28rem 0;display:grid;grid-template-columns:6.8rem minmax(0,1fr);gap:.2rem .7rem;align-items:center;overflow-wrap:anywhere}
            table.stack td::before{content:attr(data-label);color:var(--muted);font-size:.7rem;text-transform:uppercase;letter-spacing:.06em;font-weight:600}
            table.stack td:not([data-label]),table.stack td[data-label=""]{grid-template-columns:minmax(0,1fr)}
            table.stack td:not([data-label])::before,table.stack td[data-label=""]::before{display:none}
            table.stack td:first-child{font-size:1rem}
            table.stack tbody tr:hover td{background:none}
            table.stack td>*{min-width:0}
            table.stack .cell select,table.stack .cell input:not([type=checkbox]):not([type=radio]){max-width:100%}
            table.stack .cell .inline{flex-wrap:wrap}
            th,td{padding:.5rem .35rem}
            .row>*{flex-basis:100%}
            h1{margin-bottom:.8rem}
        }

        /* Type */
        h1{font-family:var(--serif);font-size:clamp(1.5rem,2.6vw,2.1rem);font-weight:600;margin:.25rem 0 1.1rem;letter-spacing:-.01em;color:var(--heading);line-height:1.15}
        h2{font-size:1.02rem;margin:0 0 .8rem;font-weight:650;color:var(--heading)}
        a{color:var(--link)}
        a:hover{color:var(--heading)}
        .muted{color:var(--muted);font-size:.9rem}
        code,.mono{font-family:ui-monospace,"SF Mono",Consolas,monospace;overflow-wrap:anywhere}

        /* Surfaces */
        section,.card{background:var(--card);backdrop-filter:blur(8px) saturate(1.1);-webkit-backdrop-filter:blur(8px) saturate(1.1);border:1px solid var(--line);border-radius:var(--radius);padding:1.15rem 1.25rem;margin-bottom:1.1rem;box-shadow:var(--shadow)}
        fieldset{border:1px solid var(--line);border-radius:12px;padding:.85rem;margin:0 0 .85rem;background:rgba(255,255,255,.55)}
        legend{font-weight:650;padding:0 .35rem;color:var(--heading)}

        /* Tables */
        table{width:100%;border-collapse:collapse;font-size:.94rem}
        th,td{text-align:left;padding:.6rem .45rem;border-bottom:1px solid var(--line);vertical-align:middle}
        th{color:var(--muted);font-weight:600;font-size:.78rem;text-transform:uppercase;letter-spacing:.06em}
        tbody tr:hover td{background:color-mix(in srgb,var(--sun-soft) 45%,transparent)}
        tbody tr:last-child td{border-bottom:0}
        td form{margin:0}

        /* Forms */
        label{display:block;font-size:.86rem;color:var(--muted);margin-bottom:.3rem}
        input,select,textarea{font:inherit;color:var(--ink);padding:.58rem .7rem;border:1px solid var(--field-line);border-radius:10px;width:100%;background:color-mix(in srgb,var(--card-solid) 70%,#fff);transition:border-color .15s,box-shadow .15s}
        @media (max-width:40rem){input,select,textarea{font-size:16px}}  /* no zoom-on-focus on iPhone */
        input:focus,select:focus,textarea:focus{outline:none;border-color:var(--sun-deep);box-shadow:0 0 0 3px color-mix(in srgb,var(--sun-deep) 30%,transparent)}
        :focus-visible{outline:2px solid var(--sun-deep);outline-offset:2px}
        input[type=checkbox],input[type=radio]{accent-color:var(--sun-deep);width:auto}
        button,.btn{font:inherit;font-weight:650;padding:.68rem 1.05rem;border-radius:10px;border:0;background:var(--sun);color:var(--sun-ink);cursor:pointer;text-decoration:none;display:inline-block;box-shadow:0 1px 0 rgba(20,14,8,.12),inset 0 -2px 0 rgba(0,0,0,.08);transition:background .15s,transform .05s}
        button:hover,.btn:hover{background:var(--sun-hover);color:var(--sun-ink)}
        button:active,.btn:active{transform:translateY(1px)}
        button.secondary,.btn.secondary{background:var(--sun-soft);color:var(--ink);box-shadow:inset 0 0 0 1px color-mix(in srgb,var(--sun-deep) 25%,transparent)}
        button.secondary:hover,.btn.secondary:hover{background:color-mix(in srgb,var(--sun-soft) 70%,var(--sun-deep));color:var(--ink)}
        button.danger{background:var(--bad);color:#fff}
        button:disabled{opacity:.45;cursor:not-allowed}
        button.small,.btn.small{padding:.42rem .75rem;font-size:.88rem}
        .row{display:flex;gap:.8rem;flex-wrap:wrap;align-items:end}
        .row>*{flex:1 1 10rem}
        .grid2{display:grid;grid-template-columns:1fr 1fr;gap:.6rem .85rem}
        @media (max-width:40rem){.grid2{grid-template-columns:1fr}}
        .inline{display:flex;gap:.45rem;align-items:center;flex-wrap:wrap}
        .inline>*{flex:0 1 auto;width:auto}

        /* Bits */
        .flash,.error{border-radius:12px;padding:.8rem 1rem;margin-bottom:1rem;display:flex;gap:.6rem;align-items:flex-start;box-shadow:var(--shadow)}
        .flash{background:var(--leaf-soft);color:#2f5521;border:1px solid #cfe2c2}
        .error{background:var(--bad-soft);color:var(--bad);border:1px solid #f1c9bd}
        .flash::before{content:"✿";color:var(--leaf)}
        .error::before{content:"!";font-weight:800}
        .badge{display:inline-block;min-width:1.45em;padding:0 .42em;border-radius:1em;background:var(--bad);color:#fff;font-size:.72rem;font-weight:700;text-align:center;line-height:1.45em}
        .pill{display:inline-block;padding:.12rem .55rem;border-radius:1em;font-size:.78rem;font-weight:600;background:var(--sun-soft);color:var(--ink);vertical-align:middle}
        .pill.off{background:#f1ebe0;color:var(--muted)}
        .pill.bad{background:var(--bad-soft);color:var(--bad)}
        .pill.ok{background:var(--leaf-soft);color:var(--leaf)}
        .tabs{display:flex;gap:.45rem;flex-wrap:wrap;margin-bottom:.9rem}
        .tabs a{padding:.38rem .85rem;border-radius:2em;text-decoration:none;color:var(--ink);background:var(--card-solid);border:1px solid var(--line);font-size:.92rem}
        .tabs a.on{background:var(--seed);color:var(--side-head);border-color:var(--seed)}
        @media (prefers-reduced-motion:reduce){*{transition:none!important}}
        @yield('head')
    </style>
</head>
<body>
@php
    $navPending = $navR ? \App\Models\ManagerMessage::where('restaurant_id', $navR->id)->whereNull('handled_at')->count() : 0;
    $navCan = fn (string $a) => $navUser && $navUser->allows($a, $navR);
    $ico = fn (string $d) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
    $icons = [
        'home' => '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/>',
        'report' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'msg' => '<path d="M4 5h16v11H8l-4 4z"/>',
        'team' => '<circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><path d="M16 4.5a3 3 0 010 6M18 14c2 .7 3 2.8 3 6"/>',
        'card' => '<rect x="3" y="6" width="18" height="12" rx="2"/><path d="M7 14h4"/><path d="M16 9.5c1 .8 1 3.2 0 4M18.5 8c1.8 1.8 1.8 6.2 0 8"/>',
        'page' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'pin' => '<path d="M12 21s-7-6.2-7-11a7 7 0 0114 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'survey' => '<path d="M12 3l2.6 5.5 6 .8-4.4 4.2 1.1 6L12 16.6 6.7 19.5l1.1-6L3.4 9.3l6-.8z"/>',
        'batch' => '<rect x="3" y="4" width="13" height="9" rx="1.5"/><rect x="8" y="11" width="13" height="9" rx="1.5"/>',
        'check' => '<path d="M4 12l5 5L20 6"/>',
        'users' => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.9 3.1-7 7-7s7 3.1 7 7"/>',
        'print' => '<path d="M7 9V3h10v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/>',
        'brush' => '<path d="M14.5 4.5l5 5L10 19H5v-5z"/><path d="M12.5 6.5l5 5"/>',
        'store' => '<path d="M4 9l1.5-5h13L20 9"/><path d="M4 9h16v2a3 3 0 01-5.3 2 3 3 0 01-5.4 0A3 3 0 014 11z"/><path d="M5.5 13.5V20h13v-6.5"/>',
    ];
    $navLink = function (string $route, $params, string $label, string $icon, string $match, string $extra = '') use ($ico, $icons) {
        $on = request()->routeIs($match) ? ' on' : '';
        return '<a class="nav'.$on.'" href="'.e(route($route, $params)).'">'.$ico($icons[$icon]).'<span>'.e($label).'</span>'.$extra.'</a>';
    };
    $logo = '<svg viewBox="0 0 40 40" aria-hidden="true"><g transform="translate(20 20)">'
        .collect(range(0, 15))->map(fn ($i) => '<ellipse rx="3.4" ry="9" cy="-10.5" fill="'.($i % 2 ? '#f5b700' : '#ffcf3f').'" transform="rotate('.($i * 22.5).')"/>')->implode('')
        .'<circle r="8" fill="#3a2716"/>'
        .collect(range(1, 34))->map(function ($i) { $r = 1.25 * sqrt($i); $a = $i * 2.39996; return '<circle cx="'.round($r * cos($a), 2).'" cy="'.round($r * sin($a), 2).'" r=".55" fill="#c98a1b"/>'; })->implode('')
        .'</g></svg>';
    $home = $navR && $navCan('manage') ? route('admin.dashboard', $navR) : route('admin.home');
@endphp
@unless ($theme->branded())<canvas id="petals" aria-hidden="true"></canvas>@endunless
<input type="checkbox" id="navt">
<div class="top">
    @if ($theme->branded())
        <a class="brand" href="{{ $home }}">@if ($theme->logo)<img src="{{ $theme->logo }}" alt="{{ $theme->restaurant->name }}">@else<span><b>{{ $theme->restaurant->name }}</b></span>@endif</a>
    @else
        <a class="brand" href="{{ $home }}">{!! $logo !!}<span><b>TapFlower</b></span></a>
    @endif
    <label for="navt" aria-label="Abrir o cerrar el menú"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>Menú</label>
</div>
<div class="shell">
    <aside class="side">
        @if ($theme->branded())
            <a class="brand logo" href="{{ $home }}">
                @if ($theme->logo)
                    <img src="{{ $theme->logo }}" alt="{{ $theme->restaurant->name }}" @class(['wide' => $theme->wideLogo()])>
                @elseif ($theme->badge)
                    <span class="badge-logo">@foreach ($theme->badge as $line)<span>{{ $line }}</span>@endforeach</span>
                @else
                    <b>{{ $theme->restaurant->name }}</b>
                @endif
                <small>Panel de administración</small>
            </a>
        @else
            <a class="brand" href="{{ $home }}">{!! $logo !!}<span><b>TapFlower</b><small>Marketing Sunflower</small></span></a>
        @endif
        @if ($navList->count() > 1 && $navR)
        <div class="grp" style="padding-top:0">Restaurante</div>
        <select aria-label="Restaurante" onchange="location.href=this.value">
            @foreach ($navList as $r)
                @php($sameRoute = request()->route('restaurant') && request()->route()->getName() && ! str_contains((string) request()->route()->uri(), '{week}') ? route(request()->route()->getName(), $r) : route('admin.dashboard', $r))
                <option value="{{ $sameRoute }}" @selected($r->id === $navR->id)>{{ $r->name }}</option>
            @endforeach
        </select>
        @elseif ($navR && ! $theme->branded())
            <div class="grp" style="padding-top:0">{{ $navR->name }}</div>
        @endif

        @if ($navR && $navCan('manage'))
            {!! $navLink('admin.dashboard', $navR, 'Inicio', 'home', 'admin.dashboard') !!}
        @endif
        {!! $navLink('admin.reports', $navR ? ['r' => $navR->slug] : [], 'Reportes', 'report', 'admin.reports*') !!}
        @if ($navR && $navCan('manage'))
            {!! $navLink('admin.messages', $navR, 'Mensajes', 'msg', 'admin.messages*', $navPending ? '<span class="badge">'.$navPending.'</span>' : '') !!}
            <div class="grp">Equipo y tarjetas</div>
            {!! $navLink('admin.team', $navR, 'Meseros', 'team', 'admin.team*') !!}
            {!! $navLink('admin.rcards', $navR, 'Tarjetas', 'card', 'admin.rcards*') !!}
            @if ($navUser->is_admin)
                {!! $navLink('admin.print', $navR, 'Imprimir tarjetas', 'print', 'admin.print*') !!}
            @endif
        @endif
        @if ($navR && $navCan('content'))
            <div class="grp">Página del comensal</div>
            {!! $navLink('admin.page', $navR, 'Contenido', 'page', 'admin.page*') !!}
            {!! $navLink('admin.design', $navR, 'Diseño', 'brush', 'admin.design*') !!}
            {!! $navLink('admin.survey', $navR, 'Encuesta', 'survey', 'admin.survey*') !!}
            {!! $navLink('admin.branches', $navR, 'Sucursales', 'pin', 'admin.branches*') !!}
        @endif
        @if ($navUser?->is_admin)
            <div class="agency">
                <div class="grp">Marketing Sunflower · todos</div>
                {!! $navLink('admin.restaurants', [], 'Restaurantes', 'store', 'admin.restaurants*') !!}
                {!! $navLink('admin.users', [], 'Usuarios', 'users', 'admin.users*') !!}
                {!! $navLink('admin.cards', [], 'Lotes de códigos', 'batch', 'admin.cards*') !!}
                {!! $navLink('admin.check', [], 'Revisar tarjeta', 'check', 'admin.check*') !!}
            </div>
        @endif
        @if ($navUser)
        <div class="foot">
            <b>{{ $navUser->name }}</b><br>{{ $navUser->email }}
            <div class="acts">
                <a class="btn small" href="{{ route('admin.account') }}">Mi cuenta</a>
                <form method="post" action="{{ route('admin.logout') }}" style="margin:0"><input type="hidden" name="_token" value="{{ csrf_token() }}"><button type="submit" class="small">Salir</button></form>
            </div>
            @if ($theme->branded())<div class="powered">TapFlower · Marketing Sunflower</div>@endif
        </div>
        @endif
    </aside>
    <main>
        @if (session('status'))<div class="flash">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
        @yield('content')
    </main>
</div>
@unless ($theme->branded())
<script>
/*
 * Sunflower field, drawn generatively:
 *  - a large phyllotaxis sunflower (seeds placed at the golden angle, r ~ sqrt(n)) rendered once
 *    to an offscreen canvas and turned very slowly in the corner;
 *  - petals that fall with depth (size, speed, opacity), sway on layered sines, tumble in 3D
 *    (scaleY = cos of a flip phase, which also shades them), ride a shared gust and part around
 *    the pointer. Seeded, so each day has its own field.
 * Respects prefers-reduced-motion (one still frame) and pauses when the tab is hidden.
 */
(() => {
    const cv = document.getElementById('petals');
    const ctx = cv.getContext('2d');
    if (!ctx) return;
    const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const GOLD = Math.PI * (3 - Math.sqrt(5));            // 137.508°
    let seed = (Math.floor(Date.now() / 864e5) * 2654435761) >>> 0;
    const rnd = () => { seed = (seed + 0x6D2B79F5) >>> 0; let t = seed; t = Math.imul(t ^ t >>> 15, t | 1); t ^= t + Math.imul(t ^ t >>> 7, t | 61); return ((t ^ t >>> 14) >>> 0) / 4294967296; };
    const lerp = (a, b, t) => a + (b - a) * t;

    let W = 0, H = 0, dpr = 1, petals = [], head = null, headR = 0;
    const pointer = { x: -1e4, y: -1e4 };

    function makeHead(R) {
        const c = document.createElement('canvas');
        const s = Math.ceil(R * 2.3);
        c.width = c.height = s * dpr;
        const g = c.getContext('2d');
        g.scale(dpr, dpr);
        g.translate(s / 2, s / 2);
        // Ray petals, two rings.
        for (let ring = 0; ring < 2; ring++) {
            const n = 34, len = R * (ring ? .5 : .56), wid = R * .085;
            for (let i = 0; i < n; i++) {
                g.save();
                g.rotate((i + ring * .5) / n * Math.PI * 2);
                g.translate(0, -R * .5 - len * .45);
                const gr = g.createLinearGradient(0, len / 2, 0, -len / 2);
                gr.addColorStop(0, ring ? '#e9a000' : '#f0ad00');
                gr.addColorStop(1, ring ? '#ffd24d' : '#ffdf7a');
                g.fillStyle = gr;
                g.beginPath();
                g.moveTo(0, len / 2);
                g.bezierCurveTo(wid * 1.6, len * .15, wid, -len * .4, 0, -len / 2);
                g.bezierCurveTo(-wid, -len * .4, -wid * 1.6, len * .15, 0, len / 2);
                g.fill();
                g.restore();
            }
        }
        // Disc: seeds on the golden angle.
        g.fillStyle = '#3a2716';
        g.beginPath(); g.arc(0, 0, R * .52, 0, Math.PI * 2); g.fill();
        const N = 900, k = R * .5 / Math.sqrt(N);
        for (let i = 1; i <= N; i++) {
            const r = k * Math.sqrt(i), a = i * GOLD, t = i / N;
            g.fillStyle = `hsl(${lerp(28, 40, t)} ${lerp(55, 80, t)}% ${lerp(22, 38, t)}%)`;
            g.beginPath(); g.arc(r * Math.cos(a), r * Math.sin(a), lerp(.9, 2.1, t) * R / 260, 0, Math.PI * 2); g.fill();
        }
        return c;
    }

    function newPetal(anywhere) {
        const z = Math.pow(rnd(), 1.6) * .75 + .25;         // depth: few near, many far
        return {
            x: rnd() * W, y: anywhere ? rnd() * H : -40 - rnd() * H * .3, z,
            len: lerp(9, 30, z), wid: lerp(.28, .36, rnd()),
            vy: lerp(14, 46, z), amp: lerp(10, 46, rnd()) * z, f1: lerp(.25, .6, rnd()), f2: lerp(.9, 1.7, rnd()), ph: rnd() * 6.28,
            rot: rnd() * 6.28, spin: lerp(-.9, .9, rnd()), flip: rnd() * 6.28, flipV: lerp(.8, 2.4, rnd()),
            hue: lerp(36, 47, rnd()), light: lerp(50, 62, rnd()), curl: lerp(-.25, .25, rnd()), vx: 0,
        };
    }

    function resize() {
        dpr = Math.min(devicePixelRatio || 1, 2);
        W = innerWidth; H = innerHeight;
        cv.width = W * dpr; cv.height = H * dpr;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        headR = Math.max(180, Math.min(W, H) * .42);
        head = makeHead(headR);
        const n = Math.round(Math.max(14, Math.min(42, W * H / 34000)));
        while (petals.length < n) petals.push(newPetal(true));
        petals.length = n;
    }

    function drawPetal(p) {
        const sy = Math.cos(p.flip);                           // 3D tumble
        const shade = .55 + .45 * Math.abs(sy);
        ctx.save();
        ctx.translate(p.x, p.y);
        ctx.rotate(p.rot);
        ctx.scale(1, Math.max(.12, Math.abs(sy)) * (sy < 0 ? -1 : 1));
        ctx.globalAlpha = lerp(.35, .95, p.z);
        const L = p.len, w = L * p.wid;
        const gr = ctx.createLinearGradient(0, L / 2, 0, -L / 2);
        gr.addColorStop(0, `hsl(${p.hue - 6} 92% ${(p.light - 10) * shade}%)`);
        gr.addColorStop(.6, `hsl(${p.hue} 96% ${p.light * shade}%)`);
        gr.addColorStop(1, `hsl(${p.hue + 4} 100% ${Math.min(80, (p.light + 14) * shade)}%)`);
        ctx.fillStyle = gr;
        ctx.beginPath();
        ctx.moveTo(0, L / 2);
        ctx.bezierCurveTo(w * (1.5 + p.curl), L * .18, w * (1 + p.curl), -L * .38, 0, -L / 2);
        ctx.bezierCurveTo(-w * (1 - p.curl), -L * .38, -w * (1.5 - p.curl), L * .18, 0, L / 2);
        ctx.fill();
        // Midrib.
        ctx.strokeStyle = `hsla(${p.hue - 8} 90% 35% / .35)`;
        ctx.lineWidth = Math.max(.5, L / 40);
        ctx.beginPath(); ctx.moveTo(0, L * .45); ctx.quadraticCurveTo(w * p.curl, 0, 0, -L * .42); ctx.stroke();
        ctx.restore();
    }

    let last = performance.now(), t = 0, raf = 0;
    function frame(now) {
        const dt = Math.min(.05, (now - last) / 1000);
        last = now; t += dt;
        ctx.clearRect(0, 0, W, H);

        // The big sunflower, peeking in from the lower right, turning once every ~8 minutes.
        if (head) {
            ctx.save();
            ctx.globalAlpha = .13;
            ctx.translate(W - headR * .35, H - headR * .25);
            ctx.rotate(t * Math.PI * 2 / 480);
            ctx.drawImage(head, -head.width / dpr / 2, -head.height / dpr / 2, head.width / dpr, head.height / dpr);
            ctx.restore();
        }

        const gust = 14 * Math.sin(t * .13) + 9 * Math.sin(t * .37 + 1.3) + 6 * Math.sin(t * .071 + 4);
        petals.sort((a, b) => a.z - b.z);
        for (const p of petals) {
            const dx = p.x - pointer.x, dy = p.y - pointer.y, d2 = dx * dx + dy * dy;
            if (d2 < 120 * 120) { const d = Math.sqrt(d2) || 1, f = (1 - d / 120) * 90 * p.z; p.vx += dx / d * f * dt * 6; }
            p.vx *= Math.pow(.25, dt);
            p.x += (gust * p.z + p.vx + p.amp * (Math.cos(t * p.f1 + p.ph) * p.f1 + .35 * Math.cos(t * p.f2 + p.ph * 2) * p.f2)) * dt;
            p.y += p.vy * (0.85 + .3 * Math.sin(p.flip)) * dt;
            p.rot += p.spin * dt;
            p.flip += p.flipV * dt;
            if (p.y > H + 40 || p.x < -80 || p.x > W + 80) Object.assign(p, newPetal(false), { x: rnd() * (W + 120) - 60 });
            drawPetal(p);
        }
        if (!still) raf = requestAnimationFrame(frame);
    }

    addEventListener('resize', () => { resize(); if (still) frame(performance.now()); });
    addEventListener('pointermove', e => { pointer.x = e.clientX; pointer.y = e.clientY; }, { passive: true });
    document.documentElement.addEventListener('pointerleave', () => { pointer.x = pointer.y = -1e4; });
    document.addEventListener('visibilitychange', () => {
        if (still) return;
        if (document.hidden) cancelAnimationFrame(raf); else { last = performance.now(); raf = requestAnimationFrame(frame); }
    });
    resize();
    if (still) frame(performance.now()); else raf = requestAnimationFrame(frame);
})();
</script>
@endunless
<script>
document.querySelectorAll('.side a').forEach(a => a.addEventListener('click', () => { document.getElementById('navt').checked = false; }));
// Label each cell with its column header, for the stacked phone layout (table.stack).
document.querySelectorAll('main table').forEach(t => {
    const heads = [...t.querySelectorAll('thead th')];
    if (!heads.length || t.classList.contains('nostack')) return;
    const labels = [];
    heads.forEach(th => { for (let i = 0; i < (th.colSpan || 1); i++) labels.push(th.textContent.trim()); });
    t.querySelectorAll('tbody tr').forEach(tr => {
        let i = 0;
        [...tr.children].forEach(td => {
            if (labels[i] && td.colSpan === 1) {
                td.dataset.label = labels[i];
                const cell = document.createElement('div');   // one grid item, whatever the cell holds
                cell.className = 'cell';
                while (td.firstChild) cell.appendChild(td.firstChild);
                td.appendChild(cell);
            }
            i += td.colSpan || 1;
        });
    });
    t.classList.add('stack');
});
</script>
</body>
</html>
