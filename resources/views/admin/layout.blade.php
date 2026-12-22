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
            /* Marketing Sunflower's own look (pages that belong to no restaurant). Neutral page, the
               sunflower lives in the band, the logo and the one accent. Kept in step with AdminTheme::SUNFLOWER. */
            --sun:#f5b700;--sun-deep:#b97400;--sun-soft:#fdf0cc;--sun-ink:#3a2716;--sun-hover:#ffc61a;
            --seed:#3a2716;--seed-2:#2e2014;--ink:#26211c;--muted:#6f675e;--link:#3a2716;--heading:#3a2716;
            --side-ink:#f1e3c6;--side-head:#fff4d6;--side-muted:#a8916d;
            --cream:#f7f6f3;--card-solid:#fefdfb;--line:#e8e4dc;--field-line:#d9d3c8;
            --leaf:#3f7a2e;--leaf-soft:#e7f1df;--bad:#b3402a;--bad-soft:#fbe7e1;
            --serif:"Iowan Old Style","Palatino Linotype",Palatino,"Book Antiqua",Georgia,serif;
            --body:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;
        }
        {!! $theme->css() !!}
        :root{
            /* One surface, one hairline. Depth only for what floats (menus, the phone tab bar). */
            --card:var(--card-solid);
            --wash:color-mix(in srgb,var(--line) 45%,var(--cream));
            /* Radius by size: controls 8, cards 12. Nested: inner = outer − padding. */
            --r-lg:12px;--r-md:8px;--r-sm:6px;
            --side-w:15rem;--tab-curve:12px;
            /* Spacing on a 4px grid. */
            --s1:4px;--s2:8px;--s3:12px;--s4:16px;--s5:20px;--s6:24px;--s8:32px;--s10:40px;--s12:48px;--s16:64px;
            /* Type scale (px): 12 meta, 13 captions, 14 secondary, 15 body, 17 section titles, 32 page title. */
            --t-xs:12px;--t-sm:13px;--t-md:14px;--t-base:15px;--t-lg:17px;--t-xl:clamp(26px,1.4vw + 18px,32px);
            --ease:cubic-bezier(.22,1,.36,1);
            /* names the page views already use */
            --ok:var(--leaf);--brand:var(--seed);--petal:var(--sun);--radius:var(--r-lg);--shadow:none;
        }
        *{box-sizing:border-box}
        html{background:var(--cream)}
        body{font-family:var(--body);margin:0;color:var(--ink);line-height:1.5;min-height:100vh;-webkit-text-size-adjust:100%;background:var(--cream);font-size:var(--t-base)}
        [hidden]{display:none!important}
        .sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
        .skip{position:absolute;left:-999px;top:var(--s2);z-index:20;background:var(--card-solid);color:var(--ink);padding:var(--s2) var(--s3);border-radius:var(--r-md)}
        .skip:focus{left:var(--s2)}

        /* Shell. The sidebar is the restaurant's header band; the page you're on is a tab cut out of
           it, so the active link and the page read as one piece. */
        .shell{position:relative;z-index:1;display:grid;grid-template-columns:var(--side-w) minmax(0,1fr);min-height:100vh;background:linear-gradient(90deg,var(--seed) var(--side-w),transparent var(--side-w))}
        .side{position:sticky;top:0;height:100vh;height:100dvh;overflow:auto;overscroll-behavior:contain;background:var(--seed);color:var(--side-ink);padding:var(--s6) 0 var(--s5) var(--s3);display:flex;flex-direction:column;scrollbar-width:thin;scrollbar-color:color-mix(in srgb,var(--side-muted) 50%,transparent) transparent}
        .side>*{margin-right:var(--s3)}
        .brand{display:flex;align-items:center;gap:var(--s3);color:var(--side-head);text-decoration:none;padding:0 var(--s2) var(--s5)}
        .brand svg{width:32px;height:32px;flex:none}
        .brand b{font-family:var(--serif);font-size:20px;font-weight:600;line-height:1.15}
        .brand small{display:block;font-size:var(--t-xs);color:var(--side-muted);margin-top:2px}
        .brand.logo{flex-direction:column;align-items:flex-start;gap:var(--s2)}
        .brand.logo img{display:block;max-width:100%;height:auto;max-height:76px;width:auto}
        .brand.logo img.wide{max-height:none;width:168px}
        .brand .badge-logo{display:grid;place-content:center;width:64px;height:64px;border-radius:50%;border:2px solid var(--sun);font:600 11px/1.15 var(--serif);text-align:center;padding:var(--s1)}
        .switch{position:relative;margin:0 var(--s3) var(--s4) 0}
        .switch select{appearance:none;-webkit-appearance:none;background:color-mix(in srgb,var(--side-ink) 9%,transparent);color:var(--side-head);border:1px solid color-mix(in srgb,var(--side-ink) 18%,transparent);border-radius:var(--r-md);padding:var(--s2) var(--s8) var(--s2) var(--s3);font-weight:500;font-size:var(--t-md);cursor:pointer}
        .switch::after{content:"";position:absolute;right:var(--s3);top:50%;width:7px;height:7px;border:solid var(--side-muted);border-width:0 1.5px 1.5px 0;transform:translateY(-70%) rotate(45deg);pointer-events:none}
        .switch select option{color:#1a1a1a;background:#fff}
        .side .grp{font-size:var(--t-xs);font-weight:500;color:var(--side-muted);padding:var(--s6) var(--s3) var(--s2)}
        .side .grp.first{padding-top:var(--s1)}
        .side nav{display:flex;flex-direction:column;gap:2px;margin-right:0}
        .side a.nav{position:relative;display:flex;align-items:center;gap:var(--s3);min-height:36px;padding:var(--s2) var(--s3);margin-right:var(--s3);border-radius:var(--r-md);color:var(--side-ink);text-decoration:none;font-size:var(--t-base);line-height:20px;transition:background-color .15s var(--ease)}
        .side a.nav svg{width:18px;height:18px;flex:none;opacity:.75}
        .side a.nav:hover{background:color-mix(in srgb,var(--side-ink) 9%,transparent)}
        .side a.nav.on{margin-right:0;padding-right:var(--s6);border-radius:var(--r-md) 0 0 var(--r-md);background:var(--cream);color:var(--heading);font-weight:600}
        .side a.nav.on svg{opacity:1;color:var(--sun-deep)}
        .side a.nav.on::before,.side a.nav.on::after{content:"";position:absolute;right:0;width:var(--tab-curve);height:var(--tab-curve);pointer-events:none}
        .side a.nav.on::before{top:calc(-1 * var(--tab-curve));background:radial-gradient(circle at 0 0,transparent calc(var(--tab-curve) - .5px),var(--cream) var(--tab-curve))}
        .side a.nav.on::after{bottom:calc(-1 * var(--tab-curve));background:radial-gradient(circle at 0 100%,transparent calc(var(--tab-curve) - .5px),var(--cream) var(--tab-curve))}
        .side .badge{margin-left:auto}
        .side .agency{margin-top:var(--s3);padding-top:var(--s1);border-top:1px solid color-mix(in srgb,var(--side-ink) 14%,transparent);margin-right:var(--s3)}
        .side .agency a.nav.on{margin-right:calc(-1 * var(--s3))}
        .side .foot{margin-top:auto;padding:var(--s5) var(--s1) 0;font-size:var(--t-sm);color:var(--side-muted);display:grid;grid-template-columns:auto minmax(0,1fr);gap:2px var(--s3);align-items:center}
        .side .foot .av{grid-row:span 2;width:32px;height:32px;border-radius:50%;display:grid;place-items:center;background:color-mix(in srgb,var(--side-ink) 14%,transparent);color:var(--side-head);font-weight:600;font-size:var(--t-md)}
        .side .foot b{color:var(--side-head);font-weight:500;font-size:var(--t-md);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .side .foot .who{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .side .foot .acts{grid-column:1/-1;display:flex;gap:var(--s2);margin-top:var(--s3)}
        .side .foot .acts>*{flex:1}
        .side .foot form{margin:0}
        .side .foot button,.side .foot a.btn{width:100%;background:transparent;color:var(--side-head);border:1px solid color-mix(in srgb,var(--side-ink) 22%,transparent);text-align:center}
        .side .foot button:hover,.side .foot a.btn:hover{background:color-mix(in srgb,var(--side-ink) 10%,transparent);color:var(--side-head)}
        .side .powered{grid-column:1/-1;margin-top:var(--s4);font-size:var(--t-xs);opacity:.8}
        .top,.tabbar{display:none}
        main{position:relative;z-index:1;padding:var(--s8) clamp(16px,3.4vw,48px) var(--s16);max-width:76rem;width:100%;min-width:0}
        #navt{position:absolute;opacity:0;pointer-events:none}
        .scrim{display:none}

        /* Phones and small tablets: band on top, the main places in a tab bar at the bottom,
           everything else in the sheet behind "Más". */
        @media (max-width:900px){
            /* No stacking context here: the menu sheet must rise above the backdrop, which lives outside .shell. */
            .shell{grid-template-columns:minmax(0,1fr);background:none;z-index:auto}
            html:has(#navt:checked),html:has(#navt:checked) body{overflow:hidden}
            .top{display:flex;align-items:center;gap:var(--s3);position:sticky;top:0;z-index:6;background:var(--seed);color:var(--side-head);padding:var(--s2) var(--s4);padding-top:max(var(--s2),env(safe-area-inset-top));min-height:56px}
            .top .brand{padding:0;min-width:0;flex:1}
            .top .brand b{font-size:var(--t-lg);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
            .top .brand img{display:block;height:36px;width:auto;max-width:160px;object-fit:contain}
            .top .brand svg{width:28px;height:28px}
            .top .where{font-size:var(--t-sm);color:var(--side-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:45%}
            .side{display:none;position:fixed;inset:auto 0 0 0;top:auto;height:auto;max-height:calc(100dvh - 72px);z-index:8;border-radius:16px 16px 0 0;padding:var(--s3) 0 calc(96px + env(safe-area-inset-bottom)) var(--s3);box-shadow:0 -12px 40px -10px rgba(0,0,0,.45)}
            .side::before{content:"";display:block;width:40px;height:4px;border-radius:2px;background:color-mix(in srgb,var(--side-ink) 30%,transparent);margin:0 auto var(--s4)}
            .side>.brand{display:none}
            .side a.nav{min-height:44px}
            .side a.nav.on,.side .agency a.nav.on{margin-right:var(--s3);padding-right:var(--s3);border-radius:var(--r-md)}
            .side a.nav.on::before,.side a.nav.on::after{display:none}
            .scrim{display:none;position:fixed;inset:0;z-index:7;background:rgba(0,0,0,.4)}
            #navt:checked ~ .shell .side,#navt:checked ~ .scrim{display:flex}
            #navt:checked ~ .scrim{display:block}
            .tabbar{display:grid;grid-auto-flow:column;grid-auto-columns:1fr;position:fixed;left:0;right:0;bottom:0;z-index:9;background:var(--card-solid);border-top:1px solid var(--line);padding:var(--s1) var(--s1) max(var(--s1),env(safe-area-inset-bottom));box-shadow:0 -6px 24px -14px color-mix(in srgb,var(--seed) 50%,transparent)}
            .tabbar a,.tabbar label{position:relative;display:flex;flex-direction:column;align-items:center;gap:2px;padding:var(--s2) var(--s1) var(--s1);color:var(--muted);text-decoration:none;font-size:11px;font-weight:500;margin:0;border-radius:var(--r-md);cursor:pointer;min-height:48px}
            .tabbar svg{width:20px;height:20px}
            .tabbar .on{color:var(--heading)}
            .tabbar .on svg{color:var(--sun-deep)}
            .tabbar .on::before{content:"";position:absolute;top:calc(-1 * var(--s1));left:30%;right:30%;height:3px;border-radius:0 0 3px 3px;background:var(--sun-deep)}
            .tabbar .badge{position:absolute;top:2px;left:calc(50% + 6px)}
            #navt:checked ~ .tabbar label{color:var(--heading)}
            main{padding:var(--s5) var(--s4) calc(96px + env(safe-area-inset-bottom))}
            section,.card{padding:var(--s4)}
        }
        input[type=file]{max-width:100%;min-width:0}
        img,svg,video,iframe{max-width:100%}
        /* Phones: table rows become small cards, each cell labelled with its column (see the script
           at the bottom, which copies the headers into data-label). */
        @media (max-width:40rem){
            table.stack,table.stack tbody,table.stack tr,table.stack td{display:block;width:100%}
            table.stack thead{display:none}
            table.stack tr{padding:var(--s3) 0;border-bottom:1px solid var(--line)}
            table.stack tbody tr:first-child{padding-top:var(--s1)}
            table.stack tbody tr:last-child{border-bottom:0;padding-bottom:0}
            table.stack td{border:0;padding:var(--s1) 0;display:grid;grid-template-columns:7rem minmax(0,1fr);gap:var(--s1) var(--s3);align-items:center;overflow-wrap:anywhere}
            table.stack td::before{content:attr(data-label);color:var(--muted);font:500 var(--t-sm)/1.35 var(--body);letter-spacing:0}
            table.stack td:not([data-label]),table.stack td[data-label=""]{grid-template-columns:minmax(0,1fr)}
            table.stack td:not([data-label])::before,table.stack td[data-label=""]::before{display:none}
            table.stack td:first-child{font-size:var(--t-base);font-weight:500}
            table.stack tbody tr:hover td{background:none}
            table.stack td>*{min-width:0}
            table.stack .cell select,table.stack .cell input:not([type=checkbox]):not([type=radio]){max-width:100%}
            table.stack .cell .inline{flex-wrap:wrap}
            th,td{padding:var(--s2) var(--s1)}
            .row>*{flex-basis:100%}
            h1{margin-bottom:var(--s4)}
        }

        /* Type: the restaurant's display face for page titles and big numbers, its body face for the rest.
           Weights 400 to 600; hierarchy from size and color. */
        h1{font-family:var(--serif);font-size:var(--t-xl);font-weight:500;margin:0 0 var(--s5);letter-spacing:-.01em;color:var(--heading);line-height:1.15;text-wrap:balance}
        h2{font-size:var(--t-lg);margin:0 0 var(--s3);font-weight:600;color:var(--heading);line-height:1.3}
        h3{font-size:var(--t-base);margin:var(--s4) 0 var(--s2);font-weight:600;color:var(--heading)}
        p{max-width:70ch}
        a{color:var(--link);text-underline-offset:.2em;text-decoration-thickness:1px;text-decoration-color:color-mix(in srgb,currentColor 45%,transparent);transition:color .15s var(--ease),text-decoration-color .15s var(--ease)}
        a:hover{color:var(--heading);text-decoration-color:currentColor}
        .muted{color:var(--muted);font-size:var(--t-md)}
        code,.mono{font-family:ui-monospace,"SF Mono",Consolas,monospace;overflow-wrap:anywhere;font-size:.92em}
        .num,td,.kpi .v{font-variant-numeric:tabular-nums}
        /* A card's printed code, the same everywhere: mono, like the code on the ticket. */
        .code{font-family:ui-monospace,"SF Mono",Consolas,monospace;font-size:var(--t-md);font-weight:500;letter-spacing:.04em;color:var(--heading);white-space:nowrap}
        .codes .code{display:inline-block;margin-right:var(--s3)}
        .count{color:var(--muted);font-size:var(--t-sm);font-weight:400}

        /* Surfaces */
        section,.card{background:var(--card-solid);border:1px solid var(--line);border-radius:var(--r-lg);padding:var(--s5) var(--s6);margin-bottom:var(--s4)}
        section>h2:first-child{margin-top:0}
        fieldset{border:1px solid var(--line);border-radius:var(--r-md);padding:var(--s4);margin:0 0 var(--s4);background:var(--wash)}
        legend{font-weight:600;padding:0 var(--s2);color:var(--heading)}

        /* Tables */
        table{width:100%;border-collapse:collapse;font-size:var(--t-md)}
        th,td{text-align:left;padding:var(--s3) var(--s2);border-bottom:1px solid var(--line);vertical-align:middle}
        th{color:var(--muted);font-weight:500;font-size:var(--t-sm);white-space:nowrap}
        thead th{border-bottom-color:color-mix(in srgb,var(--line) 60%,var(--ink) 12%)}
        tbody tr:hover td{background:color-mix(in srgb,var(--wash) 70%,transparent)}
        tbody tr:last-child td{border-bottom:0}
        th:first-child,td:first-child{padding-left:0}
        th:last-child,td:last-child{padding-right:0}
        td form{margin:0}

        /* Forms */
        label{display:block;font-size:var(--t-md);color:var(--muted);margin-bottom:var(--s1);font-weight:500}
        input,select,textarea{font:inherit;color:var(--ink);padding:var(--s2) var(--s3);min-height:40px;border:1px solid var(--field-line);border-radius:var(--r-md);width:100%;background:color-mix(in srgb,var(--card-solid) 60%,#fff);transition:border-color .15s var(--ease),box-shadow .15s var(--ease)}
        input[type=checkbox],input[type=radio]{min-height:0}
        textarea{line-height:1.45}
        select{cursor:pointer}
        @media (max-width:40rem){input,select,textarea{font-size:16px}}  /* no zoom-on-focus on iPhone */
        input:hover,select:hover,textarea:hover{border-color:color-mix(in srgb,var(--field-line) 60%,var(--ink) 25%)}
        input:focus,select:focus,textarea:focus{outline:none;border-color:var(--sun-deep);box-shadow:0 0 0 3px color-mix(in srgb,var(--sun-deep) 28%,transparent)}
        :focus-visible{outline:2px solid var(--sun-deep);outline-offset:2px}
        .side :focus-visible,.top :focus-visible{outline-color:var(--side-head)}
        input[type=checkbox],input[type=radio]{accent-color:var(--sun-deep);width:16px;height:16px;vertical-align:middle}
        button,.btn{font:inherit;font-size:var(--t-md);font-weight:600;line-height:20px;min-height:40px;padding:var(--s2) var(--s4);border-radius:var(--r-md);border:1px solid transparent;background:var(--sun);color:var(--sun-ink);cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:var(--s2);transition:background-color .15s var(--ease),border-color .15s var(--ease),transform .12s var(--ease)}
        button:hover,.btn:hover{background:var(--sun-hover);color:var(--sun-ink)}
        button:active,.btn:active{transform:scale(.98)}
        button.secondary,.btn.secondary{background:var(--card-solid);color:var(--ink);border-color:var(--field-line);font-weight:500}
        button.secondary:hover,.btn.secondary:hover{background:var(--wash);color:var(--ink);border-color:color-mix(in srgb,var(--field-line) 60%,var(--ink) 25%)}
        button.danger,.btn.danger{background:var(--bad);color:#fff}
        button.danger:hover{background:color-mix(in srgb,var(--bad) 85%,#000)}
        button:disabled{opacity:.45;cursor:not-allowed}
        button.small,.btn.small{min-height:32px;padding:var(--s1) var(--s3);font-size:var(--t-sm)}
        /* File pickers: our own button in Spanish (script below), the native one stays for screen readers. */
        .file{display:flex;align-items:center;gap:var(--s3);flex-wrap:wrap;min-width:0}
        .file input[type=file]{position:absolute;width:1px;height:1px;opacity:0;pointer-events:none}
        .file .fname{color:var(--muted);font-size:var(--t-md);min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:100%}
        .file:focus-within .btn{outline:2px solid var(--sun-deep);outline-offset:2px}
        .row{display:flex;gap:var(--s3);flex-wrap:wrap;align-items:end}
        .row>*{flex:1 1 10rem}
        .grid2{display:grid;grid-template-columns:1fr 1fr;gap:var(--s3) var(--s4)}
        @media (max-width:40rem){.grid2{grid-template-columns:1fr}}
        .inline{display:flex;gap:var(--s2);align-items:center;flex-wrap:wrap}
        .inline>*{flex:0 1 auto;width:auto}

        /* Page head: title on the left, the page's own actions on the right. */
        .page-head{display:flex;align-items:flex-end;justify-content:space-between;gap:var(--s3) var(--s6);flex-wrap:wrap;margin-bottom:var(--s6)}
        .page-head h1{margin:0}
        .page-head .lede{color:var(--muted);margin:var(--s2) 0 0}
        .page-head .acts{display:flex;gap:var(--s2);flex-wrap:wrap}

        /* Bits */
        .flash,.error{border-radius:var(--r-md);padding:var(--s3) var(--s4);margin-bottom:var(--s4);display:flex;gap:var(--s3);align-items:flex-start;font-weight:500}
        .flash{background:var(--leaf-soft);color:#2f5521;border:1px solid color-mix(in srgb,var(--leaf) 30%,transparent)}
        .error{background:var(--bad-soft);color:var(--bad);border:1px solid color-mix(in srgb,var(--bad) 30%,transparent)}
        .flash::before,.error::before{content:"";flex:none;width:18px;height:18px;margin-top:2px;background:currentColor;-webkit-mask:var(--i) center/contain no-repeat;mask:var(--i) center/contain no-repeat}
        .flash::before{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23000' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='12' cy='12' r='10'/%3E%3Cpath d='M7.5 12.5l3 3 6-6.5'/%3E%3C/svg%3E")}
        .error::before{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23000' stroke-width='2' stroke-linecap='round'%3E%3Ccircle cx='12' cy='12' r='10'/%3E%3Cpath d='M12 7v6M12 16.5v.5'/%3E%3C/svg%3E")}
        /* Unread count on a nav entry: the one filled number. */
        .badge{display:inline-block;min-width:20px;padding:0 6px;border-radius:10px;background:var(--bad);color:#fff;font-size:var(--t-xs);font-weight:600;text-align:center;line-height:20px;font-variant-numeric:tabular-nums}
        /* Tags are quiet text. A state that's fine gets a dot; only what needs attention gets a fill. */
        .pill{display:inline-flex;align-items:center;gap:6px;padding:0 var(--s2);border:1px solid var(--line);border-radius:var(--r-sm);font-size:var(--t-sm);font-weight:500;line-height:22px;color:var(--ink);background:transparent;vertical-align:middle;white-space:nowrap}
        .pill.off{color:var(--muted)}
        .pill.ok{border-color:transparent;padding:0;color:var(--ink);font-weight:400}
        .pill.ok::before{content:"";width:8px;height:8px;border-radius:50%;background:var(--leaf)}
        .pill.bad{background:var(--bad-soft);border-color:transparent;color:var(--bad)}
        a.pill{text-decoration:none}
        a.pill:hover{border-color:var(--field-line);background:var(--wash)}
        /* Tabs as a segmented control */
        .tabs{display:inline-flex;gap:2px;flex-wrap:nowrap;max-width:100%;overflow-x:auto;scrollbar-width:none;margin-bottom:var(--s4);padding:2px;border-radius:calc(var(--r-md) + 2px);background:var(--wash);border:1px solid var(--line)}
        .tabs a{padding:6px var(--s3);border-radius:var(--r-md);text-decoration:none;color:var(--muted);font-size:var(--t-md);font-weight:500;white-space:nowrap;transition:color .15s var(--ease),background-color .15s var(--ease)}
        .tabs a:hover{color:var(--ink)}
        .tabs a.on{background:var(--card-solid);color:var(--heading);box-shadow:0 1px 2px color-mix(in srgb,var(--seed) 16%,transparent),0 0 0 1px var(--line)}
        @media (max-width:40rem){.tabs a{padding:6px 10px;font-size:var(--t-sm)}}
        /* Filter bar (Inicio, Meseros): branches as tabs, the rest as native pickers */
        .filters{display:flex;flex-wrap:wrap;gap:var(--s3) var(--s4);align-items:end;margin-bottom:var(--s5)}
        .filters .tabs{margin:0}
        .filters .tabs a{padding-top:9px;padding-bottom:9px}
        .filters form{display:flex;flex-wrap:wrap;gap:var(--s3);align-items:end;margin:0}
        .filters form>div{min-width:10.5rem}
        .filters label{font-size:var(--t-sm)}
        .filters .go{min-width:0}
        @media (max-width:40rem){.filters>*{width:100%}.filters .tabs a{flex:1 0 auto;text-align:center}.filters form{display:grid;grid-template-columns:1fr 1fr}.filters form>div{min-width:0}.filters .go,.filters form>div:first-of-type:last-of-type{grid-column:1/-1}.filters .go button{width:100%}}
        .up{color:var(--leaf);font-weight:500}.down{color:var(--bad);font-weight:500}
        .glossary{margin:0 0 var(--s4);font-size:var(--t-md)}
        .glossary summary{cursor:pointer;color:var(--link);font-weight:500;padding:var(--s2) 0;width:fit-content}
        .glossary dl{display:grid;grid-template-columns:repeat(auto-fit,minmax(16rem,1fr));gap:var(--s3) var(--s6);margin:var(--s2) 0 0}
        .glossary dt{font-weight:600;color:var(--heading)}
        .glossary dd{margin:2px 0 0;color:var(--muted)}
        /* Pagination (Laravel's default markup) */
        nav[role=navigation]{margin:var(--s4) 0}
        nav[role=navigation] svg{width:16px;height:16px}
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
    $ico = fn (string $d) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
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
<script>
document.querySelectorAll('.side a').forEach(a => a.addEventListener('click', () => { document.getElementById('navt').checked = false; }));
// Label each cell with its column header, for the stacked phone layout (table.stack).
document.querySelectorAll('main table:not(.keep)').forEach(t => {
    const heads = [...t.querySelectorAll('thead th')];
    if (!heads.length || t.classList.contains('nostack')) return;
    const labels = [];
    heads.forEach(th => { for (let i = 0; i < (th.colSpan || 1); i++) labels.push(th.dataset.label ?? th.textContent.trim()); });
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
// File pickers in Spanish: our own button and the chosen file's name; the real input stays in the form.
document.querySelectorAll('main input[type=file]').forEach(inp => {
    const wrap = document.createElement('span');
    wrap.className = 'file';
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'secondary small';
    btn.textContent = inp.multiple ? 'Elegir archivos' : 'Elegir archivo';
    const name = document.createElement('span');
    name.className = 'fname';
    name.textContent = 'Ningún archivo elegido';
    inp.parentNode.insertBefore(wrap, inp);
    wrap.append(inp, btn, name);
    btn.addEventListener('click', () => inp.click());
    inp.addEventListener('change', () => {
        const n = inp.files.length;
        name.textContent = n === 0 ? 'Ningún archivo elegido' : n === 1 ? inp.files[0].name : n + ' archivos';
    });
});
</script>
</body>
</html>
