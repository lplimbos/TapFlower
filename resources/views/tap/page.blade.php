@php
    $t = fn (string $key) => __("tap.{$key}");
    $title = $branding['title'] ?? null;
    $title = is_array($title) ? ($title[$locale] ?? $title['es'] ?? $restaurant->name) : $restaurant->name;
    $socialNames = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'x' => 'X', 'whatsapp' => 'WhatsApp'];
    $reviewNames = ['google' => 'Google', 'tripadvisor' => 'Tripadvisor'];
    $script = $branding['script'] ?? null;
    $logoSize = $branding['logo_size'] ?? [360, 292];
    $heroSize = $branding['hero_size'] ?? [800, 800];
    // hero_layout "background": the photo fills the page behind everything and the header is compact,
    // so the menu, survey and review links show at a glance (Tuna Azul, owner 2026-12-06).
    $heroBg = ! empty($branding['hero_image']) && ($branding['hero_layout'] ?? 'banner') === 'background';
    $heroPos = preg_match('/^[0-9]{1,3}% [0-9]{1,3}%$/', (string) ($branding['hero_position'] ?? '')) ? $branding['hero_position'] : '50% 40%';
    $privacyUrl = url('/privacidad');
    // No logo image: the designer's badge lines (round badge), else the name as text.
    $badge = array_values(array_filter((array) ($branding['logo_badge'] ?? []), 'is_string'));
    $badgeLen = $badge ? max(array_map('mb_strlen', $badge)) : 0;
    $badgeSize = $badgeLen <= 5 ? '3.6rem' : ($badgeLen <= 8 ? '2.5rem' : '1.7rem');
@endphp
<!doctype html>
<html lang="{{ $locale }}" class="no-js">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<script>document.documentElement.classList.remove('no-js')</script>
<title>{{ $title }}</title>
<meta name="theme-color" content="{{ $themeColor }}">
@if ($preview)<base target="_blank">@endif
@if (! empty($branding['icon']))<link rel="icon" href="{{ $branding['icon'] }}">@endif
@if (! empty($branding['apple_icon']))<link rel="apple-touch-icon" href="{{ $branding['apple_icon'] }}">@endif
@if (! empty($branding['hero_image']))<link rel="preload" as="image" href="{{ $branding['hero_image'] }}" fetchpriority="high">@endif
@if (! empty($branding['fonts_url']))
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
{{-- Non-blocking: the page paints with fallback fonts and swaps when the web fonts arrive. --}}
<link rel="preload" as="style" href="{{ $branding['fonts_url'] }}" onload="this.onload=null;this.rel='stylesheet'">
<noscript><link rel="stylesheet" href="{{ $branding['fonts_url'] }}"></noscript>
@endif
<style>
:root {
  --bg:#f1f5f8; --surface:#fff; --ink:#10263f; --muted:#586d82; --line:#d6e0e8; --wave:#b7cad9;
  --band:#163a63; --band-ink:#f1f5f8; --band-muted:#a9c0d6; --accent:#c43f22; --fin:#ff8a5c;
  --sun:#f6b33c; --sun-ink:#2a1c02; --foam:#4fb3c0; --chip:#e2ebf2; --glow:rgb(160 205 240 / .34);
  {!! $cssVars !!}
  @if ($mode === 'dark')--shadow: 0 1px 2px rgb(0 0 0 / .3), 0 8px 22px rgb(0 0 0 / .25);@else--shadow: 0 1px 2px rgb(16 38 63 / .06), 0 6px 18px rgb(16 38 63 / .07);@endif
  --display: {!! $fonts['display'] !!};
  --body: {!! $fonts['body'] !!};
  --script: {!! $fonts['script'] !!};
  --label: {!! $fonts['label'] !!};
  --art-h: min(78vw, 420px);
  color-scheme: {{ $mode === 'dark' ? 'dark' : 'light' }};
}
@if ($cssVarsDark !== '')
@media (prefers-color-scheme: dark) {
  :root { {!! $cssVarsDark !!} --shadow: 0 1px 2px rgb(0 0 0 / .3), 0 8px 22px rgb(0 0 0 / .25); color-scheme: dark; }
}
@endif
* { box-sizing: border-box; }
[hidden] { display: none !important; }
html { -webkit-text-size-adjust: 100%; }
body { margin: 0; background: var(--bg); color: var(--ink); font: 400 1rem/1.5 var(--body); -webkit-font-smoothing: antialiased; font-synthesis-weight: none; }
/* Single-weight display fonts (e.g. Anton) stay crisp instead of being fake-bolded. */
a { color: inherit; }
svg { display: block; }
:focus-visible { outline: 3px solid var(--sun); outline-offset: 2px; border-radius: 6px; }
.wrap { max-width: 34rem; margin-inline: auto; padding-left: max(16px, env(safe-area-inset-left, 0px)); padding-right: max(16px, env(safe-area-inset-right, 0px)); }
.sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }

