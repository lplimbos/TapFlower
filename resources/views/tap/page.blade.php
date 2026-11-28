@php
    $t = fn (string $key) => __("tap.{$key}");
    $title = $branding['title'] ?? null;
    $title = is_array($title) ? ($title[$locale] ?? $title['es'] ?? $restaurant->name) : $restaurant->name;
    $socialNames = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'x' => 'X', 'whatsapp' => 'WhatsApp'];
    $reviewNames = ['google' => 'Google', 'tripadvisor' => 'Tripadvisor'];
    $script = $branding['script'] ?? null;
    $logoSize = $branding['logo_size'] ?? [360, 292];
    $heroSize = $branding['hero_size'] ?? [800, 800];
    $heroPos = preg_match('/^[0-9]{1,3}% [0-9]{1,3}%$/', (string) ($branding['hero_position'] ?? '')) ? $branding['hero_position'] : '50% 40%';
    $privacyUrl = url('/privacidad');
@endphp
<!doctype html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<title>{{ $title }}</title>
<meta name="theme-color" content="{{ $branding['colors']['band'] ?? '#163a63' }}">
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
  --sun:#f6b33c; --sun-ink:#2a1c02; --foam:#4fb3c0; --chip:#e2ebf2;
  {!! $cssVars !!}
  --shadow: 0 1px 2px rgb(16 38 63 / .06), 0 6px 18px rgb(16 38 63 / .07);
  --display: {!! $fonts['display'] !!};
  --body: {!! $fonts['body'] !!};
  --script: {!! $fonts['script'] !!};
  --art-h: min(78vw, 420px);
  color-scheme: light;
}
@if ($cssVarsDark !== '')
@media (prefers-color-scheme: dark) {
  :root { {!! $cssVarsDark !!} --shadow: 0 1px 2px rgb(0 0 0 / .3), 0 8px 22px rgb(0 0 0 / .25); color-scheme: dark; }
}
@endif
* { box-sizing: border-box; }
html { -webkit-text-size-adjust: 100%; }
body { margin: 0; background: var(--bg); color: var(--ink); font: 400 1rem/1.5 var(--body); -webkit-font-smoothing: antialiased; }
a { color: inherit; }
svg { display: block; }
:focus-visible { outline: 3px solid var(--sun); outline-offset: 2px; border-radius: 6px; }
.wrap { max-width: 34rem; margin-inline: auto; padding-left: max(16px, env(safe-area-inset-left, 0px)); padding-right: max(16px, env(safe-area-inset-right, 0px)); }
.sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }

/* ---------- Hero ---------- */
.hero { position: relative; background: var(--band); color: var(--band-ink); overflow: hidden; isolation: isolate; padding-top: env(safe-area-inset-top, 0px); }
.hero-art { position: absolute; inset: 0 0 auto 0; height: calc(var(--art-h) + env(safe-area-inset-top, 0px)); z-index: -1; overflow: hidden; }
.hero-art img { width: 100%; height: 100%; object-fit: cover; object-position: {{ $heroPos }}; animation: settle 2.4s cubic-bezier(.2,.7,.2,1) both; }
.hero-art::after { content: ""; position: absolute; inset: 0;
  background: linear-gradient(to bottom, color-mix(in srgb, var(--band) 55%, transparent) 0%, transparent 20%, transparent 42%, color-mix(in srgb, var(--band) 72%, transparent) 70%, var(--band) 96%); }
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
  background: radial-gradient(closest-side, rgb(160 205 240 / .34), rgb(160 205 240 / .12) 60%, transparent); }
.logo-wrap img { width: min(160px, 44vw); height: auto; filter: drop-shadow(0 2px 10px rgb(0 0 0 / .25)); }
.tagline { margin: 0; font: 600 .72rem/1 var(--body); letter-spacing: .3em; color: var(--fin); padding-left: .3em; }
.branch-name { font: 700 1.15rem/1.2 var(--display); }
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
.link .ic { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center; background: var(--chip); color: var(--band); flex: none; }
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
.act svg { width: 18px; height: 18px; color: var(--band); }

.wifi { margin-top: 16px; background: var(--surface); border-radius: 16px; box-shadow: var(--shadow); padding: 14px 16px; display: grid; gap: 10px; }
.wifi-row { display: flex; align-items: center; gap: 10px; }
.wifi-row span { color: var(--muted); font-size: .86rem; min-width: 6.5rem; }
.wifi-row b { font-family: ui-monospace, "SF Mono", Consolas, monospace; font-size: 1rem; word-break: break-all; }
.copy { margin-left: auto; border: 0; border-radius: 999px; background: var(--chip); color: var(--ink); font: 600 .82rem/1 var(--body); padding: 8px 12px; cursor: pointer; }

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

