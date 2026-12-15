{{-- Fields of one dated entry; $ed is null for "add". $k keeps ids unique on the page. --}}
@php
    $p = fn ($f, $lang) => is_array($ed[$f] ?? null) ? (string) (($ed[$f])[$lang] ?? '') : ($lang === 'es' ? (string) ($ed[$f] ?? '') : '');
    $tags = fn ($lang) => implode(', ', array_map(fn ($t) => is_array($t) ? (string) ($t[$lang] ?? '') : (string) $t, (array) ($ed['tags'] ?? [])));
@endphp
<div class="grid2">
    <div><label for="d{{ $k }}">Fecha</label><input id="d{{ $k }}" name="date" type="date" value="{{ $ed['date'] ?? '' }}" required></div>
    <div><label for="n{{ $k }}">Número (opcional, p. ej. 12 para «#12»)</label><input id="n{{ $k }}" name="no" type="number" min="1" max="9999" value="{{ $ed['no'] ?? '' }}"></div>
    <div><label for="t{{ $k }}">Título</label><input id="t{{ $k }}" name="title_es" maxlength="80" value="{{ $p('burger', 'es') }}" required></div>
    <div><label for="ti{{ $k }}">Título en inglés (opcional)</label><input id="ti{{ $k }}" name="title_en" maxlength="80" value="{{ $p('burger', 'en') }}"></div>
    <div><label for="g{{ $k }}">Invitado (opcional)</label><input id="g{{ $k }}" name="guest" maxlength="80" value="{{ $ed['chef'] ?? '' }}"></div>
    <div><label for="gu{{ $k }}">Enlace del invitado (https://…)</label><input id="gu{{ $k }}" name="guest_url" type="url" maxlength="500" placeholder="https://…" value="{{ $ed['chef_url'] ?? '' }}"></div>
    <div><label for="gn{{ $k }}">Nota del invitado (p. ej. su restaurante)</label><input id="gn{{ $k }}" name="guest_note_es" maxlength="120" value="{{ $p('chef_note', 'es') }}"></div>
    <div><label for="gni{{ $k }}">Nota en inglés</label><input id="gni{{ $k }}" name="guest_note_en" maxlength="120" value="{{ $p('chef_note', 'en') }}"></div>
    <div><label for="de{{ $k }}">Descripción</label><textarea id="de{{ $k }}" name="desc_es" maxlength="500" rows="2">{{ $p('desc', 'es') }}</textarea></div>
    <div><label for="di{{ $k }}">Descripción en inglés</label><textarea id="di{{ $k }}" name="desc_en" maxlength="500" rows="2">{{ $p('desc', 'en') }}</textarea></div>
    <div><label for="tg{{ $k }}">Etiquetas, separadas por coma (máx. 6)</label><input id="tg{{ $k }}" name="tags_es" maxlength="200" value="{{ $tags('es') }}"></div>
    <div><label for="tgi{{ $k }}">Etiquetas en inglés, en el mismo orden</label><input id="tgi{{ $k }}" name="tags_en" maxlength="200" value="{{ $tags('en') }}"></div>
    <div><label for="c{{ $k }}">Color (opcional)</label><input id="c{{ $k }}" name="color" type="color" value="{{ $ed['color'] ?? '#e8a33d' }}" style="height:2.6rem;padding:.2rem"></div>
    <div><label for="ph{{ $k }}">Foto (JPG, PNG o WebP)</label><input id="ph{{ $k }}" name="photo" type="file" accept="image/jpeg,image/png,image/webp"></div>
</div>
@if (! empty($ed['photo']))
<label style="display:flex;gap:.4rem;align-items:center;color:inherit;margin-top:.5rem"><input type="hidden" name="remove_photo" value="0"><input type="checkbox" name="remove_photo" value="1" style="width:auto"> Quitar la foto</label>
@endif