/* ---------- Hero ---------- */
.hero { position: relative; background: var(--band); color: var(--band-ink); overflow: hidden; isolation: isolate; padding-top: env(safe-area-inset-top, 0px); }
.hero-art { position: absolute; inset: 0 0 auto 0; height: calc(var(--art-h) + env(safe-area-inset-top, 0px)); z-index: -1; overflow: hidden; }
.hero-art img { width: 100%; height: 100%; object-fit: cover; object-position: {{ $heroPos }}; animation: settle 2.4s cubic-bezier(.2,.7,.2,1) both; }
.hero-art::after { content: ""; position: absolute; inset: 0 0 -2px 0; /* past the fractional edge: no seam */
  background: linear-gradient(to bottom, color-mix(in srgb, var(--band) 55%, transparent) 0%, transparent 20%, transparent 42%, color-mix(in srgb, var(--band) 72%, transparent) 70%, var(--band) 94%); }
@keyframes settle { from { transform: scale(1.07); } to { transform: none; } }
.hero::after { content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 14px;
  background: radial-gradient(12px 8px at 12px 14px, var(--bg) 98%, transparent 100%) 0 0 / 24px 14px repeat-x; }
.controls { display: flex; justify-content: flex-end; padding-top: 14px; min-height: 48px; }
.seg { display: inline-flex; padding: 3px; gap: 2px; border-radius: 999px; background: color-mix(in srgb, var(--band) 62%, transparent);
  border: 1px solid rgb(255 255 255 / .18); backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px); }
.seg button { border: 0; background: transparent; padding: 7px 13px; border-radius: 999px; font: 600 .82rem/1 var(--body); letter-spacing: .02em; color: var(--band-ink); min-height: 34px; cursor: pointer; }
.seg button[aria-pressed="true"] { background: var(--sun); color: var(--sun-ink); }
.hero-id { display: grid; justify-items: center; text-align: center; gap: 10px; padding-block: calc(var(--art-h) - 150px) 34px; }
.logo-wrap { position: relative; display: grid; place-items: center; }
.logo-wrap::before { content: ""; position: absolute; inset: -28% -22%; z-index: -1; border-radius: 50%;
  background: radial-gradient(closest-side, var(--glow), color-mix(in srgb, var(--glow) 35%, transparent) 60%, transparent); }
.logo-badge { display: grid; place-content: center; width: min(176px, 46vw); aspect-ratio: 1; border-radius: 50%; padding: 10%;
  background: var(--sun); color: var(--sun-ink); font: 400 3.6rem/.88 var(--display); text-transform: uppercase; text-align: center; overflow-wrap: anywhere;
  box-shadow: 0 0 0 5px var(--band), 0 0 0 8px var(--sun), 0 0 60px -6px var(--glow); }
.logo-badge span { display: block; }
.logo-name { font: 800 2rem/1.05 var(--display); }
.hero.no-art .hero-id { padding-block: 18px 40px; }
.logo-wrap img { width: min(160px, 44vw); height: auto; filter: drop-shadow(0 2px 10px rgb(0 0 0 / .25)); }
/* Wordmarks (at least 2:1) need more width to read at the same height as a round/stacked logo. */
.logo-wrap img.logo-wide { width: min(280px, 72vw); }
.tagline { margin: 0; font: 600 .72rem/1 var(--body); letter-spacing: .3em; color: var(--fin); padding-left: .3em; }
.branch-name { font: 700 1.15rem/1.2 var(--display); }
.place { min-width: 0; }
.served-by { margin-top: 4px; font-size: .95rem; line-height: 1.3; color: var(--band-muted); overflow-wrap: anywhere; }
.served-by b { font-weight: 700; color: var(--band-ink); }
.socials-top { display: flex; justify-content: center; gap: 10px; margin-top: 2px; }
.socials-top a { width: 42px; height: 42px; border-radius: 50%; display: grid; place-items: center; color: var(--band-ink);
  background: rgb(255 255 255 / .08); border: 1px solid rgb(255 255 255 / .16); }
.socials-top svg { width: 20px; height: 20px; }

/* ---------- Main ---------- */
main .wrap { padding-block: 18px 30px; }
.menu-cta { display: flex; align-items: center; gap: 14px; padding: 16px 18px; border-radius: 18px; text-decoration: none;
  background: var(--sun); color: var(--sun-ink); box-shadow: var(--shadow); -webkit-tap-highlight-color: transparent; transition: transform .12s; }
.menu-cta:active { transform: scale(.98); }
.menu-cta .ic { width: 46px; height: 46px; border-radius: 14px; display: grid; place-items: center; background: rgb(255 255 255 / .45); flex: none; }
.menu-cta .ic svg { width: 26px; height: 26px; }
.menu-cta b { display: block; font: 800 1.45rem/1.1 var(--display); letter-spacing: -.01em; }
.menu-cta small { display: block; font-size: .9rem; opacity: .8; margin-top: 2px; }
.menu-cta .go { margin-left: auto; width: 22px; height: 22px; flex: none; }

