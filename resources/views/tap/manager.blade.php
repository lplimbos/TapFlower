{{-- "Tell the manager directly": always offered, next to the review links, whatever the survey answers. --}}
<button type="button" class="link manager-open js-only" aria-expanded="false" aria-controls="manager-form" data-track="manager_open">
    <span class="ic">@include('tap.icon', ['name' => 'chat'])</span>
    <span><b><x-tr k="tap.manager_title" /></b><small><x-tr k="tap.manager_sub" /></small></span>
    <span class="go">@include('tap.icon', ['name' => 'arrow'])</span>
</button>
<form class="manager" id="manager-form" hidden novalidate>
    <label class="field"><span><x-tr k="tap.manager_message" /></span><textarea name="message" rows="4" maxlength="2000" required></textarea></label>
    <p class="note"><x-tr k="tap.manager_contact_note" /></p>
    <label class="field"><span><x-tr k="tap.manager_name" /></span><input name="name" maxlength="120" autocomplete="name"></label>
    <div class="two">
        <label class="field"><span><x-tr k="tap.manager_phone" /></span><input name="phone" type="tel" maxlength="40" autocomplete="tel"></label>
        <label class="field"><span><x-tr k="tap.manager_email" /></span><input name="email" type="email" maxlength="190" autocomplete="email"></label>
    </div>
    <label class="hp" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
    <div class="btn-row">
        <button type="submit" class="btn primary"><x-tr k="tap.manager_send" /></button>
        <a class="privacy-mini" href="{{ url('/privacidad') }}?lang={{ $locale }}" target="_blank" rel="noopener"><x-tr k="tap.manager_privacy" /></a>
    </div>
    <p class="err" data-error hidden><x-tr k="tap.send_error" /></p>
</form>
<p class="done" id="manager-done" hidden><x-tr k="tap.manager_sent" /></p>
