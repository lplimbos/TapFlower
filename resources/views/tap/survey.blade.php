{{-- Survey block. What is shown here never changes the review links (no gating). --}}
@php
    $prompt = fn ($q) => ['es' => $q->prompt['es'] ?? '', 'en' => ($q->prompt['en'] ?? '') ?: ($q->prompt['es'] ?? '')];
@endphp
<section class="section js-only" id="survey" aria-labelledby="h-survey">
    <h2 id="h-survey"><x-tr :text="$restaurant->text('survey_title')" /></h2>
    <p class="intro"><x-tr :text="$restaurant->text('survey_sub')" /></p>
    <div class="survey">
        @if ($survey['main']->isNotEmpty())
        <div class="step" data-step="main">
            @foreach ($survey['main'] as $q)
            <fieldset class="q" data-q="{{ $q->id }}" data-type="{{ $q->type }}">
                <legend><x-tr :text="$prompt($q)" /></legend>
                @if ($q->type === 'rating')
                <div class="scale">
                    @for ($i = 1; $i <= 5; $i++)
                    <button type="button" data-v="{{ $i }}" aria-pressed="false">{{ $i }}</button>
                    @endfor
                </div>
                <div class="scale-ends" aria-hidden="true"><x-tr k="tap.rating_low" /><x-tr k="tap.rating_high" /></div>
                @elseif ($q->type === 'yesno')
                <div class="yn">
                    <button type="button" data-v="yes" aria-pressed="false"><x-tr k="tap.yes" /></button>
                    <button type="button" data-v="no" aria-pressed="false"><x-tr k="tap.no" /></button>
                </div>
                @elseif ($q->type === 'choice')
                @include('tap.survey-choice', ['q' => $q])
                <div class="btn-row">
                    <button type="button" class="btn primary" data-action="send-one" disabled><x-tr k="tap.send" /></button>
                    <button type="button" class="btn ghost" data-action="skip-one"><x-tr k="tap.skip" /></button>
                </div>
                @else
                <textarea rows="3" maxlength="2000" data-input></textarea>
                @endif
            </fieldset>
            @endforeach
        </div>
        @endif

        @if ($survey['followup']->isNotEmpty())
        <div class="step" data-step="followup" @if ($survey['main']->isNotEmpty()) hidden @endif>
            <p class="step-title"><x-tr k="tap.followup_title" /> <span class="opt-tag"><x-tr k="tap.optional" /></span></p>
            @foreach ($survey['followup'] as $q)
            <fieldset class="q" data-q="{{ $q->id }}" data-type="{{ $q->type }}">
                @if ($q->type === 'text')
                <legend class="sr-only"><x-tr :text="$prompt($q)" /></legend>
                <textarea rows="3" maxlength="2000" data-input data-ph-es="{{ __('tap.comment_placeholder', [], 'es') }}" data-ph-en="{{ __('tap.comment_placeholder', [], 'en') }}" placeholder="{{ __('tap.comment_placeholder') }}"></textarea>
                @else
                <legend><x-tr :text="$prompt($q)" /></legend>
                @if ($q->type === 'choice')
                @include('tap.survey-choice', ['q' => $q])
                @elseif ($q->type === 'rating')
                <div class="scale">@for ($i = 1; $i <= 5; $i++)<button type="button" data-v="{{ $i }}" aria-pressed="false">{{ $i }}</button>@endfor</div>
                @elseif ($q->type === 'yesno')
                <div class="yn"><button type="button" data-v="yes" aria-pressed="false"><x-tr k="tap.yes" /></button><button type="button" data-v="no" aria-pressed="false"><x-tr k="tap.no" /></button></div>
                @endif
                @endif
            </fieldset>
            @endforeach
            <div class="btn-row">
                <button type="button" class="btn primary" data-action="send"><x-tr k="tap.send" /></button>
                <button type="button" class="btn ghost" data-action="skip"><x-tr k="tap.skip" /></button>
            </div>
        </div>
        @endif

        <p class="done" data-step="done" hidden><x-tr k="tap.thanks" /></p>
        <p class="err" data-error hidden><x-tr k="tap.send_error" /></p>
    </div>
</section>
