@extends('admin.layout')
@section('title', 'Imprimir tarjetas')
@section('head')
.sides{display:flex;gap:1rem;flex-wrap:wrap}
.sides figure{margin:0;width:min(15rem,100%)}
.sides img{width:100%;display:block;border-radius:10px;box-shadow:var(--shadow)}
.sides figcaption{font-size:.82rem;color:var(--muted);margin-top:.35rem;text-align:center}
.editor{display:flex;gap:1.25rem;flex-wrap:wrap;align-items:flex-start}
.stage{position:relative;width:min(20rem,100%);container-type:inline-size;user-select:none;flex:none}
.stage>img{width:100%;display:block;border-radius:6px}
.box{position:absolute;outline:2px dashed #ff2d7a;background:rgba(255,45,122,.1);cursor:move;touch-action:none;display:flex;align-items:center;white-space:nowrap;line-height:1}
.box.qr{background:rgba(255,255,255,.92);color:#222;justify-content:center;font-weight:700;aspect-ratio:1}
.box i{position:absolute;right:-7px;bottom:-7px;width:14px;height:14px;border-radius:50%;background:#ff2d7a;cursor:nwse-resize}
.controls{flex:1 1 16rem}
.controls input[type=color]{height:2.5rem;padding:.2rem}
@endsection
@section('content')
<h1>Imprimir tarjetas</h1>

@unless ($worksHere)
<div class="error" role="alert"><span>Este es un servidor de pruebas: las tarjetas apuntan a <code>{{ $baseUrl }}</code>, donde los códigos de aquí pueden no existir. Úselo para revisar el diseño; para mandar a imprenta, descargue el PDF en producción.</span></div>
@endunless

@if (! $template)
<section>
    <h2>Todavía no hay diseño de tarjeta</h2>
    <p class="muted">Suba abajo el arte del diseñador (frente y reverso), dejando en blanco el lugar del nombre, del QR y del código.</p>
</section>
@else
<section>
    <h2>Tarjetas con mesero</h2>
    @if ($cards->isEmpty())
        @if ($restaurant->hasModule('waiters'))
        <p class="muted">Ninguna tarjeta tiene mesero todavía. Agregue meseros y deles una tarjeta en <a href="{{ route('admin.team', $restaurant) }}">Meseros</a>.</p>
        @else
        <p class="muted">{{ $restaurant->name }} no tiene el módulo Meseros: sus tarjetas son de la sucursal y no llevan nombre. Este diseño con nombre es para restaurantes con meseros.</p>
        @endif
    @else
        <form method="get" action="{{ route('admin.print.pdf', $restaurant) }}">
            <table>
                <thead><tr><th style="width:2rem"><input type="checkbox" id="all" checked aria-label="Todas"></th><th>Mesero</th><th>Sucursal</th><th>Código</th><th></th></tr></thead>
                <tbody>
                @foreach ($cards as $c)
                    <tr>
                        <td><input type="checkbox" class="pick" name="codes[]" value="{{ $c->code }}" checked aria-label="Imprimir {{ $c->waiter->name }}"></td>
                        <td>{{ $c->waiter->name }}</td>
                        <td>{{ $c->branch?->name ?? '—' }}</td>
                        <td class="mono">{{ $c->code }}</td>
                        <td style="text-align:right;white-space:nowrap">
                            <button type="button" class="small secondary see" data-src="{{ route('admin.print.preview', [$restaurant, 'reverso', 'code' => $c->code]) }}">Ver</button>
                            <a class="btn small secondary" href="{{ route('admin.print.pdf', [$restaurant, 'codes' => [$c->code]]) }}">PDF</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <p class="inline" style="margin:1rem 0 0"><button type="submit">Descargar PDF para imprenta</button> <span class="muted">Frente y reverso por tarjeta, {{ rtrim(rtrim(number_format($template->widthMm, 1), '0'), '.') }} × {{ rtrim(rtrim(number_format($template->heightMm(), 1), '0'), '.') }} mm con sangrado.</span></p>
        </form>
    @endif
</section>

<section>
    <h2>Vista previa</h2>
    <div class="sides">
        <figure><img src="{{ route('admin.print.preview', [$restaurant, 'frente']) }}" alt="Frente de la tarjeta"><figcaption>Frente</figcaption></figure>
        <figure><img id="backview" src="{{ route('admin.print.preview', array_filter([$restaurant, 'reverso', 'code' => $cards->first()?->code])) }}" alt="Reverso de la tarjeta"><figcaption>Reverso, tal como se imprime</figcaption></figure>
    </div>
</section>

<section>
    <h2>Posiciones</h2>
    <p class="muted">Arrastre cada recuadro a su lugar. El punto de la esquina cambia el tamaño. Guarde para ver el resultado en la vista previa.</p>
    <form method="post" action="{{ route('admin.print.layout', $restaurant) }}">
        @csrf
        <div class="editor">
            <div class="stage" id="stage">
                <img src="{{ route('admin.print.preview', [$restaurant, 'arte']) }}" alt="Reverso sin datos" draggable="false">
                <div class="box" data-field="name">Nombre<i></i></div>
                <div class="box qr" data-field="qr">QR<i></i></div>
                <div class="box" data-field="code">ABC234<i></i></div>
            </div>
            <div class="controls">
                @foreach (['name' => 'Nombre del mesero', 'code' => 'Código impreso'] as $key => $label)
                    @php($f = $template->fields[$key])
                    <fieldset>
                        <legend>{{ $label }}</legend>
                        <div class="grid2">
                            <div><label>Letra</label><select name="fields[{{ $key }}][font]">@foreach (\App\Support\CardTemplate::FONTS as $id => $font)<option value="{{ $id }}" @selected($f['font'] === $id)>{{ $font['label'] }}</option>@endforeach</select></div>
                            <div><label>Color</label><input type="color" name="fields[{{ $key }}][color]" value="{{ $f['color'] }}"></div>
                            <div><label>Alineación</label><select name="fields[{{ $key }}][align]"><option value="center" @selected($f['align'] === 'center')>Centrado</option><option value="left" @selected($f['align'] === 'left')>Izquierda</option></select></div>
                        </div>
                    </fieldset>
                @endforeach
                @foreach ($template->fields as $key => $f)
                    @foreach (['x', 'y', 'w', 'h'] as $k)
                        @isset($f[$k])<input type="hidden" name="fields[{{ $key }}][{{ $k }}]" id="f-{{ $key }}-{{ $k }}" value="{{ $f[$k] }}">@endisset
                    @endforeach
                @endforeach
                <button type="submit">Guardar posiciones</button>
            </div>
        </div>
    </form>
</section>
@endif

<section>
    <h2>{{ $template ? 'Cambiar el diseño' : 'Subir diseño' }}</h2>
    <form method="post" action="{{ route('admin.print.upload', $restaurant) }}" enctype="multipart/form-data">
        @csrf
        <div class="row">
            <div><label for="front">Frente (JPG o PNG)</label><input id="front" type="file" name="front" accept="image/jpeg,image/png" required></div>
            <div><label for="back">Reverso, sin nombre, QR ni código</label><input id="back" type="file" name="back" accept="image/jpeg,image/png" required></div>
            <div style="flex:0 1 9rem"><label for="width_mm">Ancho con sangrado (mm)</label><input id="width_mm" type="number" name="width_mm" step="0.1" min="30" max="150" value="{{ old('width_mm', $template?->widthMm ?? 46) }}" required></div>
            <div style="flex:0 0 auto"><button type="submit" class="secondary">Subir</button></div>
        </div>
        <p class="muted">Exporte a 600 dpi (una tarjeta de 46 mm de ancho mide unos 1090 píxeles), incluyendo el sangrado. El alto sale de las proporciones de la imagen.</p>
    </form>
    @if ($customised)
    <form method="post" action="{{ route('admin.print.reset', $restaurant) }}" onsubmit="return confirm('¿Quitar los cambios del diseño de tarjeta?')">
        @csrf
        <button type="submit" class="small secondary">{{ $hasBuiltIn ? 'Restaurar diseño original' : 'Quitar diseño' }}</button>
    </form>
    @endif
</section>

<script>
(() => {
    const all = document.getElementById('all');
    all?.addEventListener('change', () => document.querySelectorAll('.pick').forEach(c => c.checked = all.checked));
    document.querySelectorAll('.see').forEach(b => b.addEventListener('click', () => {
        const img = document.getElementById('backview');
        img.src = b.dataset.src;
        img.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }));

    const stage = document.getElementById('stage');
    if (!stage) return;
    const input = (f, k) => document.getElementById(`f-${f}-${k}`);
    const get = (f, k) => parseFloat(input(f, k).value);
    const set = (f, k, v) => input(f, k).value = v.toFixed(4);
    const clamp = (v, lo, hi) => Math.min(hi, Math.max(lo, v));
    const families = { 'kaushan': '"Segoe Script", cursive', 'montserrat-bold': 'sans-serif', 'montserrat': 'sans-serif' };

    function draw(box) {
        const f = box.dataset.field, s = box.style;
        s.left = get(f, 'x') * 100 + '%';
        s.top = get(f, 'y') * 100 + '%';
        s.width = get(f, 'w') * 100 + '%';
        if (f === 'qr') return;
        s.height = get(f, 'h') * 100 + '%';
        s.fontSize = (get(f, 'h') * stage.clientHeight) + 'px';
        const form = stage.closest('form');
        s.color = form[`fields[${f}][color]`].value;
        s.justifyContent = form[`fields[${f}][align]`].value === 'left' ? 'flex-start' : 'center';
        s.fontFamily = families[form[`fields[${f}][font]`].value];
        s.fontWeight = 700;
    }
    const boxes = [...stage.querySelectorAll('.box')];
    const redraw = () => boxes.forEach(draw);

    boxes.forEach(box => box.addEventListener('pointerdown', e => {
        e.preventDefault();
        const f = box.dataset.field, resize = e.target.tagName === 'I';
        const W = stage.clientWidth, H = stage.clientHeight;
        const start = { x: get(f, 'x'), y: get(f, 'y'), w: get(f, 'w'), h: f === 'qr' ? 0 : get(f, 'h') };
        box.setPointerCapture(e.pointerId);
        const move = m => {
            const dx = (m.clientX - e.clientX) / W, dy = (m.clientY - e.clientY) / H;
            if (resize) {
                set(f, 'w', clamp(start.w + dx, .05, 1 - start.x));
                if (f !== 'qr') set(f, 'h', clamp(start.h + dy, .01, .3));
            } else {
                set(f, 'x', clamp(start.x + dx, 0, 1 - start.w));
                set(f, 'y', clamp(start.y + dy, 0, .98));
            }
            draw(box);
        };
        box.addEventListener('pointermove', move);
        box.addEventListener('pointerup', () => box.removeEventListener('pointermove', move), { once: true });
    }));

    stage.closest('form').addEventListener('input', redraw);
    addEventListener('resize', redraw);
    const art = stage.querySelector('img');
    art.complete ? redraw() : art.addEventListener('load', redraw);
})();
</script>
@endsection
