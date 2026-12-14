{{-- Event series (restaurants.content.events, see App\Support\RestaurantContent), e.g. Santa Hamburguesa's
     "Santo Palomazo": a guest chef every Sunday. The next edition on a dark stage, then the collection of past
     editions (newest first) as a catalogue; each card opens a detail sheet. --}}
@php
    $evShown = 6;   // cards before "see the whole collection"
    $evNo = fn ($e) => $e['no'] ? str_pad((string) $e['no'], 2, '0', STR_PAD_LEFT) : '';
@endphp
<style>
.ev-stage { margin-top: 16px; border-radius: 22px; padding: 22px 18px 18px; background: var(--band); color: var(--band-ink); position: relative; overflow: hidden; isolation: isolate; box-shadow: var(--shadow); }
.ev-stage::before { content: ""; position: absolute; inset: -40% -30% auto; height: 120%; z-index: -1;
  background: radial-gradient(closest-side, color-mix(in srgb, var(--sun) 26%, transparent), transparent 70%); }
.ev-kicker { margin: 0; font: 700 .72rem/1.3 var(--body); letter-spacing: .22em; text-transform: uppercase; color: var(--fin); }
.ev .ev-title { margin: 6px 0 0; font: 400 clamp(2.4rem, 12vw, 3.1rem)/.95 var(--display); text-transform: uppercase; letter-spacing: .01em; color: var(--sun);
  text-shadow: 0 0 6px color-mix(in srgb, var(--sun) 70%, transparent), 0 0 22px color-mix(in srgb, var(--sun) 55%, transparent), 0 0 48px color-mix(in srgb, var(--sun) 35%, transparent); }
.ev-intro { margin: 10px 0 0; color: var(--band-muted); font-size: .95rem; }
.ev-sample { display: inline-block; margin-top: 12px; padding: 6px 10px; border-radius: 10px; font-size: .78rem; line-height: 1.35;
  background: rgb(255 255 255 / .07); border: 1px dashed rgb(255 255 255 / .28); color: var(--band-muted); }
