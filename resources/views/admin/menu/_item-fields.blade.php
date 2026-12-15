{{-- Dish fields, for "add" ($item null) and "edit". $k makes the ids unique on the page. --}}
@php
    $v = fn ($f, $lang) => is_array($item[$f] ?? null) ? (string) (($item[$f])[$lang] ?? '') : ($lang === 'es' ? (string) ($item[$f] ?? '') : '');
@endphp
<div class="grid2">
    <div><label for="ne{{ $k }}">Nombre</label><input id="ne{{ $k }}" name="name_es" maxlength="80" value="{{ $v('name', 'es') }}" required></div>
    <div><label for="ni{{ $k }}">Nombre en inglés (opcional)</label><input id="ni{{ $k }}" name="name_en" maxlength="80" value="{{ $v('name', 'en') }}"></div>
    <div><label for="de{{ $k }}">Descripción</label><textarea id="de{{ $k }}" name="desc_es" maxlength="400" rows="2">{{ $v('desc', 'es') }}</textarea></div>
    <div><label for="di{{ $k }}">Descripción en inglés</label><textarea id="di{{ $k }}" name="desc_en" maxlength="400" rows="2">{{ $v('desc', 'en') }}</textarea></div>
    <div><label for="pr{{ $k }}">Precio (155, 155.50 o un texto como «MP»)</label><input id="pr{{ $k }}" name="price" maxlength="24" value="{{ $item['price'] ?? '' }}" inputmode="decimal"></div>
    <div><label for="ph{{ $k }}">Foto (JPG, PNG o WebP)</label><input id="ph{{ $k }}" name="photo" type="file" accept="image/jpeg,image/png,image/webp"></div>
    <div><label for="te{{ $k }}">Etiqueta (p. ej. «Nuevo»)</label><input id="te{{ $k }}" name="tag_es" maxlength="30" value="{{ $v('tag', 'es') }}"></div>
    <div><label for="ti{{ $k }}">Etiqueta en inglés</label><input id="ti{{ $k }}" name="tag_en" maxlength="30" value="{{ $v('tag', 'en') }}"></div>
</div>
<div class="row" style="margin-top:.6rem;gap:1.2rem;flex-wrap:wrap">
    <label style="display:flex;gap:.4rem;align-items:center;color:inherit;flex:0 1 auto"><input type="hidden" name="sold_out" value="0"><input type="checkbox" name="sold_out" value="1" @checked(! empty($item['sold_out'])) style="width:auto"> Agotado</label>
    <label style="display:flex;gap:.4rem;align-items:center;color:inherit;flex:0 1 auto"><input type="hidden" name="hidden" value="0"><input type="checkbox" name="hidden" value="1" @checked(! empty($item['hidden'])) style="width:auto"> Ocultar de la página</label>
    @if (! empty($item['photo']))
    <label style="display:flex;gap:.4rem;align-items:center;color:inherit;flex:0 1 auto"><input type="hidden" name="remove_photo" value="0"><input type="checkbox" name="remove_photo" value="1" style="width:auto"> Quitar la foto</label>
    @endif
</div>
