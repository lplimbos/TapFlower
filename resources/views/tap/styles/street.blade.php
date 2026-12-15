{{-- Theme style "street" (branding.style): a Mexican rótulo / street-food look on top of the palette.
     Same approach as the Los Morros Bichis rótulo menu (Marketing Sunflower, 2026-12): sign-painter lettering
     with stacked offset shadows, aged paper, perforated "postage stamp" cards with dotted price leaders,
     sticker-like photos and small hand-drawn doodles. Everything comes from the palette and fonts, so each
     restaurant keeps its own colours and type (never copy another client's look: see CLAUDE.md).
     Palette roles here: sun = main ink (card, tabs, lettering), fin = second ink (gold), band = black,
     surface = light paper card. Fonts: display = rótulo lettering, label = names / prices, script = notes.
     No images: the paper grain and doodles are small inline SVGs (page stays light and fast). --}}
@php
    $svg = fn (string $s) => 'url("data:image/svg+xml,'.rawurlencode($s).'")';
    $ns = "xmlns='http://www.w3.org/2000/svg'";
    // Paper: fine grain + a few big soft stains (aged sign-painter paper), in warm brown.
    $paper = $svg("<svg {$ns} width='240' height='240'><filter id='g'><feTurbulence type='fractalNoise' baseFrequency='.8' numOctaves='3' stitchTiles='stitch'/>"
        ."<feColorMatrix values='0 0 0 0 .32 0 0 0 0 .22 0 0 0 0 .1 1.1 0 0 0 -.5'/></filter><rect width='100%' height='100%' filter='url(#g)'/></svg>");
    $stain = $svg("<svg {$ns} width='520' height='520'><filter id='s'><feTurbulence type='fractalNoise' baseFrequency='.0065' numOctaves='2' seed='7' stitchTiles='stitch'/>"
        ."<feColorMatrix values='0 0 0 0 .45 0 0 0 0 .3 0 0 0 0 .12 .9 0 0 0 -.36'/></filter><rect width='100%' height='100%' filter='url(#s)'/></svg>");
    // Wear on the ink cards and the black header: light specks, like worn print.
    $wear = $svg("<svg {$ns} width='200' height='200'><filter id='w'><feTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='2' seed='3' stitchTiles='stitch'/>"
        ."<feColorMatrix values='0 0 0 0 1 0 0 0 0 1 0 0 0 0 1 1.4 0 0 0 -.92'/></filter><rect width='100%' height='100%' filter='url(#w)'/></svg>");
    // Hand-drawn doodles (used as masks, so CSS gives them their colour).
    $star = $svg("<svg {$ns} viewBox='0 0 100 100'><path d='M50 2C53 36 60 44 97 48 61 53 54 60 51 98 46 61 40 54 3 51 39 46 47 38 50 2Z'/></svg>");
    $flame = $svg("<svg {$ns} viewBox='0 0 60 80'><path d='M31 2c3 14 20 22 22 42 2 20-12 34-24 34S5 66 7 48c1-11 9-16 10-26 6 6 6 13 5 19 7-6 10-20 9-39Z'/></svg>");
    $splash = $svg("<svg {$ns} viewBox='0 0 100 100'><g fill='none' stroke='#000' stroke-width='9' stroke-linecap='round'><path d='M62 30 78 8'/><path d='M74 52 96 44'/><path d='M40 22 42 2'/></g></svg>");
    $zig = $svg("<svg {$ns} width='36' height='12' viewBox='0 0 36 12'><path d='M0 8 6 3.5 12 8.5 18 3 24 8 30 3.8 36 8' fill='none' stroke='#000' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'/></svg>");
@endphp
<style>
.style-street { --st-ink: var(--ink); --st-cream: color-mix(in srgb, var(--fin) 40%, #fff); --st-paper: {!! $paper !!}, {!! $stain !!}; --st-wear: {!! $wear !!}; }
body.style-street { background-color: var(--bg); background-image: var(--st-paper); background-size: 240px 240px, 520px 520px; }
/* Dark palette: brown grain turns muddy on a dark ground, so the page gets the light worn-print specks instead. */
@if ($mode === 'dark')
body.style-street { background-image: var(--st-wear); background-size: 200px 200px; }
@elseif ($mode === 'auto')
@media (prefers-color-scheme: dark) { body.style-street { background-image: var(--st-wear); background-size: 200px 200px; } }
@endif

/* ---------- Header: black sign board, neon logo, rótulo pill, doodles, perforated edge ---------- */
.style-street .hero { background: var(--st-wear) 0 0 / 200px 200px, var(--band); }
.style-street .hero-id { position: relative; padding-bottom: 40px; }
.style-street .hero-id::before, .style-street .hero-id::after { content: ""; position: absolute; pointer-events: none; }
.style-street .hero-id::before { left: 4%; top: 8px; width: 92%; height: 130px; background: var(--fin);
  -webkit-mask: {!! $star !!} 0 22px / 26px no-repeat, {!! $star !!} 36px 74px / 14px no-repeat, {!! $star !!} 100% 0 / 20px no-repeat, {!! $star !!} calc(100% - 30px) 92px / 13px no-repeat;
          mask: {!! $star !!} 0 22px / 26px no-repeat, {!! $star !!} 36px 74px / 14px no-repeat, {!! $star !!} 100% 0 / 20px no-repeat, {!! $star !!} calc(100% - 30px) 92px / 13px no-repeat; }
.style-street .hero-id::after { right: 9%; top: 40px; width: 40px; height: 40px; background: var(--sun);
  -webkit-mask: {!! $splash !!} 0 0 / 100% no-repeat; mask: {!! $splash !!} 0 0 / 100% no-repeat; }
.style-street .tagline { position: relative; margin-top: 2px; padding: .5em 1.05em .55em; border-radius: 999px; background: var(--sun); color: var(--sun-ink);
  font: 400 .98rem/1 var(--display); letter-spacing: .03em; transform: rotate(-3deg); box-shadow: 3px 3px 0 var(--fin); }
.style-street .tagline::before { content: ""; position: absolute; left: -26px; top: -8px; width: 20px; height: 27px; background: var(--fin); transform: rotate(-14deg);
  -webkit-mask: {!! $flame !!} 0 0 / 100% no-repeat; mask: {!! $flame !!} 0 0 / 100% no-repeat; }
.style-street .tagline::after { content: ""; position: absolute; right: -24px; top: -16px; width: 16px; height: 21px; background: var(--fin); transform: rotate(12deg);
  -webkit-mask: {!! $flame !!} 0 0 / 100% no-repeat; mask: {!! $flame !!} 0 0 / 100% no-repeat; }
/* Perforated stamp edge, then a hand-drawn zigzag under it. */
.style-street .hero::after { height: 12px; background: radial-gradient(circle at 50% 100%, var(--bg) 6px, transparent 6.6px) 0 0 / 18px 12px repeat-x; }
.style-street .socials-top a { background: transparent; border: 2px solid var(--fin); color: var(--fin); }
.style-street .seg { border: 2px solid rgb(255 255 255 / .22); }

/* ---------- Rótulo lettering ---------- */
.style-street .section::before { left: 0; right: auto; width: min(100%, 288px); height: 12px; background: var(--wave);
  -webkit-mask: {!! $zig !!} left center / 36px 12px repeat-x; mask: {!! $zig !!} left center / 36px 12px repeat-x; }
.style-street .section h2 { display: inline-block; font: 400 clamp(2.05rem, 9.4vw, 2.55rem)/1.08 var(--display); letter-spacing: .005em; color: var(--sun);
  text-shadow: 1.5px 1.5px 0 var(--fin), 3.5px 3.5px 0 var(--st-ink); transform: rotate(-2deg); transform-origin: 0 100%; padding-right: 30px; position: relative; }
.style-street .section h2::after { content: ""; position: absolute; right: 2px; top: 2px; width: 20px; height: 20px; background: var(--fin);
  -webkit-mask: {!! $star !!} 0 0 / 100% no-repeat; mask: {!! $star !!} 0 0 / 100% no-repeat; }
.style-street .intro { margin-top: 6px; font: 400 1.35rem/1.15 var(--script); font-style: normal; color: var(--muted); }

/* ---------- Menu: sticker tabs, perforated stamp cards, dotted price leaders ---------- */
.style-street .mn-tabs { padding-top: 6px; padding-bottom: 10px; }
.style-street .mn-tabs button { border: 2px solid var(--st-ink); background: var(--surface); color: var(--ink); box-shadow: 2px 2px 0 var(--st-ink);
  font: 700 1.02rem/1 var(--label); letter-spacing: .04em; text-transform: uppercase; }
.style-street .mn-tabs button[aria-selected="true"] { background: var(--sun); color: var(--sun-ink); transform: rotate(-2deg); }
.style-street .mn-sec > h3 { font: 400 1.7rem/1.1 var(--display); color: var(--sun); text-shadow: 1px 1px 0 var(--fin), 2.5px 2.5px 0 var(--st-ink); }
.style-street .mn-note { font: 400 1.25rem/1.15 var(--script); color: var(--muted); }
.style-street .mn-list { --t-bg: var(--sun); --t-name: var(--sun-ink); --t-price: var(--st-cream); --t-desc: color-mix(in srgb, var(--sun-ink) 82%, var(--sun)); --t-line: color-mix(in srgb, var(--sun-ink) 45%, transparent);
  gap: 0; margin-top: 14px; padding: 8px 16px; background: var(--st-wear) 0 0 / 200px 200px, var(--t-bg); color: var(--t-name);
  outline: 6px dotted var(--bg); outline-offset: -3px; filter: drop-shadow(0 2px 3px rgb(0 0 0 / .18)); }
.style-street .mn-tone-1 .mn-list { --t-bg: var(--band); --t-name: var(--band-ink); --t-price: var(--fin); --t-desc: var(--band-muted); --t-line: color-mix(in srgb, var(--band-ink) 40%, transparent); }
.style-street .mn-tone-2 .mn-list { --t-bg: var(--fin); --t-name: #17110b; --t-price: #17110b; --t-desc: #3b2c18; --t-line: rgb(23 17 11 / .45); }
.style-street .mn-tone-3 .mn-list { --t-bg: var(--surface); --t-name: var(--ink); --t-price: var(--accent); --t-desc: var(--muted); --t-line: color-mix(in srgb, var(--sun) 55%, transparent);
  background: var(--surface); outline: none; border: 4px double var(--sun); border-radius: 6px; }
.style-street .mn-item { background: none; box-shadow: none; border-radius: 0; padding: 12px 0; gap: 14px; border-bottom: 1.5px dashed var(--t-line); }
.style-street .mn-item:last-child { border-bottom: 0; }
.style-street .mn-item img { width: 82px; height: 82px; border: 3px solid #fffaf0; border-radius: 10px; transform: rotate(-3deg); box-shadow: 2px 3px 0 rgb(0 0 0 / .35); }
.style-street .mn-item:nth-child(even) img { transform: rotate(2.5deg); }
.style-street .mn-top { gap: 6px; }
.style-street .mn-top b { font: 700 1.16rem/1.12 var(--label); letter-spacing: .03em; text-transform: uppercase; color: var(--t-name); }
.style-street .mn-top::after { content: ""; order: 1; flex: 1 1 auto; min-width: 14px; border-bottom: 2.5px dotted var(--t-line); transform: translateY(-.3em); }
.style-street .mn-price { order: 2; margin-left: 0; font: 400 1.22rem/1.1 var(--display); color: var(--t-price); }
.style-street .mn-txt p { color: var(--t-desc); font-size: .9rem; }
.style-street .mn-tag { background: var(--fin); color: #17110b; border-radius: 4px; transform: rotate(-2deg); box-shadow: 2px 2px 0 rgb(0 0 0 / .3); }
.style-street .mn-tone-2 .mn-tag { background: var(--band); color: var(--fin); }
.style-street .mn-full { font-family: var(--label); text-transform: uppercase; letter-spacing: .04em; color: var(--sun); }

/* ---------- Events (Santo Palomazo style series): big black stamp card, rótulo title ---------- */
.style-street .ev-stage { border-radius: 4px; background: var(--st-wear) 0 0 / 200px 200px, var(--band); outline: 6px dotted var(--bg); outline-offset: -3px; padding: 26px 20px 20px; }
.style-street .ev-stage::after { content: ""; position: absolute; inset: 12px; border: 1.5px solid color-mix(in srgb, var(--fin) 55%, transparent); pointer-events: none; z-index: -1; }
.style-street .ev .ev-title { display: inline-block; transform: rotate(-3deg); padding: 0; font: 400 clamp(2.5rem, 12.5vw, 3.2rem)/1 var(--display); text-transform: none; letter-spacing: 0;
  color: var(--fin); text-shadow: 2px 2px 0 var(--sun), 4.5px 4.5px 0 #000; }
.style-street .ev .ev-title::after { display: none; }
.style-street .ev-kicker { display: inline-block; padding: 6px 11px; border-radius: 999px; background: var(--sun); color: var(--sun-ink); letter-spacing: .14em; transform: rotate(-2deg); margin-bottom: 6px; }
.style-street .ev-intro { font-size: .98rem; }
.style-street .ev-next { border-radius: 6px; background: rgb(255 255 255 / .05); border: 2px dashed color-mix(in srgb, var(--fin) 55%, transparent); }
.style-street .ev-pill { background: var(--fin); color: #17110b; border-radius: 4px; transform: rotate(-2deg); }
.style-street .ev-burger { font: 400 2rem/1.05 var(--display); text-transform: none; color: var(--band-ink); text-shadow: 2px 2px 0 var(--sun); }
.style-street .ev-lib-head h3 { font: 400 1.8rem/1.1 var(--display); text-transform: none; color: var(--sun); text-shadow: 1px 1px 0 var(--fin), 2.5px 2.5px 0 var(--st-ink); }
.style-street .ev-card { border-radius: 8px; border: 2px solid var(--st-ink); box-shadow: 3px 3px 0 var(--st-ink); }
.style-street .ev-card:nth-child(odd) { transform: rotate(-1deg); }
.style-street .ev-card:nth-child(even) { transform: rotate(1deg); }
.style-street .ev-card:active { transform: scale(.97); }
.style-street .cv-0 { --cv-bg: var(--sun); --cv-ink: var(--sun-ink); }
.style-street .cv-1 { --cv-bg: var(--fin); --cv-ink: #17110b; }
.style-street .cv-2 { --cv-bg: var(--band); --cv-ink: var(--fin); }
.style-street .cv-3 { --cv-bg: var(--surface); --cv-ink: var(--sun); }
.style-street .ev-cover { background: var(--st-wear) 0 0 / 200px 200px, var(--cv-bg); }
.style-street .ev-cover .big { font-family: var(--display); -webkit-text-stroke: 0; color: var(--cv-ink); text-shadow: 3px 3px 0 color-mix(in srgb, var(--cv-ink) 30%, transparent); }
.style-street .ev-cover .name { font-family: var(--display); text-transform: none; font-size: 1.15rem; }
.style-street .ev-cap b { font: 700 1.05rem/1.15 var(--label); text-transform: uppercase; letter-spacing: .02em; }
.style-street dialog.ev-sheet { border-radius: 8px; }
.style-street .ev-sheet h3 { font: 400 2.1rem/1.05 var(--display); text-transform: none; color: var(--sun); }

/* ---------- Cards and buttons: sticker borders with a hard offset shadow ---------- */
.style-street .link, .style-street .branch, .style-street .survey, .style-street .wifi, .style-street .manager {
  border: 2px solid var(--st-ink); border-radius: 12px; box-shadow: 3px 3px 0 var(--st-ink); }
.style-street .link b, .style-street .branch h3 { font: 700 1.2rem/1.15 var(--label); text-transform: uppercase; letter-spacing: .03em; }
.style-street .link .ic { background: var(--fin); color: #17110b; border-radius: 50%; }
.style-street .q legend, .style-street .step-title { font-family: var(--label); font-size: 1.15rem; }
.style-street .scale button, .style-street .yn button { border: 2px solid var(--st-ink); box-shadow: 2px 2px 0 var(--st-ink); font-family: var(--display); font-weight: 400; }
.style-street .scale button[aria-pressed="true"], .style-street .yn button[aria-pressed="true"] { transform: rotate(-3deg); }
.style-street .btn { border: 2px solid var(--st-ink); box-shadow: 2px 2px 0 var(--st-ink); font-family: var(--label); text-transform: uppercase; letter-spacing: .04em; }
.style-street .btn.primary { background: var(--sun); color: var(--sun-ink); }
.style-street .act { border: 2px solid var(--st-ink); background: var(--surface); }
.style-street .here { background: var(--fin); color: #17110b; border-radius: 4px; }

/* ---------- Footer: black board, perforated top, script sign-off with flames ---------- */
.style-street footer { position: relative; background: var(--st-wear) 0 0 / 200px 200px, var(--band); margin-top: 22px; }
.style-street footer::before { content: ""; position: absolute; left: 0; right: 0; top: 0; height: 12px; display: block;
  background: radial-gradient(circle at 50% 0, var(--bg) 6px, transparent 6.6px) 0 0 / 18px 12px repeat-x; }
.style-street.edge-check footer::before { background: radial-gradient(circle at 50% 0, var(--bg) 6px, transparent 6.6px) 0 0 / 18px 12px repeat-x; }
.style-street footer .wrap { padding-top: 34px; }
.style-street .script { position: relative; font-size: clamp(2.2rem, 10vw, 2.7rem); color: var(--band-ink); transform: rotate(-3deg); }
.style-street .script span { color: var(--fin); }
.style-street .script::before, .style-street .script::after { content: ""; display: inline-block; width: 18px; height: 24px; margin: 0 10px; background: var(--sun); vertical-align: .05em;
  -webkit-mask: {!! $flame !!} 0 0 / 100% no-repeat; mask: {!! $flame !!} 0 0 / 100% no-repeat; }
.style-street .socials-foot a { border: 2px solid color-mix(in srgb, var(--fin) 60%, transparent); }
</style>