.section { position: relative; margin-top: 26px; padding-top: 34px; }
.section::before { content: ""; position: absolute; top: 0; left: 0; right: 0; height: 8px; background: var(--wave);
  -webkit-mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='8' viewBox='0 0 28 8'%3E%3Cpath d='M0 4 Q7 0.5 14 4 T28 4' fill='none' stroke='black' stroke-width='1.6'/%3E%3C/svg%3E") left center / 28px 8px repeat-x;
          mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='8' viewBox='0 0 28 8'%3E%3Cpath d='M0 4 Q7 0.5 14 4 T28 4' fill='none' stroke='black' stroke-width='1.6'/%3E%3C/svg%3E") left center / 28px 8px repeat-x; }
.section h2 { margin: 0; font: 800 clamp(1.75rem, 7.2vw, 2.1rem)/1.05 var(--display); letter-spacing: -.015em; text-wrap: balance; }
.intro { margin: 6px 0 0; color: var(--muted); font-style: italic; }

.links { display: grid; gap: 10px; margin-top: 16px; }
.link { display: flex; align-items: center; gap: 14px; min-height: 64px; padding: 12px 16px; border-radius: 16px; text-decoration: none;
  background: var(--surface); color: var(--ink); box-shadow: var(--shadow); -webkit-tap-highlight-color: transparent; transition: transform .12s; }
.link:active { transform: scale(.98); }
.link .ic { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center; background: var(--chip); color: var(--ink); flex: none; }
.link .ic svg { width: 22px; height: 22px; }
.link b { display: block; font: 700 1.1rem/1.2 var(--display); }
.link small { display: block; color: var(--muted); font-size: .86rem; }
.link .go { margin-left: auto; width: 18px; height: 18px; color: var(--muted); flex: none; }

.branches { display: grid; gap: 10px; margin-top: 16px; }
.branch { background: var(--surface); border-radius: 16px; box-shadow: var(--shadow); padding: 16px; }
.branch-head { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.branch h3 { margin: 0; font: 700 1.2rem/1.2 var(--display); }
.here { font-size: .72rem; font-weight: 700; padding: 3px 9px; border-radius: 999px; background: var(--sun); color: var(--sun-ink); }
.branch p { margin: 4px 0 12px; color: var(--muted); font-size: .92rem; }
.actions { display: flex; flex-wrap: wrap; gap: 8px; }
.act { display: inline-flex; align-items: center; gap: 8px; min-height: 40px; padding: 8px 15px 8px 12px; border-radius: 999px;
  background: var(--chip); color: var(--ink); text-decoration: none; font-weight: 600; font-size: .92rem; }
.act svg { width: 18px; height: 18px; color: var(--ink); }

.wifi { margin-top: 16px; background: var(--surface); border-radius: 16px; box-shadow: var(--shadow); padding: 14px 16px; display: grid; gap: 10px; }
.wifi-row { display: flex; align-items: center; gap: 10px; }
.wifi-row span { color: var(--muted); font-size: .86rem; min-width: 6.5rem; }
.wifi-row b { font-family: ui-monospace, "SF Mono", Consolas, monospace; font-size: 1rem; word-break: break-all; }
.copy { margin-left: auto; border: 0; border-radius: 999px; background: var(--chip); color: var(--ink); font: 600 .82rem/1 var(--body); padding: 8px 12px; cursor: pointer; }

/* ---------- Survey ---------- */
.no-js .js-only { display: none !important; }
.survey { margin-top: 16px; background: var(--surface); border-radius: 16px; box-shadow: var(--shadow); padding: 16px; display: grid; gap: 14px; }
.step { display: grid; gap: 18px; }
.q { border: 0; margin: 0; padding: 0; min-width: 0; }
.q legend { padding: 0; margin-bottom: 10px; font: 700 1.1rem/1.3 var(--display); }
.scale { display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px; }
.scale button, .yn button { border: 0; border-radius: 12px; min-height: 50px; background: var(--chip); color: var(--ink);
  font: 700 1.2rem/1 var(--display); cursor: pointer; -webkit-tap-highlight-color: transparent; transition: transform .1s, background-color .15s; }
.scale button:active, .yn button:active { transform: scale(.95); }
.scale button[aria-pressed="true"], .yn button[aria-pressed="true"] { background: var(--sun); color: var(--sun-ink); }
.scale-ends { display: flex; justify-content: space-between; margin-top: 6px; color: var(--muted); font-size: .8rem; }
.yn { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.yn button { font-size: 1.05rem; }
.step-title { margin: 0; font: 700 1.05rem/1.3 var(--display); display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.opt-tag { font: 600 .72rem/1 var(--body); padding: 4px 8px; border-radius: 999px; background: var(--chip); color: var(--muted); }
.opts { display: flex; flex-wrap: wrap; gap: 6px; }
.q > .btn-row { margin-top: 14px; }
.opt { position: relative; }
.opt input { position: absolute; opacity: 0; inset: 0; margin: 0; cursor: pointer; }
.opt > span { display: inline-flex; align-items: center; min-height: 38px; padding: 8px 13px; border-radius: 999px; background: var(--chip); font-weight: 600; font-size: .9rem; }
.opt input:checked + span { background: var(--ink); color: var(--bg); }
.opt input:focus-visible + span { outline: 3px solid var(--sun); outline-offset: 2px; }
.survey textarea, .survey input[type=text], .manager textarea, .manager input { width: 100%; font: inherit; color: var(--ink); background: var(--bg);
  border: 1px solid var(--line); border-radius: 12px; padding: 11px 12px; }
.other { margin-top: 8px; }
.btn-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.btn { border: 0; border-radius: 999px; min-height: 44px; padding: 10px 20px; font: 700 .98rem/1 var(--body); cursor: pointer; }
.btn.primary { background: var(--band); color: var(--band-ink); }
.btn.ghost { background: var(--chip); color: var(--ink); }
.btn:disabled { opacity: .5; cursor: progress; }
.done { margin: 0; padding: 14px 16px; border-radius: 12px; background: color-mix(in srgb, var(--foam) 22%, var(--surface)); font-weight: 600; }
.err { margin: 0; color: var(--accent); font-weight: 600; font-size: .92rem; }
button.link { width: 100%; border: 0; text-align: left; font: inherit; cursor: pointer; }
.manager { background: var(--surface); border-radius: 16px; box-shadow: var(--shadow); padding: 16px; display: grid; gap: 12px; }
.field { display: grid; gap: 5px; }
.field > span { font-size: .86rem; font-weight: 600; color: var(--muted); }
.two { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
@media (max-width: 360px) { .two { grid-template-columns: 1fr; } }
.note { margin: 0; color: var(--muted); font-size: .86rem; }
.hp { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }
.privacy-mini { color: var(--muted); font-size: .86rem; }

/* ---------- Footer ---------- */
footer { background: var(--band); color: var(--band-ink); margin-top: 8px; }
.sea-strip { height: 96px; background: var(--foam); opacity: .45;
  -webkit-mask: url("{{ $branding['footer_art'] ?? '' }}") left top / auto 100% repeat-x;
          mask: url("{{ $branding['footer_art'] ?? '' }}") left top / auto 100% repeat-x; }
footer .wrap { padding-block: 18px calc(34px + env(safe-area-inset-bottom, 0px)); display: grid; gap: 14px; justify-items: center; text-align: center; }
.script { font: 400 clamp(2rem, 9vw, 2.5rem)/1 var(--script); }
.script span { color: var(--sun); }
.socials-foot { list-style: none; margin: 0; padding: 0; display: flex; flex-wrap: wrap; justify-content: center; gap: 8px 10px; }
.socials-foot a { display: inline-flex; align-items: center; gap: 8px; min-height: 42px; padding: 8px 15px 8px 12px; border-radius: 999px;
  background: rgb(255 255 255 / .08); border: 1px solid rgb(255 255 255 / .16); text-decoration: none; font-weight: 600; font-size: .88rem; }
.socials-foot svg { width: 18px; height: 18px; }
.socials-foot .handle { color: var(--band-muted); font-weight: 400; }
.fine { margin: 0; color: var(--band-muted); font-size: .82rem; }
.fine a { color: var(--band-ink); }

/* ---------- Edges (theme "edge") ---------- */
.edge-check .hero::after { height: 16px; background: conic-gradient(var(--bg) 25%, var(--wave) 0 50%, var(--bg) 0 75%, var(--wave) 0) 0 0 / 16px 16px; }
.edge-check .section::before { height: 8px; -webkit-mask: none; mask: none; background: conic-gradient(transparent 25%, var(--wave) 0 50%, transparent 0 75%, var(--wave) 0) 0 0 / 8px 8px; }
.edge-check footer::before { content: ""; display: block; height: 16px; background: conic-gradient(var(--bg) 25%, var(--wave) 0 50%, var(--bg) 0 75%, var(--wave) 0) 0 0 / 16px 16px; }
.edge-none .hero::after { display: none; }
/* The first block right under the header needs no divider: the header edge already is one. */
main .wrap > .section:first-child, main .wrap > style:first-child + .section { margin-top: 4px; padding-top: 10px; }
main .wrap > .section:first-child::before, main .wrap > style:first-child + .section::before { display: none; }   /* blocks with their own <style> */
.edge-none .section::before { -webkit-mask: none; mask: none; height: 1px; background: var(--line); }

/* ---------- hero_layout: background (photo behind the whole page, compact header) ---------- */
.hero-bg { background: var(--band); }
.page-art { position: fixed; inset: 0; z-index: -1; overflow: hidden; background: var(--band); }
.page-art img { width: 100%; height: 100%; object-fit: cover; object-position: {{ $heroPos }}; animation: settle 2.4s cubic-bezier(.2,.7,.2,1) both; }
.page-art::after { content: ""; position: absolute; inset: 0;
  background: linear-gradient(to bottom, color-mix(in srgb, var(--band) 80%, transparent) 0%, color-mix(in srgb, var(--band) 74%, transparent) 22%, color-mix(in srgb, var(--band) 58%, transparent) 40%, color-mix(in srgb, var(--band) 74%, transparent) 72%, color-mix(in srgb, var(--band) 86%, transparent) 100%); }
/* A soft dark patch keeps the logo readable over the busy part of the photo. */
.hero-bg .hero { background: radial-gradient(70% 62% at 50% 30%, color-mix(in srgb, var(--band) 85%, transparent) 30%, transparent 100%); }
.hero-bg .hero::after { display: none; }
.hero-bg .controls { position: absolute; top: calc(env(safe-area-inset-top, 0px) + 10px); right: max(16px, env(safe-area-inset-right, 0px)); padding: 0; min-height: 0; z-index: 2; }
.hero-bg .hero.no-art .hero-id { gap: 7px; padding-block: 16px 6px; }
.hero-bg .logo-wrap img { width: min(126px, 34vw); }
.hero-bg .logo-wrap img.logo-wide { width: min(200px, 56vw); }
.hero-bg .logo-badge { width: min(120px, 34vw); }
.hero-bg .id-row { display: flex; align-items: center; justify-content: center; gap: 12px; flex-wrap: wrap; }
.hero-bg .socials-top { margin-top: 0; gap: 8px; }
.hero-bg .socials-top a { width: 36px; height: 36px; background: rgb(255 255 255 / .1); }
.hero-bg .socials-top svg { width: 18px; height: 18px; }
.hero-bg main .wrap { padding-top: 12px; }
/* Text that sits straight on the photo (not on a card) takes the header's colours. */
.hero-bg main .section > h2 { color: var(--band-ink); text-shadow: 0 1px 12px rgb(0 0 0 / .3); }
.hero-bg main .section > .intro { color: var(--band-muted); }
.hero-bg main .section::before { background: rgb(255 255 255 / .28); }
.hero-bg.edge-none main .section::before { background: rgb(255 255 255 / .2); }
.hero-bg footer { background: color-mix(in srgb, var(--band) 92%, transparent); }

@media (prefers-reduced-motion: reduce) { * { transition: none !important; } .hero-art img, .page-art img { animation: none; } }
</style>
@if ($style === 'street')
@include('tap.styles.street')
@endif
</head>
<body @class(['edge-'.$edge, 'style-'.$style => $style !== 'default', 'hero-bg' => $heroBg])>
@if ($heroBg)
<div class="page-art" aria-hidden="true"><img src="{{ $branding['hero_image'] }}" alt="" width="{{ $heroSize[0] }}" height="{{ $heroSize[1] }}" fetchpriority="high"></div>
@endif
<header @class(['hero', 'no-art' => empty($branding['hero_image']) || $heroBg])>
    @if (! empty($branding['hero_image']) && ! $heroBg)
    <div class="hero-art" aria-hidden="true"><img src="{{ $branding['hero_image'] }}" alt="" width="{{ $heroSize[0] }}" height="{{ $heroSize[1] }}" fetchpriority="high"></div>
    @endif
    <div class="wrap">
        <div class="controls">
            @if (count($locales) > 1)
            <div class="seg" role="group" aria-label="Idioma / Language" id="lang-seg">
                @foreach ($locales as $l)
                <button type="button" data-lang="{{ $l }}" lang="{{ $l }}" aria-pressed="{{ $l === $locale ? 'true' : 'false' }}">{{ strtoupper($l) }}</button>
                @endforeach
            </div>
            @endif
        </div>
        <div class="hero-id">
            <h1 class="logo-wrap" style="margin:0">
                @if (! empty($branding['logo']))
                <img src="{{ $branding['logo'] }}" alt="{{ $restaurant->name }}" width="{{ $logoSize[0] }}" height="{{ $logoSize[1] }}" @class(['logo-wide' => $logoSize[0] >= 2 * $logoSize[1]])>
                @elseif ($badge)
                <span class="logo-badge" role="img" aria-label="{{ $restaurant->name }}" style="font-size:{{ $badgeSize }}">@foreach ($badge as $line)<span aria-hidden="true">{{ $line }}</span>@endforeach</span>
                @else
                <span class="logo-name">{{ $restaurant->name }}</span>
                @endif
            </h1>
            @if (! empty($branding['tagline']))<p class="tagline">{{ $branding['tagline'] }}</p>@endif
            @if ($heroBg)<div class="id-row">@endif
            @php($showBranch = $branch && $branches->count() > 1)
            @if ($showBranch || $servedBy)
            <div class="place">
                @if ($showBranch)<div class="branch-name"><x-tr k="tap.location_tag" :replace="['name' => $branch->name]" /></div>@endif
                @if ($servedBy)<div class="served-by"><x-tr k="tap.served_by" /> <b>{{ $servedBy }}</b></div>@endif
            </div>
            @endif
            @if ($social)
            <nav class="socials-top" aria-label="{{ $t('social') }}">
                @foreach ($social as $s)
                <a href="{{ $s['url'] }}" target="_blank" rel="noopener" data-track="social:{{ $s['id'] }}" aria-label="{{ $socialNames[$s['id']] }}{{ $s['handle'] ? ' '.$s['handle'] : '' }}">@include('tap.icon', ['name' => $s['id']])</a>
                @endforeach
            </nav>
            @endif
            @if ($heroBg)</div>@endif
        </div>
    </div>
</header>

<main><div class="wrap">
@foreach ($blocks as $block)
    @if ($block === 'menu' && $menuSections)
    @include('tap.menu-inline')

    @elseif ($block === 'events' && $series)
    @include('tap.events')

    @elseif ($block === 'menu' && $menuUrl)
    <a class="menu-cta" href="{{ $menuUrl }}" data-track="menu">
        <span class="ic">@include('tap.icon', ['name' => 'menu'])</span>
        <span><b><x-tr :text="$restaurant->text('menu_title')" /></b><small><x-tr :text="$restaurant->text('menu_sub')" /></small></span>
        <span class="go">@include('tap.icon', ['name' => 'arrow'])</span>
    </a>

    @elseif ($block === 'survey' && $survey)
    @include('tap.survey')

    @elseif ($block === 'reviews')
    {{-- Always shown, whatever the diner answers in the survey: no review gating (Google policy, FTC rule). --}}
    <section class="section" id="reviews" aria-labelledby="h-reviews">
        <h2 id="h-reviews"><x-tr :text="$restaurant->text('reviews_title')" /></h2>
        <p class="intro"><x-tr :text="$restaurant->text('reviews_sub')" /></p>
        <div class="links">
            @foreach ($reviews as $site => $url)
            <a class="link" href="{{ $url }}" target="_blank" rel="noopener" data-review="{{ $site }}" data-track="review:{{ $site }}">
                <span class="ic">@include('tap.icon', ['name' => $site])</span>
                <span><b>{{ $reviewNames[$site] ?? ucfirst($site) }}</b><small><x-tr k="tap.review_cta" /></small></span>
                <span class="go">@include('tap.icon', ['name' => 'arrow'])</span>
            </a>
            @endforeach
            @include('tap.manager')
        </div>
    </section>

    @elseif ($block === 'branches' && $branches->count())
    <section class="section" id="branches" aria-labelledby="h-branches">
        <h2 id="h-branches"><x-tr :text="$restaurant->text('branches_title')" /></h2>
        @php($sub = $restaurant->text('branches_sub'))
        @if ($sub['es'] !== '')<p class="intro"><x-tr :text="$sub" /></p>@endif
        <div class="branches">
            @foreach ($branches as $b)
            <div class="branch">
                <div class="branch-head">
                    <h3>{{ $b->name }}</h3>
                    @if ($branch && $b->id === $branch->id && $branches->count() > 1)<span class="here"><x-tr k="tap.branch_here" /></span>@endif
                </div>
                @if ($b->address)<p><x-tr :text="$b->address" /></p>@endif
                <div class="actions">
                    @if ($b->directionsUrl())
                    <a class="act" href="{{ $b->directionsUrl() }}" target="_blank" rel="noopener" data-track="directions:{{ $b->slug }}">@include('tap.icon', ['name' => 'pin'])<x-tr k="tap.directions" /></a>
                    @endif
                    @if ($b->phone)
                    <a class="act" href="tel:{{ preg_replace('/[^0-9+]/', '', $b->phone) }}" data-track="call:{{ $b->slug }}">@include('tap.icon', ['name' => 'phone'])<x-tr k="tap.call" /></a>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </section>

    @elseif ($block === 'wifi' && $wifi)
    <section class="section" id="wifi" aria-labelledby="h-wifi">
        <h2 id="h-wifi"><x-tr k="tap.wifi_title" /></h2>
        <div class="wifi">
            <div class="wifi-row"><span><x-tr k="tap.wifi_network" /></span><b>{{ $wifi['ssid'] }}</b></div>
            @if ($wifi['password'] !== '')
            <div class="wifi-row"><span><x-tr k="tap.wifi_password" /></span><b id="wifi-pass">{{ $wifi['password'] }}</b>
                <button type="button" class="copy" id="wifi-copy" data-track="wifi"><x-tr k="tap.copy" /></button></div>
            @endif
        </div>
    </section>
    @endif
@endforeach
</div></main>

<footer>
    @if (! empty($branding['footer_art']))<div class="sea-strip" aria-hidden="true"></div>@endif
    <div class="wrap">
        @if (is_array($script) && count($script) === 2)
        <div class="script">{{ $script[0] }} <span>{{ $script[1] }}</span></div>
        @endif
        @if ($social)
        <ul class="socials-foot" aria-label="{{ $t('social') }}">
            @foreach ($social as $s)
            <li><a href="{{ $s['url'] }}" target="_blank" rel="noopener" data-track="social:{{ $s['id'] }}">@include('tap.icon', ['name' => $s['id']])<span>{{ $socialNames[$s['id']] }}</span>@if ($s['handle'])<span class="handle">{{ $s['handle'] }}</span>@endif</a></li>
            @endforeach
        </ul>
        @endif
        <p class="fine"><x-tr k="tap.footer_by" /> <a href="https://marketingsunflower.com" target="_blank" rel="noopener">Marketing Sunflower</a></p>
        <p class="fine"><a id="privacy-link" href="{{ $privacyUrl }}?lang={{ $locale }}"><x-tr k="tap.privacy" /></a></p>
    </div>
</footer>

<script>
(function () {
  var seg = document.getElementById('lang-seg');
  function apply(lang) {
    document.documentElement.lang = lang;
    document.querySelectorAll('[data-es]').forEach(function (el) { el.textContent = el.getAttribute('data-' + lang); });
    document.querySelectorAll('[data-ph-es]').forEach(function (el) { el.placeholder = el.getAttribute('data-ph-' + lang); });
    document.querySelectorAll('#lang-seg [data-lang]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.lang === lang ? 'true' : 'false'); });
    var p = document.getElementById('privacy-link');
    if (p) p.href = p.href.replace(/lang=\w+/, 'lang=' + lang);
    document.cookie = '{{ \App\Support\TapLocale::COOKIE }}=' + lang + ';path=/;max-age=31536000;SameSite=Lax';
  }
  if (seg) seg.addEventListener('click', function (e) {
    var b = e.target.closest('[data-lang]');
    if (b && b.getAttribute('aria-pressed') !== 'true') apply(b.dataset.lang);
  });
  // ---- Survey and "tell the manager" ----
  var TOKEN = @json($token);
  var PREVIEW = @json($preview);
  // Put this visit's id in the address, so a reload continues the visit instead of counting a new one.
  var VISIT = @json($visitId ?? null);
  if (VISIT && window.history && history.replaceState) {
    try {
      var u = new URL(location.href);
      if (u.searchParams.get('v') !== VISIT) { u.searchParams.set('v', VISIT); history.replaceState(history.state, '', u.toString()); }
    } catch (x) {}
  }
  var URLS = { answers: @json(url('/s/answers')), manager: @json(url('/s/manager')) };
  function post(url, body) {
    if (PREVIEW) return Promise.resolve({ ok: true });
    return fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify(Object.assign({ token: TOKEN }, body)) })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); });
  }
  function show(el, on) { if (el) el.hidden = !on; }
  function beacon(url, data) {
    var body = JSON.stringify(data);
    if (!(navigator.sendBeacon && navigator.sendBeacon(url, new Blob([body], { type: 'application/json' })))) {
      try { fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: body, keepalive: true }); } catch (x) {}
    }
  }

  // Anonymous phone id: a random value kept in this browser's storage (no cookie, no name; see
  // /privacidad). The server stores only a salted hash. It lets the reports spot one phone
  // clicking the review buttons on one waiter's cards visit after visit.
  var DEVICE = null;
  try {
    DEVICE = localStorage.getItem('tf_d');
    if (!/^[a-f0-9]{32}$/.test(DEVICE || '')) {
      var a = new Uint8Array(16); crypto.getRandomValues(a);
      DEVICE = Array.prototype.map.call(a, function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
      localStorage.setItem('tf_d', DEVICE);
    }
  } catch (x) { DEVICE = null; }
  if (DEVICE && !PREVIEW) beacon(@json(url('/s/device')), { token: TOKEN, d: DEVICE });

  // Clicks are counted with a beacon: the link itself stays a plain, direct link.
  document.addEventListener('click', function (e) {
    var el = e.target.closest('[data-track]'); if (!el || PREVIEW) return;
    beacon(@json(url('/s/event')), { token: TOKEN, target: el.getAttribute('data-track'), d: DEVICE });
  });

  var survey = document.querySelector('.survey');
  if (survey) {
    var mainStep = survey.querySelector('[data-step=main]');
    var followStep = survey.querySelector('[data-step=followup]');
    var doneEl = survey.querySelector('[data-step=done]');
    var errEl = survey.querySelector('[data-error]');
    function finish() { show(mainStep, false); show(followStep, false); show(errEl, false); show(doneEl, true); }
    function afterMain() {
      var open = mainStep ? mainStep.querySelectorAll('.q:not([data-answered])').length : 0;
      if (open) return;
      if (followStep) { show(mainStep, false); show(followStep, true); } else finish();
    }
    // The picked option of a multiple choice question, or null.
    function choice(q) {
      var r = q.querySelector('input[type=radio]:checked'); if (!r) return null;
      var a = { q: +q.dataset.q, v: r.value }, o = q.querySelector('[data-other-input]');
      if (r.hasAttribute('data-other') && o && o.value.trim()) a.other = o.value.trim();
      return a;
    }
    // Picking "Otro" opens its text box.
    survey.addEventListener('change', function (e) {
      var radio = e.target.closest('input[type=radio]'); if (!radio) return;
      var q = radio.closest('.q'), other = q.querySelector('[data-other-input]'), send = q.querySelector('[data-action=send-one]');
      if (other) { show(other, radio.hasAttribute('data-other')); if (radio.hasAttribute('data-other')) other.focus(); }
      if (send) { send.disabled = false; show(send.parentNode, true); }
    });
    // Multiple choice among the main questions: its own Send / Skip.
    if (mainStep) mainStep.addEventListener('click', function (e) {
      var b = e.target.closest('[data-action]'); if (!b) return;
      var q = b.closest('.q');
      function answered() { show(errEl, false); show(b.parentNode, false); q.setAttribute('data-answered', ''); afterMain(); }
      if (b.dataset.action === 'skip-one') { answered(); return; }
      var a = choice(q); if (!a) return;
      b.disabled = true;
      post(URLS.answers, { answers: [a] }).then(answered).catch(function () { show(errEl, true); }).then(function () { b.disabled = false; });
    });
    // Rating and yes/no main questions: each tap is saved right away.
    if (mainStep) mainStep.addEventListener('click', function (e) {
      var b = e.target.closest('button[data-v]'); if (!b) return;
      var q = b.closest('.q');
      q.querySelectorAll('button[data-v]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
      var v = q.dataset.type === 'rating' ? +b.dataset.v : b.dataset.v;
      post(URLS.answers, { answers: [{ q: +q.dataset.q, v: v }] })
        .then(function () { show(errEl, false); q.setAttribute('data-answered', ''); afterMain(); })
        .catch(function () { show(errEl, true); });
    });
    if (followStep) {
      followStep.addEventListener('click', function (e) {
        var b = e.target.closest('button[data-v]');
        if (b) b.closest('.q').querySelectorAll('button[data-v]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
      });
      followStep.querySelector('[data-action=skip]').addEventListener('click', finish);
      followStep.querySelector('[data-action=send]').addEventListener('click', function () {
        var answers = [];
        followStep.querySelectorAll('.q').forEach(function (q) {
          var id = +q.dataset.q, t = q.dataset.type;
          if (t === 'choice') {
            var a = choice(q); if (a) answers.push(a);
          } else if (t === 'text') {
            var txt = q.querySelector('[data-input]').value.trim(); if (txt) answers.push({ q: id, v: txt });
          } else {
            var p = q.querySelector('button[aria-pressed=true]');
            if (p) answers.push({ q: id, v: t === 'rating' ? +p.dataset.v : p.dataset.v });
          }
        });
        if (!answers.length) { finish(); return; }
        var btn = this; btn.disabled = true;
        post(URLS.answers, { answers: answers }).then(finish).catch(function () { show(errEl, true); }).then(function () { btn.disabled = false; });
      });
    }
  }

  var mOpen = document.querySelector('.manager-open'), mForm = document.getElementById('manager-form');
  if (mOpen && mForm) {
    mOpen.addEventListener('click', function () {
      var on = mForm.hidden; show(mForm, on); mOpen.setAttribute('aria-expanded', on ? 'true' : 'false');
      if (on) mForm.querySelector('textarea').focus();
    });
    mForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var f = mForm.elements, msg = f.message.value.trim();
      if (!msg) { f.message.focus(); return; }
      var btn = mForm.querySelector('button[type=submit]'); btn.disabled = true;
      post(URLS.manager, { message: msg, name: f.name.value, phone: f.phone.value, email: f.email.value, website: f.website.value })
        .then(function () { show(mForm, false); show(mOpen, false); show(document.getElementById('manager-done'), true); })
        .catch(function () { show(mForm.querySelector('[data-error]'), true); })
        .then(function () { btn.disabled = false; });
    });
  }

  var copy = document.getElementById('wifi-copy');
  if (copy && navigator.clipboard) copy.addEventListener('click', function () {
    navigator.clipboard.writeText(document.getElementById('wifi-pass').textContent).then(function () {
      var s = copy.querySelector('[data-es]'), lang = document.documentElement.lang;
      s.textContent = lang === 'en' ? @json(__('tap.copied', [], 'en')) : @json(__('tap.copied', [], 'es'));
    });
  });
})();
</script>
</body>
</html>
