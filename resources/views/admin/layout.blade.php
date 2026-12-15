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
    <meta name="theme-color" content="{{ $theme->vars['seed'] }}">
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
            --serif:"Iowan Old Style","Palatino Linotype",Palatino,"Book Antiqua",Georgia,serif;
            --body:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;
        }
        {!! $theme->css() !!}
        :root{
            /* One surface, one hairline. Depth only for what floats (menus, the phone tab bar). */
            --card:var(--card-solid);
            --wash:color-mix(in srgb,var(--line) 45%,var(--cream));
            --r-lg:14px;--r-md:9px;--r-sm:6px;
            --float:0 10px 30px -12px color-mix(in srgb,var(--seed) 45%,transparent);
            --side-w:15rem;--tab-curve:14px;
            /* names the page views already use */
            --ok:var(--leaf);--brand:var(--seed);--petal:var(--sun);--radius:var(--r-lg);--shadow:none;
        }
        *{box-sizing:border-box}
        html{background:var(--cream)}
        body{font-family:var(--body);margin:0;color:var(--ink);line-height:1.5;min-height:100vh;-webkit-text-size-adjust:100%;background:var(--cream);font-size:15.5px}
        #petals{position:fixed;inset:0;width:100vw;height:100vh;z-index:0;pointer-events:none}
        [hidden]{display:none!important}
        .skip{position:absolute;left:-999px;top:.5rem;z-index:20;background:var(--card-solid);color:var(--ink);padding:.5rem .8rem;border-radius:var(--r-md)}
        .skip:focus{left:.5rem}

        /* Shell. The sidebar is the restaurant's header band; the page you're on is a tab cut out of
           it, so the active link and the page read as one piece. */
        .shell{position:relative;z-index:1;display:grid;grid-template-columns:var(--side-w) minmax(0,1fr);min-height:100vh;background:linear-gradient(90deg,var(--seed) var(--side-w),transparent var(--side-w))}
        .side{position:sticky;top:0;height:100vh;height:100dvh;overflow:auto;overscroll-behavior:contain;background:var(--seed);color:var(--side-ink);padding:1.4rem 0 1.1rem .85rem;display:flex;flex-direction:column;scrollbar-width:thin;scrollbar-color:color-mix(in srgb,var(--side-muted) 50%,transparent) transparent}
        .side>*{margin-right:.85rem}
        .brand{display:flex;align-items:center;gap:.6rem;color:var(--side-head);text-decoration:none;padding:.1rem .45rem 1.3rem}
        .brand svg{width:32px;height:32px;flex:none}
        .brand b{font-family:var(--serif);font-size:1.25rem;font-weight:600;line-height:1.15}
        .brand small{display:block;font-size:.78rem;color:var(--side-muted);margin-top:.1rem}
        .brand.logo{flex-direction:column;align-items:flex-start;gap:.55rem}
        .brand.logo img{display:block;max-width:100%;height:auto;max-height:76px;width:auto}
        .brand.logo img.wide{max-height:none;width:168px}
        .brand .badge-logo{display:grid;place-content:center;width:60px;height:60px;border-radius:50%;border:2px solid var(--sun);font:700 .66rem/1.1 var(--serif);text-align:center;text-transform:uppercase;letter-spacing:.03em;padding:.4rem}
        .switch{position:relative;margin:0 .85rem 1rem 0}
        .switch select{appearance:none;-webkit-appearance:none;background:color-mix(in srgb,var(--side-ink) 9%,transparent);color:var(--side-head);border:1px solid color-mix(in srgb,var(--side-ink) 18%,transparent);border-radius:var(--r-md);padding:.55rem 2rem .55rem .7rem;font-weight:600;font-size:.92rem;cursor:pointer}
        .switch::after{content:"";position:absolute;right:.8rem;top:50%;width:.42rem;height:.42rem;border:solid var(--side-muted);border-width:0 2px 2px 0;transform:translateY(-70%) rotate(45deg);pointer-events:none}
        .switch select option{color:#1a1a1a;background:#fff}
        .side .grp{font-size:.78rem;font-weight:600;color:var(--side-muted);padding:1.05rem .7rem .35rem}
        .side .grp.first{padding-top:.2rem}
        .side nav{display:flex;flex-direction:column;gap:2px;margin-right:0}
        .side a.nav{position:relative;display:flex;align-items:center;gap:.7rem;padding:.55rem .7rem;margin-right:.85rem;border-radius:var(--r-md);color:var(--side-ink);text-decoration:none;font-size:.95rem;line-height:1.25}
        .side a.nav svg{width:19px;height:19px;flex:none;opacity:.75}
        .side a.nav:hover{background:color-mix(in srgb,var(--side-ink) 9%,transparent)}
        .side a.nav.on{margin-right:0;padding-right:1.55rem;border-radius:var(--r-md) 0 0 var(--r-md);background:var(--cream);color:var(--heading);font-weight:650}
        .side a.nav.on svg{opacity:1;color:var(--sun-deep)}
        .side a.nav.on::before,.side a.nav.on::after{content:"";position:absolute;right:0;width:var(--tab-curve);height:var(--tab-curve);pointer-events:none}
        .side a.nav.on::before{top:calc(-1 * var(--tab-curve));background:radial-gradient(circle at 0 0,transparent calc(var(--tab-curve) - .5px),var(--cream) var(--tab-curve))}
        .side a.nav.on::after{bottom:calc(-1 * var(--tab-curve));background:radial-gradient(circle at 0 100%,transparent calc(var(--tab-curve) - .5px),var(--cream) var(--tab-curve))}
        .side .badge{margin-left:auto}
        .side .agency{margin-top:.6rem;padding-top:.3rem;border-top:1px solid color-mix(in srgb,var(--side-ink) 14%,transparent);margin-right:.85rem}
        .side .agency a.nav.on{margin-right:-.85rem}
        .side .foot{margin-top:auto;padding:1.1rem .3rem 0;font-size:.82rem;color:var(--side-muted);display:grid;grid-template-columns:auto minmax(0,1fr);gap:.1rem .65rem;align-items:center}
        .side .foot .av{grid-row:span 2;width:2.1rem;height:2.1rem;border-radius:50%;display:grid;place-items:center;background:color-mix(in srgb,var(--side-ink) 14%,transparent);color:var(--side-head);font-weight:700;font-size:.9rem}
        .side .foot b{color:var(--side-head);font-weight:600;font-size:.9rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .side .foot .who{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .side .foot .acts{grid-column:1/-1;display:flex;gap:.35rem;margin-top:.8rem}
        .side .foot .acts>*{flex:1}
        .side .foot form{margin:0}
        .side .foot button,.side .foot a.btn{width:100%;background:transparent;color:var(--side-head);border:1px solid color-mix(in srgb,var(--side-ink) 22%,transparent);text-align:center}
        .side .foot button:hover,.side .foot a.btn:hover{background:color-mix(in srgb,var(--side-ink) 10%,transparent);color:var(--side-head)}
        .side .powered{grid-column:1/-1;margin-top:.9rem;font-size:.72rem;opacity:.8}
        .top,.tabbar{display:none}
        main{position:relative;z-index:1;padding:2.1rem clamp(1.1rem,3.4vw,3rem) 4rem;max-width:74rem;width:100%;min-width:0}
        #navt{position:absolute;opacity:0;pointer-events:none}
        .scrim{display:none}

        /* Phones and small tablets: band on top, the main places in a tab bar at the bottom,
           everything else in the sheet behind "Más". */
        @media (max-width:900px){
            /* No stacking context here: the menu sheet must rise above the backdrop, which lives outside .shell. */
            .shell{grid-template-columns:minmax(0,1fr);background:none;z-index:auto}
            html:has(#navt:checked),html:has(#navt:checked) body{overflow:hidden}
            .top{display:flex;align-items:center;gap:.75rem;position:sticky;top:0;z-index:6;background:var(--seed);color:var(--side-head);padding:.55rem 1rem;padding-top:max(.55rem,env(safe-area-inset-top));min-height:3.5rem}
            .top .brand{padding:0;min-width:0;flex:1}
            .top .brand b{font-size:1.1rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
            .top .brand img{display:block;height:34px;width:auto;max-width:160px;object-fit:contain}
            .top .brand svg{width:28px;height:28px}
            .top .where{font-size:.82rem;color:var(--side-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:45%}
            .side{display:none;position:fixed;inset:auto 0 0 0;top:auto;height:auto;max-height:calc(100dvh - 4.5rem);z-index:8;border-radius:18px 18px 0 0;padding:.6rem 0 calc(5.2rem + env(safe-area-inset-bottom)) .85rem;box-shadow:0 -12px 40px -10px rgba(0,0,0,.45)}
            .side::before{content:"";display:block;width:2.6rem;height:4px;border-radius:2px;background:color-mix(in srgb,var(--side-ink) 30%,transparent);margin:0 auto .9rem}
            .side>.brand{display:none}
            .side a.nav.on,.side .agency a.nav.on{margin-right:.85rem;padding-right:.7rem;border-radius:var(--r-md)}
            .side a.nav.on::before,.side a.nav.on::after{display:none}
            .scrim{display:none;position:fixed;inset:0;z-index:7;background:rgba(0,0,0,.4)}
            #navt:checked ~ .shell .side,#navt:checked ~ .scrim{display:flex}
            #navt:checked ~ .scrim{display:block}
            .tabbar{display:grid;grid-auto-flow:column;grid-auto-columns:1fr;position:fixed;left:0;right:0;bottom:0;z-index:9;background:var(--card-solid);border-top:1px solid var(--line);padding:.3rem .3rem max(.3rem,env(safe-area-inset-bottom));box-shadow:0 -6px 24px -14px color-mix(in srgb,var(--seed) 50%,transparent)}
            .tabbar a,.tabbar label{position:relative;display:flex;flex-direction:column;align-items:center;gap:.15rem;padding:.4rem .2rem .3rem;color:var(--muted);text-decoration:none;font-size:.7rem;font-weight:600;margin:0;border-radius:var(--r-md);cursor:pointer;min-height:3rem}
            .tabbar svg{width:22px;height:22px}
            .tabbar .on{color:var(--heading)}
            .tabbar .on svg{color:var(--sun-deep)}
            .tabbar .on::before{content:"";position:absolute;top:-.3rem;left:30%;right:30%;height:3px;border-radius:0 0 3px 3px;background:var(--sun-deep)}
            .tabbar .badge{position:absolute;top:.15rem;left:calc(50% + .35rem)}
            #navt:checked ~ .tabbar label{color:var(--heading)}
            main{padding:1.25rem 1rem calc(6rem + env(safe-area-inset-bottom))}
            section,.card{padding:1rem}
        }
        input[type=file]{max-width:100%;min-width:0}
        img,svg,video,iframe{max-width:100%}
        /* Phones: table rows become small cards, each cell labelled with its column (see the script
           at the bottom, which copies the headers into data-label). */
        @media (max-width:40rem){
            table.stack,table.stack tbody,table.stack tr,table.stack td{display:block;width:100%}
            table.stack thead{display:none}
            table.stack tr{padding:.7rem 0;border-bottom:1px solid var(--line)}
            table.stack tbody tr:first-child{padding-top:.2rem}
            table.stack tbody tr:last-child{border-bottom:0;padding-bottom:0}
            table.stack td{border:0;padding:.25rem 0;display:grid;grid-template-columns:6.8rem minmax(0,1fr);gap:.2rem .7rem;align-items:center;overflow-wrap:anywhere}
            table.stack td::before{content:attr(data-label);color:var(--muted);font-size:.8rem;font-weight:500}
            table.stack td:not([data-label]),table.stack td[data-label=""]{grid-template-columns:minmax(0,1fr)}
            table.stack td:not([data-label])::before,table.stack td[data-label=""]::before{display:none}
            table.stack td:first-child{font-size:1rem;font-weight:600}
            table.stack tbody tr:hover td{background:none}
            table.stack td>*{min-width:0}
            table.stack .cell select,table.stack .cell input:not([type=checkbox]):not([type=radio]){max-width:100%}
            table.stack .cell .inline{flex-wrap:wrap}
            th,td{padding:.5rem .35rem}
            .row>*{flex-basis:100%}
            h1{margin-bottom:.9rem}
        }

        /* Type: the restaurant's display face for page titles and big numbers, its body face for the rest. */
        h1{font-family:var(--serif);font-size:clamp(1.6rem,2.4vw + .6rem,2.25rem);font-weight:600;margin:0 0 1.3rem;letter-spacing:-.015em;color:var(--heading);line-height:1.12;text-wrap:balance}
        h2{font-size:1.02rem;margin:0 0 .85rem;font-weight:650;color:var(--heading);line-height:1.3}
        h3{font-size:.95rem;margin:1rem 0 .5rem;color:var(--heading)}
        p{max-width:70ch}
        a{color:var(--link);text-underline-offset:.18em;text-decoration-thickness:1px}
        a:hover{color:var(--heading)}
        .muted{color:var(--muted);font-size:.9rem}
        code,.mono{font-family:ui-monospace,"SF Mono",Consolas,monospace;overflow-wrap:anywhere;font-size:.92em}
        .num,td,.kpi .v{font-variant-numeric:tabular-nums}

        /* Surfaces */
        section,.card{background:var(--card-solid);border:1px solid var(--line);border-radius:var(--r-lg);padding:1.25rem 1.4rem;margin-bottom:1.1rem}
        section>h2:first-child{margin-top:-.1rem}
        fieldset{border:1px solid var(--line);border-radius:var(--r-md);padding:.9rem;margin:0 0 .9rem;background:var(--wash)}
        legend{font-weight:650;padding:0 .35rem;color:var(--heading)}

        /* Tables */
        table{width:100%;border-collapse:collapse;font-size:.94rem}
        th,td{text-align:left;padding:.62rem .5rem;border-bottom:1px solid var(--line);vertical-align:middle}
        th{color:var(--muted);font-weight:600;font-size:.82rem;white-space:nowrap}
        thead th{border-bottom-color:color-mix(in srgb,var(--line) 60%,var(--ink) 12%)}
        tbody tr:hover td{background:color-mix(in srgb,var(--wash) 70%,transparent)}
        tbody tr:last-child td{border-bottom:0}
        th:first-child,td:first-child{padding-left:0}
        th:last-child,td:last-child{padding-right:0}
        td form{margin:0}

        /* Forms */
        label{display:block;font-size:.88rem;color:var(--muted);margin-bottom:.32rem;font-weight:500}
        input,select,textarea{font:inherit;color:var(--ink);padding:.58rem .72rem;border:1px solid var(--field-line);border-radius:var(--r-md);width:100%;background:color-mix(in srgb,var(--card-solid) 60%,#fff);transition:border-color .15s,box-shadow .15s}
        textarea{line-height:1.45}
        select{cursor:pointer}
        @media (max-width:40rem){input,select,textarea{font-size:16px}}  /* no zoom-on-focus on iPhone */
        input:hover,select:hover,textarea:hover{border-color:color-mix(in srgb,var(--field-line) 60%,var(--ink) 25%)}
        input:focus,select:focus,textarea:focus{outline:none;border-color:var(--sun-deep);box-shadow:0 0 0 3px color-mix(in srgb,var(--sun-deep) 28%,transparent)}
        :focus-visible{outline:2px solid var(--sun-deep);outline-offset:2px}
        .side :focus-visible,.top :focus-visible{outline-color:var(--side-head)}
        input[type=checkbox],input[type=radio]{accent-color:var(--sun-deep);width:1.05rem;height:1.05rem;vertical-align:middle}
        button,.btn{font:inherit;font-size:.95rem;font-weight:650;line-height:1.2;padding:.66rem 1.05rem;border-radius:var(--r-md);border:1px solid transparent;background:var(--sun);color:var(--sun-ink);cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:.4rem;transition:background .15s,border-color .15s,transform .05s}
        button:hover,.btn:hover{background:var(--sun-hover);color:var(--sun-ink)}
        button:active,.btn:active{transform:translateY(1px)}
        button.secondary,.btn.secondary{background:var(--card-solid);color:var(--ink);border-color:var(--field-line)}
        button.secondary:hover,.btn.secondary:hover{background:var(--wash);color:var(--ink);border-color:color-mix(in srgb,var(--field-line) 60%,var(--ink) 25%)}
        button.danger,.btn.danger{background:var(--bad);color:#fff}
        button.danger:hover{background:color-mix(in srgb,var(--bad) 85%,#000)}
        button:disabled{opacity:.45;cursor:not-allowed}
        button.small,.btn.small{padding:.42rem .75rem;font-size:.86rem}
        .row{display:flex;gap:.8rem;flex-wrap:wrap;align-items:end}
        .row>*{flex:1 1 10rem}
        .grid2{display:grid;grid-template-columns:1fr 1fr;gap:.7rem .9rem}
        @media (max-width:40rem){.grid2{grid-template-columns:1fr}}
        .inline{display:flex;gap:.45rem;align-items:center;flex-wrap:wrap}
        .inline>*{flex:0 1 auto;width:auto}

        /* Page head: title on the left, the page's own actions on the right. */
        .page-head{display:flex;align-items:flex-end;justify-content:space-between;gap:.8rem 1.5rem;flex-wrap:wrap;margin-bottom:1.4rem}
        .page-head h1{margin:0}
        .page-head .lede{color:var(--muted);margin:.4rem 0 0}
        .page-head .acts{display:flex;gap:.5rem;flex-wrap:wrap}

        /* Bits */
        .flash,.error{border-radius:var(--r-md);padding:.75rem .95rem;margin-bottom:1.1rem;display:flex;gap:.65rem;align-items:flex-start;font-weight:500}
        .flash{background:var(--leaf-soft);color:#2f5521;border:1px solid color-mix(in srgb,var(--leaf) 30%,transparent)}
        .error{background:var(--bad-soft);color:var(--bad);border:1px solid color-mix(in srgb,var(--bad) 30%,transparent)}
        .flash::before,.error::before{content:"";flex:none;width:1.15rem;height:1.15rem;margin-top:.1rem;background:currentColor;-webkit-mask:var(--i) center/contain no-repeat;mask:var(--i) center/contain no-repeat}
        .flash::before{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23000' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='12' cy='12' r='10'/%3E%3Cpath d='M7.5 12.5l3 3 6-6.5'/%3E%3C/svg%3E")}
        .error::before{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23000' stroke-width='2.4' stroke-linecap='round'%3E%3Ccircle cx='12' cy='12' r='10'/%3E%3Cpath d='M12 7v6M12 16.5v.5'/%3E%3C/svg%3E")}
        .badge{display:inline-block;min-width:1.45em;padding:0 .42em;border-radius:1em;background:var(--bad);color:#fff;font-size:.72rem;font-weight:700;text-align:center;line-height:1.45em;font-variant-numeric:tabular-nums}
        .pill{display:inline-block;padding:.1rem .55rem;border-radius:1em;font-size:.8rem;font-weight:600;background:var(--sun-soft);color:var(--ink);vertical-align:middle;white-space:nowrap}
        .pill.off{background:var(--wash);color:var(--muted)}
        .pill.bad{background:var(--bad-soft);color:var(--bad)}
        .pill.ok{background:var(--leaf-soft);color:var(--leaf)}
        a.pill{text-decoration:none}
        /* Tabs as a segmented control */
        .tabs{display:inline-flex;gap:2px;flex-wrap:wrap;margin-bottom:1rem;padding:3px;border-radius:calc(var(--r-md) + 3px);background:var(--wash);border:1px solid var(--line)}
        .tabs a{padding:.36rem .85rem;border-radius:var(--r-md);text-decoration:none;color:var(--muted);font-size:.9rem;font-weight:600}
        .tabs a:hover{color:var(--ink)}
        .tabs a.on{background:var(--card-solid);color:var(--heading);box-shadow:0 1px 2px color-mix(in srgb,var(--seed) 20%,transparent),0 0 0 1px var(--line)}
        /* Pagination (Laravel's default markup) */
        nav[role=navigation]{margin:1rem 0}
        nav[role=navigation] svg{width:1rem;height:1rem}
        @media (prefers-reduced-motion:reduce){*{transition:none!important}}
        @yield('head')
    </style>
</head>
<body>
@php
    $navPending = $navR ? \App\Models\ManagerMessage::where('restaurant_id', $navR->id)->whereNull('handled_at')->count() : 0;
    $navCan = fn (string $a) => $navUser && $navUser->allows($a, $navR);
    $navHas = fn (string $m) => $navR && $navR->hasModule($m);
    $navReports = $navR && $navCan('manage') && $navHas('reports');
    // One nav entry per module the restaurant has (granted in Agencia → Módulos), each with its own screen.
    $navMods = $navR ? array_filter([
        ($navCan('edit') && $navHas('menu')) ? ['admin.menu', 'Menú', 'menu'] : null,
        ($navCan('edit') && $navHas('events')) ? ['admin.events', 'Eventos', 'event'] : null,
        ($navCan('content') && $navHas('survey')) ? ['admin.survey', 'Encuesta', 'survey'] : null,
        ($navCan('content') && $navHas('wifi')) ? ['admin.wifi', 'Wi-Fi', 'wifi'] : null,
    ]) : [];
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
        'menu' => '<path d="M7 3v8a2 2 0 002 2v8M5 3v5M9 3v5"/><path d="M17 21V3c-2 1-3 3.5-3 7h3"/>',
        'event' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/><path d="M12 13.5l1 2 2.2.3-1.6 1.5.4 2.2-2-1-2 1 .4-2.2-1.6-1.5 2.2-.3z"/>',
        'modules' => '<rect x="3" y="3" width="7.5" height="7.5" rx="1.5"/><rect x="13.5" y="3" width="7.5" height="7.5" rx="1.5"/><rect x="3" y="13.5" width="7.5" height="7.5" rx="1.5"/><path d="M17.25 14v6.5M14 17.25h6.5"/>',
        'wifi' => '<path d="M2.5 9a14 14 0 0119 0"/><path d="M5.5 12.5a9.5 9.5 0 0113 0"/><path d="M8.7 16a5 5 0 016.6 0"/><circle cx="12" cy="19.3" r="1"/>',
        'more' => '<circle cx="5" cy="12" r="1.4"/><circle cx="12" cy="12" r="1.4"/><circle cx="19" cy="12" r="1.4"/>',
    ];
    $navLink = function (string $route, $params, string $label, string $icon, string $match, string $extra = '') use ($ico, $icons) {
        $on = request()->routeIs($match);
        return '<a class="nav'.($on ? ' on' : '').'" href="'.e(route($route, $params)).'"'.($on ? ' aria-current="page"' : '').'>'.$ico($icons[$icon]).'<span>'.e($label).'</span>'.$extra.'</a>';
    };
    // The phone tab bar: the four places people open every day.
    $tabLink = function (string $route, $params, string $label, string $icon, string $match, string $extra = '') use ($ico, $icons) {
        $on = request()->routeIs($match);
        return '<a href="'.e(route($route, $params)).'"'.($on ? ' class="on" aria-current="page"' : '').'>'.$ico($icons[$icon]).'<span>'.e($label).'</span>'.$extra.'</a>';
    };
    $logo = '<svg viewBox="0 0 40 40" aria-hidden="true"><g transform="translate(20 20)">'
        .collect(range(0, 15))->map(fn ($i) => '<ellipse rx="3.4" ry="9" cy="-10.5" fill="'.($i % 2 ? '#f5b700' : '#ffcf3f').'" transform="rotate('.($i * 22.5).')"/>')->implode('')
        .'<circle r="8" fill="#3a2716"/>'
        .collect(range(1, 34))->map(function ($i) { $r = 1.25 * sqrt($i); $a = $i * 2.39996; return '<circle cx="'.round($r * cos($a), 2).'" cy="'.round($r * sin($a), 2).'" r=".55" fill="#c98a1b"/>'; })->implode('')
        .'</g></svg>';
    $home = $navR && $navCan('manage') ? route('admin.dashboard', $navR) : route('admin.home');
    $initial = $navUser ? mb_strtoupper(mb_substr(trim($navUser->name) ?: $navUser->email, 0, 1)) : '';
    $pendingBadge = $navPending ? '<span class="badge" aria-label="'.$navPending.' pendientes">'.$navPending.'</span>' : '';
@endphp
<a class="skip" href="#main">Saltar al contenido</a>
@unless ($theme->branded())<canvas id="petals" aria-hidden="true"></canvas>@endunless
<input type="checkbox" id="navt" aria-hidden="true" tabindex="-1">
<header class="top">
    @if ($theme->branded())
        <a class="brand" href="{{ $home }}">@if ($theme->logo)<img src="{{ $theme->logo }}" alt="{{ $theme->restaurant->name }}">@else<span><b>{{ $theme->restaurant->name }}</b></span>@endif</a>
    @else
        <a class="brand" href="{{ $home }}">{!! $logo !!}<span><b>TapFlower</b></span></a>
        @if ($navR)<span class="where">{{ $navR->name }}</span>@endif
    @endif
</header>
<label class="scrim" for="navt" aria-hidden="true"></label>
<div class="shell">
    <aside class="side" aria-label="Menú">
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
        <div class="switch">
            <select aria-label="Cambiar de restaurante" onchange="location.href=this.value">
                @foreach ($navList as $r)
                    @php($sameRoute = request()->route('restaurant') && request()->route()->getName() && ! str_contains((string) request()->route()->uri(), '{week}') ? route(request()->route()->getName(), $r) : route('admin.dashboard', $r))
                    <option value="{{ $sameRoute }}" @selected($r->id === $navR->id)>{{ $r->name }}</option>
                @endforeach
            </select>
        </div>
        @elseif ($navR && ! $theme->branded())
            <div class="grp first">{{ $navR->name }}</div>
        @endif

        <nav aria-label="Secciones">
        @if ($navR && $navCan('manage'))
            {!! $navLink('admin.dashboard', $navR, 'Inicio', 'home', 'admin.dashboard') !!}
        @endif
        @if ($navReports)
            {!! $navLink('admin.reports', ['r' => $navR->slug], 'Reportes', 'report', 'admin.reports*') !!}
        @endif
        @if ($navR && $navCan('manage'))
            {!! $navLink('admin.messages', $navR, 'Mensajes', 'msg', 'admin.messages*', $pendingBadge) !!}
            @if ($navHas('waiters') || $navUser->is_admin)
                <div class="grp">{{ $navUser->is_admin ? 'Equipo y tarjetas' : 'Equipo' }}</div>
            @endif
            @if ($navHas('waiters'))
                {!! $navLink('admin.team', $navR, 'Meseros', 'team', 'admin.team*') !!}
            @endif
            @if ($navUser->is_admin)
                {!! $navLink('admin.rcards', $navR, 'Tarjetas', 'card', 'admin.rcards*') !!}
                {!! $navLink('admin.print', $navR, 'Imprimir tarjetas', 'print', 'admin.print*') !!}
            @endif
        @endif
        @if ($navR && $navCan('content'))
            <div class="grp">Página del comensal</div>
            {!! $navLink('admin.page', $navR, 'Contenido', 'page', 'admin.page*') !!}
            {!! $navLink('admin.design', $navR, 'Diseño', 'brush', 'admin.design*') !!}
            {!! $navLink('admin.branches', $navR, 'Sucursales', 'pin', 'admin.branches*') !!}
        @endif
        @if ($navMods)
            <div class="grp">Módulos</div>
            @foreach ($navMods as [$route, $label, $icon])
                {!! $navLink($route, $navR, $label, $icon, $route.'*') !!}
            @endforeach
        @endif
        </nav>
        @if ($navUser?->is_admin)
            <nav class="agency" aria-label="Marketing Sunflower">
                <div class="grp">Marketing Sunflower</div>
                {!! $navLink('admin.restaurants', [], 'Restaurantes', 'store', 'admin.restaurants*') !!}
                {!! $navLink('admin.modules', [], 'Módulos', 'modules', 'admin.modules*') !!}
                {!! $navLink('admin.users', [], 'Usuarios', 'users', 'admin.users*') !!}
                {!! $navLink('admin.cards', [], 'Lotes de códigos', 'batch', 'admin.cards*') !!}
                {!! $navLink('admin.check', [], 'Revisar tarjeta', 'check', 'admin.check*') !!}
            </nav>
        @endif
        @if ($navUser)
        <div class="foot">
            <span class="av" aria-hidden="true">{{ $initial }}</span>
            <b>{{ $navUser->name }}</b>
            <span class="who">{{ $navUser->email }}</span>
            <div class="acts">
                <a class="btn small" href="{{ route('admin.account') }}">Mi cuenta</a>
                <form method="post" action="{{ route('admin.logout') }}"><input type="hidden" name="_token" value="{{ csrf_token() }}"><button type="submit" class="small">Salir</button></form>
            </div>
            @if ($theme->branded())<div class="powered">Con TapFlower, de Marketing Sunflower</div>@endif
        </div>
        @endif
    </aside>
    <main id="main">
        @if (session('status'))<div class="flash" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="error" role="alert">{{ $errors->first() }}</div>@endif
        @yield('content')
    </main>
</div>
<nav class="tabbar" aria-label="Accesos rápidos">
    @if ($navR && $navCan('manage'))
        {!! $tabLink('admin.dashboard', $navR, 'Inicio', 'home', 'admin.dashboard') !!}
        {!! $tabLink('admin.messages', $navR, 'Mensajes', 'msg', 'admin.messages*', $pendingBadge) !!}
        @if ($navHas('waiters'))
            {!! $tabLink('admin.team', $navR, 'Meseros', 'team', 'admin.team*') !!}
        @endif
    @endif
    @if ($navReports)
        {!! $tabLink('admin.reports', ['r' => $navR->slug], 'Reportes', 'report', 'admin.reports*') !!}
    @elseif ($navR && ! $navCan('manage') && $navCan('edit') && $navHas('menu'))
        {!! $tabLink('admin.menu', $navR, 'Menú', 'menu', 'admin.menu*') !!}
    @endif
    <label for="navt">{!! $ico($icons['more']) !!}<span>Más</span></label>
</nav>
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
document.querySelectorAll('main table:not(.keep)').forEach(t => {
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
