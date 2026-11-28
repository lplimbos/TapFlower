{{-- Bilingual text: renders the current language and carries both for the ES/EN toggle.
     Use k="tap.key" for app wording, or :text="['es' => .., 'en' => ..]" for restaurant data. --}}
@props(['k' => null, 'text' => null, 'replace' => []])
@php
    $pair = $text ?? ['es' => __($k, $replace, 'es'), 'en' => __($k, $replace, 'en')];
    $es = (string) ($pair['es'] ?? '');
    $en = (string) (($pair['en'] ?? '') !== '' ? $pair['en'] : $es);
@endphp
<span {{ $attributes }} data-es="{{ $es }}" data-en="{{ $en }}">{{ app()->getLocale() === 'en' ? $en : $es }}</span>