@media (prefers-reduced-motion: reduce) { * { transition: none !important; } .hero-art img { animation: none; } }
</style>
</head>
<body>
<header class="hero">
    @if (! empty($branding['hero_image']))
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
                <img src="{{ $branding['logo'] }}" alt="{{ $restaurant->name }}" width="{{ $logoSize[0] }}" height="{{ $logoSize[1] }}">
                @else
                <span style="font:800 2rem/1 var(--display)">{{ $restaurant->name }}</span>
                @endif
            </h1>
            @if (! empty($branding['tagline']))<p class="tagline">{{ $branding['tagline'] }}</p>@endif
            @if ($branch && $branches->count() > 1)
            <div class="branch-name"><x-tr k="tap.location_tag" :replace="['name' => $branch->name]" /></div>
            @endif
            @if ($social)
            <nav class="socials-top" aria-label="{{ $t('social') }}">
                @foreach ($social as $s)
                <a href="{{ $s['url'] }}" target="_blank" rel="noopener" aria-label="{{ $socialNames[$s['id']] }}{{ $s['handle'] ? ' '.$s['handle'] : '' }}">@include('tap.icon', ['name' => $s['id']])</a>
                @endforeach
            </nav>
            @endif
        </div>
    </div>
</header>

<main><div class="wrap">
@foreach ($blocks as $block)
    @if ($block === 'menu' && $menuUrl)
    <a class="menu-cta" href="{{ $menuUrl }}">
        <span class="ic">@include('tap.icon', ['name' => 'menu'])</span>
        <span><b><x-tr k="tap.menu_title" /></b><small><x-tr k="tap.menu_sub" /></small></span>
        <span class="go">@include('tap.icon', ['name' => 'arrow'])</span>
    </a>

    @elseif ($block === 'reviews' && $reviews)
    {{-- Always shown, whatever the diner answers in the survey: no review gating (Google policy, FTC rule). --}}
    <section class="section" id="reviews" aria-labelledby="h-reviews">
        <h2 id="h-reviews"><x-tr k="tap.reviews_title" /></h2>
        <p class="intro"><x-tr :text="$restaurant->text('reviews_sub')" /></p>
        <div class="links">
            @foreach ($reviews as $site => $url)
            <a class="link" href="{{ $url }}" target="_blank" rel="noopener" data-review="{{ $site }}">
                <span class="ic">@include('tap.icon', ['name' => $site])</span>
                <span><b>{{ $reviewNames[$site] ?? ucfirst($site) }}</b><small><x-tr k="tap.review_cta" /></small></span>
                <span class="go">@include('tap.icon', ['name' => 'arrow'])</span>
            </a>
            @endforeach
        </div>
    </section>

    @elseif ($block === 'branches' && $branches->count())
    <section class="section" id="branches" aria-labelledby="h-branches">
        <h2 id="h-branches"><x-tr k="tap.branches_title" /></h2>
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
                    <a class="act" href="{{ $b->directionsUrl() }}" target="_blank" rel="noopener">@include('tap.icon', ['name' => 'pin'])<x-tr k="tap.directions" /></a>
                    @endif
                    @if ($b->phone)
                    <a class="act" href="tel:{{ preg_replace('/[^0-9+]/', '', $b->phone) }}">@include('tap.icon', ['name' => 'phone'])<x-tr k="tap.call" /></a>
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
                <button type="button" class="copy" id="wifi-copy"><x-tr k="tap.copy" /></button></div>
            @endif
        </div>
    </section>
    @endif
    {{-- "survey" renders here once WP4 lands. --}}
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
            <li><a href="{{ $s['url'] }}" target="_blank" rel="noopener">@include('tap.icon', ['name' => $s['id']])<span>{{ $socialNames[$s['id']] }}</span>@if ($s['handle'])<span class="handle">{{ $s['handle'] }}</span>@endif</a></li>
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
    document.querySelectorAll('#lang-seg [data-lang]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.lang === lang ? 'true' : 'false'); });
    var p = document.getElementById('privacy-link');
    if (p) p.href = p.href.replace(/lang=\w+/, 'lang=' + lang);
    document.cookie = '{{ \App\Support\TapLocale::COOKIE }}=' + lang + ';path=/;max-age=31536000;SameSite=Lax';
  }
  if (seg) seg.addEventListener('click', function (e) {
    var b = e.target.closest('[data-lang]');
    if (b && b.getAttribute('aria-pressed') !== 'true') apply(b.dataset.lang);
  });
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
