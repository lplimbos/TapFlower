<div class="opts" role="radiogroup">
    @foreach ($q->choices() as $key => $c)
    <label class="opt"><input type="radio" name="q{{ $q->id }}" value="{{ $key }}" @if ($c['other']) data-other @endif><span><x-tr :text="$c" /></span></label>
    @endforeach
</div>
@if (collect($q->choices())->contains('other', true))
<input type="text" class="other" maxlength="200" hidden data-other-input data-ph-es="{{ __('tap.other_placeholder', [], 'es') }}" data-ph-en="{{ __('tap.other_placeholder', [], 'en') }}" placeholder="{{ __('tap.other_placeholder') }}">
@endif