.ev-next { margin-top: 16px; border-radius: 16px; background: rgb(255 255 255 / .06); border: 1px solid rgb(255 255 255 / .14); overflow: hidden; }
.ev-next img { display: block; width: 100%; aspect-ratio: 16 / 9; object-fit: cover; }
.ev-next-body { padding: 14px 16px 16px; display: grid; gap: 6px; }
.ev-next-top { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.ev-pill { font: 800 .7rem/1 var(--body); letter-spacing: .12em; text-transform: uppercase; padding: 6px 9px; border-radius: 999px; background: var(--sun); color: var(--sun-ink); }
.ev-no { font: 700 .8rem/1 var(--body); letter-spacing: .1em; color: var(--fin); }
.ev-when { margin: 4px 0 0; font: 700 1.05rem/1.25 var(--body); }
.ev-burger { margin: 2px 0 0; font: 400 1.9rem/1 var(--display); text-transform: uppercase; }
.ev-chef { margin: 0; color: var(--band-muted); }
.ev-chef b, .ev-chef a { color: var(--band-ink); font-weight: 700; }
.ev-desc { margin: 2px 0 0; color: var(--band-muted); font-size: .92rem; }
.ev-tags { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 4px; }
.ev-tags span { font-size: .78rem; font-weight: 600; padding: 5px 9px; border-radius: 999px; background: rgb(255 255 255 / .09); }

.ev-lib-head { display: flex; align-items: baseline; gap: 10px; margin-top: 22px; }
.ev-lib-head h3 { margin: 0; font: 600 1.75rem/1.05 var(--display); text-transform: uppercase; }
.ev-lib-head > span { margin-left: auto; color: var(--muted); font-size: .86rem; }
.ev-lib { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-top: 12px; }
html:not(.no-js) .ev-lib:not(.all) .ev-card.more { display: none; }
.ev-card { display: block; width: 100%; padding: 0; border: 0; text-align: left; font: inherit; color: var(--ink); background: var(--surface); border-radius: 16px; overflow: hidden;
  box-shadow: var(--shadow); cursor: pointer; -webkit-tap-highlight-color: transparent; transition: transform .12s; }
.ev-card:active { transform: scale(.97); }
.ev-cover { position: relative; display: grid; place-items: center; aspect-ratio: 1; overflow: hidden; background: var(--cv-bg); color: var(--cv-ink); }
.ev-cover img { width: 100%; height: 100%; object-fit: cover; }
.ev-cover .big { font: 400 5.2rem/.8 var(--display); letter-spacing: -.02em; color: transparent; -webkit-text-stroke: 2px var(--cv-ink); opacity: .9; }
.ev-cover .name { position: absolute; left: 10px; right: 10px; bottom: 10px; font: 400 1.05rem/1 var(--display); text-transform: uppercase; color: var(--cv-ink); }
.ev-cover .stamp { position: absolute; top: 9px; left: 10px; font: 800 .62rem/1 var(--body); letter-spacing: .14em; color: var(--cv-ink); opacity: .85; }
.ev-cover img + .stamp { color: #fff; text-shadow: 0 1px 4px rgb(0 0 0 / .6); }
.cv-0 { --cv-bg: var(--sun); --cv-ink: var(--sun-ink); }
.cv-1 { --cv-bg: var(--fin); --cv-ink: #17130c; }
.cv-2 { --cv-bg: var(--band); --cv-ink: var(--sun); }
.cv-3 { --cv-bg: var(--chip); --cv-ink: var(--ink); }
.ev-cap { display: grid; gap: 2px; padding: 10px 12px 12px; }
.ev-cap small { color: var(--muted); font-size: .74rem; font-weight: 600; letter-spacing: .02em; }
.ev-cap b { font: 700 1rem/1.15 var(--display); }
.ev-cap em { font-style: normal; color: var(--muted); font-size: .84rem; }
.ev-more { margin-top: 14px; width: 100%; }

dialog.ev-sheet { width: min(30rem, calc(100vw - 24px)); max-height: calc(100dvh - 24px); padding: 0; border: 0; border-radius: 22px; background: var(--surface); color: var(--ink); box-shadow: 0 20px 60px rgb(0 0 0 / .45); overflow: auto; }
dialog.ev-sheet::backdrop { background: rgb(0 0 0 / .6); backdrop-filter: blur(3px); -webkit-backdrop-filter: blur(3px); }
.ev-sheet .ev-cover { aspect-ratio: 16 / 10; }
.ev-sheet .ev-cover .big { font-size: 7rem; }
.ev-sheet-body { padding: 16px 18px 20px; display: grid; gap: 8px; }
.ev-sheet h3 { margin: 0; font: 400 2rem/1 var(--display); text-transform: uppercase; }
.ev-sheet .meta { margin: 0; color: var(--muted); font-size: .86rem; font-weight: 600; }
.ev-sheet .ev-chef { color: var(--muted); }
.ev-sheet .ev-chef b, .ev-sheet .ev-chef a { color: var(--ink); }
.ev-sheet .ev-desc { color: var(--ink); }
.ev-sheet .ev-tags span { background: var(--chip); }
.ev-x { position: absolute; top: 10px; right: 10px; z-index: 1; width: 38px; height: 38px; border-radius: 50%; border: 0; display: grid; place-items: center; cursor: pointer;
  background: rgb(0 0 0 / .55); color: #fff; font: 400 1.4rem/1 var(--body); }
</style>
<section class="section ev" id="{{ $series['id'] }}" aria-labelledby="h-ev">
    <div class="ev-stage">
        @if ($series['kicker'])<p class="ev-kicker"><x-tr :text="$series['kicker']" /></p>@endif
        <h2 class="ev-title" id="h-ev"><x-tr :text="$series['title']" /></h2>
        @if ($series['intro'])<p class="ev-intro"><x-tr :text="$series['intro']" /></p>@endif
        @if ($series['sample'])<p class="ev-sample"><x-tr k="tap.events_sample" /></p>@endif
        @if ($e = $series['next'])
        <article class="ev-next">
            @if ($e['photo'])<img src="{{ $e['photo'] }}" alt="" loading="lazy" decoding="async">@endif
            <div class="ev-next-body">
                <div class="ev-next-top"><span class="ev-pill"><x-tr :text="$series['labels']['next']" /></span>@if ($e['no'])<span class="ev-no"><x-tr k="tap.events_no" /> {{ $evNo($e) }}</span>@endif</div>
                <p class="ev-when"><x-tr :text="$e['when']" />@if ($series['time']) · {{ $series['time']['es'] }}@endif</p>
                <p class="ev-burger"><x-tr :text="$e['burger']" /></p>
                @if ($e['chef'])<p class="ev-chef"><x-tr k="tap.events_by" /> @if ($e['chef_url'])<a href="{{ $e['chef_url'] }}" target="_blank" rel="noopener" data-track="event:chef-{{ $e['no'] }}"><x-tr :text="$e['chef']" /></a>@else<b><x-tr :text="$e['chef']" /></b>@endif @if ($e['chef_note'])· <x-tr :text="$e['chef_note']" />@endif</p>@endif
                @if ($e['desc'])<p class="ev-desc"><x-tr :text="$e['desc']" /></p>@endif
                @if ($e['tags'])<div class="ev-tags">@foreach ($e['tags'] as $tag)<span><x-tr :text="$tag" /></span>@endforeach</div>@endif
            </div>
        </article>
        @endif
    </div>

    @if ($series['past'])
    <div class="ev-lib-head">
        <h3><x-tr :text="$series['labels']['library']" /></h3>
        <span><x-tr k="tap.events_count" :replace="['n' => count($series['past'])]" /></span>
    </div>
    <div class="ev-lib" id="ev-lib">
        @foreach ($series['past'] as $i => $e)
        <button type="button" class="ev-card cv-{{ $i % 4 }}{{ $i >= $evShown ? ' more' : '' }}" data-ev="evd-{{ $i }}" data-track="event:no-{{ $e['no'] ?: $i }}" aria-haspopup="dialog">
            <span class="ev-cover">
                @if ($e['photo'])<img src="{{ $e['photo'] }}" alt="" loading="lazy" decoding="async">
                @else<span class="big" aria-hidden="true">{{ $evNo($e) ?: '★' }}</span><span class="name" aria-hidden="true"><x-tr :text="$e['burger']" /></span>@endif
                <span class="stamp">@if ($e['no'])<x-tr k="tap.events_no" /> {{ $evNo($e) }}@endif</span>
            </span>
            <span class="ev-cap">
                <small><x-tr :text="$e['short']" /></small>
                <b><x-tr :text="$e['burger']" /></b>
                @if ($e['chef'])<em><x-tr :text="$e['chef']" /></em>@endif
            </span>
        </button>
        @endforeach
    </div>
    @if (count($series['past']) > $evShown)
    <button type="button" class="btn ghost ev-more js-only" data-ev-more aria-expanded="false" aria-controls="ev-lib"><span data-ev-label="more"><x-tr k="tap.events_more" /> ({{ count($series['past']) }})</span><span data-ev-label="less" hidden><x-tr k="tap.events_less" /></span></button>
    @endif

    @foreach ($series['past'] as $i => $e)
    <dialog class="ev-sheet cv-{{ $i % 4 }}" id="evd-{{ $i }}" aria-labelledby="evd-{{ $i }}-h">
        <form method="dialog"><button class="ev-x" aria-label="{{ __('tap.events_close') }}">×</button></form>
        <div class="ev-cover">
            @if ($e['photo'])<img src="{{ $e['photo'] }}" alt="" loading="lazy" decoding="async">
            @else<span class="big" aria-hidden="true">{{ $evNo($e) ?: '★' }}</span>@endif
            <span class="stamp">@if ($e['no'])<x-tr k="tap.events_no" /> {{ $evNo($e) }}@endif</span>
        </div>
        <div class="ev-sheet-body">
            <p class="meta"><x-tr :text="$series['title']" /> · <x-tr :text="$e['when']" /></p>
            <h3 id="evd-{{ $i }}-h"><x-tr :text="$e['burger']" /></h3>
            @if ($e['chef'])<p class="ev-chef"><x-tr k="tap.events_by" /> @if ($e['chef_url'])<a href="{{ $e['chef_url'] }}" target="_blank" rel="noopener" data-track="event:chef-{{ $e['no'] }}"><x-tr :text="$e['chef']" /></a>@else<b><x-tr :text="$e['chef']" /></b>@endif @if ($e['chef_note'])· <x-tr :text="$e['chef_note']" />@endif</p>@endif
            @if ($e['desc'])<p class="ev-desc"><x-tr :text="$e['desc']" /></p>@endif
            @if ($e['tags'])<div class="ev-tags">@foreach ($e['tags'] as $tag)<span><x-tr :text="$tag" /></span>@endforeach</div>@endif
        </div>
    </dialog>
    @endforeach
    @endif
</section>
<script>
(function () {
  document.querySelectorAll('.ev-card[data-ev]').forEach(function (b) {
    b.addEventListener('click', function () {
      var d = document.getElementById(b.getAttribute('data-ev'));
      if (d && d.showModal) d.showModal();
    });
  });
  document.querySelectorAll('dialog.ev-sheet').forEach(function (d) {
    d.addEventListener('click', function (e) { if (e.target === d) d.close(); });   // tap outside the sheet closes it
  });
  var more = document.querySelector('[data-ev-more]');
  if (more) more.addEventListener('click', function () {
    var lib = document.getElementById('ev-lib'), all = lib.classList.toggle('all');
    more.setAttribute('aria-expanded', all ? 'true' : 'false');
    more.querySelector('[data-ev-label="more"]').hidden = all;
    more.querySelector('[data-ev-label="less"]').hidden = !all;
  });
})();
</script>
