{{-- Menu on the page itself (restaurants.content.menu, see App\Support\RestaurantContent).
     Tabs per section; without JavaScript every section shows, one after the other. --}}
<style>
.mn-tabs { display: flex; gap: 8px; overflow-x: auto; margin: 14px -16px 0; padding: 2px 16px 6px; scrollbar-width: none; scroll-snap-type: x proximity; scroll-padding-inline: 16px; }
.mn-tabs::-webkit-scrollbar { display: none; }
.mn-tabs button { flex: none; scroll-snap-align: start; border: 0; border-radius: 999px; min-height: 40px; padding: 9px 16px; background: var(--chip); color: var(--ink);
  font: 700 .92rem/1 var(--body); cursor: pointer; -webkit-tap-highlight-color: transparent; transition: background-color .15s, color .15s; }
.mn-tabs button[aria-selected="true"] { background: var(--sun); color: var(--sun-ink); }
html:not(.no-js) .mn-sec:not(.on) { display: none; }
html:not(.no-js) .mn-sec > h3 { display: none; }
.mn-sec > h3 { margin: 18px 0 0; font: 700 1.3rem/1.2 var(--display); }
.mn-note { margin: 12px 0 0; color: var(--muted); font-size: .88rem; }
.mn-list { list-style: none; margin: 12px 0 0; padding: 0; display: grid; gap: 10px; }
.mn-item { display: flex; gap: 12px; align-items: flex-start; padding: 10px; border-radius: 16px; background: var(--surface); box-shadow: var(--shadow); }
.mn-item img { width: 78px; height: 78px; border-radius: 12px; object-fit: cover; flex: none; background: var(--chip); }
.mn-txt { flex: 1; min-width: 0; padding: 2px 0; }
.mn-top { display: flex; align-items: baseline; gap: 10px; }
.mn-top b { font: 700 1.12rem/1.2 var(--display); }
.mn-price { margin-left: auto; flex: none; font: 700 1.05rem/1.2 var(--display); color: var(--accent); }
.mn-txt p { margin: 3px 0 0; color: var(--muted); font-size: .88rem; line-height: 1.4; }
.mn-tag { display: inline-block; margin-top: 6px; font: 700 .7rem/1 var(--body); letter-spacing: .06em; text-transform: uppercase; padding: 5px 8px; border-radius: 999px; background: var(--sun); color: var(--sun-ink); }
.mn-item.out { opacity: .62; }
.mn-out { display: inline-block; margin-top: 6px; margin-right: 6px; font: 700 .7rem/1 var(--body); letter-spacing: .06em; text-transform: uppercase; padding: 5px 8px; border-radius: 999px; background: var(--chip); color: var(--muted); }
.mn-full { display: inline-flex; align-items: center; gap: 6px; margin-top: 14px; font-weight: 700; color: var(--accent); }
.mn-full svg { width: 16px; height: 16px; }
</style>
<section class="section mn" id="menu" aria-labelledby="h-menu">
    <h2 id="h-menu"><x-tr :text="$restaurant->text('menu_heading')" /></h2>
    @if (count($menuSections) > 1)
    <div class="mn-tabs js-only" role="tablist" aria-labelledby="h-menu">
        @foreach ($menuSections as $i => $sec)
        <button type="button" role="tab" id="mt-{{ $sec['id'] }}" aria-controls="mn-{{ $sec['id'] }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" data-mn="{{ $sec['id'] }}" data-track="menu_section:{{ $sec['id'] }}"><x-tr :text="$sec['title']" /></button>
        @endforeach
    </div>
    @endif
    @foreach ($menuSections as $i => $sec)
    <div class="mn-sec mn-tone-{{ $i % 4 }}{{ $i === 0 ? ' on' : '' }}" id="mn-{{ $sec['id'] }}" @if (count($menuSections) > 1) role="tabpanel" aria-labelledby="mt-{{ $sec['id'] }}" @endif>
        <h3><x-tr :text="$sec['title']" /></h3>
        @if ($sec['note'])<p class="mn-note"><x-tr :text="$sec['note']" /></p>@endif
        <ul class="mn-list">
            @foreach ($sec['items'] as $item)
            <li class="mn-item{{ $item['sold_out'] ? ' out' : '' }}">
                @if ($item['photo'])<img src="{{ $item['photo'] }}" alt="" width="78" height="78" loading="lazy" decoding="async">@endif
                <div class="mn-txt">
                    <div class="mn-top"><b><x-tr :text="$item['name']" /></b>@if ($item['price'])<span class="mn-price">{{ $item['price'] }}</span>@endif</div>
                    @if ($item['desc'])<p><x-tr :text="$item['desc']" /></p>@endif
                    @if ($item['sold_out'])<span class="mn-out"><x-tr k="tap.menu_sold_out" /></span>@endif
                    @if ($item['tag'])<span class="mn-tag"><x-tr :text="$item['tag']" /></span>@endif
                </div>
            </li>
            @endforeach
        </ul>
    </div>
    @endforeach
    @if ($menuUrl)
    <a class="mn-full" href="{{ $menuUrl }}" data-track="menu"><x-tr k="tap.menu_full" />@include('tap.icon', ['name' => 'arrow'])</a>
    @endif
</section>
<script>
(function () {
  var tabs = document.querySelectorAll('.mn-tabs [data-mn]');
  tabs.forEach(function (t) {
    t.addEventListener('click', function () {
      tabs.forEach(function (o) {
        var on = o === t;
        o.setAttribute('aria-selected', on ? 'true' : 'false');
        document.getElementById('mn-' + o.getAttribute('data-mn')).classList.toggle('on', on);
      });
    });
  });
})();
</script>
