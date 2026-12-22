@extends('admin.layout')
@section('title', 'Encuesta')
@section('content')
@use('App\Http\Controllers\Admin\SurveyAdminController', 'SC')
<h1>Encuesta</h1>

<section>
    <h2>Cómo se muestra</h2>
    <form method="post" action="{{ route('admin.survey.settings', $restaurant) }}">
        @csrf
        @foreach (SC::MODES as $mode => $label)
            <label style="display:flex;gap:8px;align-items:center;color:inherit;margin-bottom:6px"><input type="radio" name="mode" value="{{ $mode }}" @checked(old('mode', $settings['mode']) === $mode) style="width:auto"> {{ $label }}</label>
        @endforeach
        <div class="row" style="margin-top:8px">
            <div style="flex:0 1 10rem"><label for="percent">Porcentaje de visitas</label><input id="percent" type="number" name="percent" min="1" max="100" value="{{ old('percent', $settings['percent']) }}"></div>
            <label style="display:flex;gap:6px;align-items:center;color:inherit;flex:0 1 auto"><input type="hidden" name="comment" value="0"><input type="checkbox" name="comment" value="1" @checked(old('comment', $settings['comment'])) style="width:auto"> Mostrar las preguntas «Comentario» (cuadro de texto libre)</label>
            <div style="flex:0 0 auto;margin-left:auto"><button type="submit">Guardar</button></div>
        </div>
        <p class="muted">En «Rotar», las principales y las del «paso opcional» se turnan: cada visita ve una sola. En los otros modos, el «paso opcional» viene después de las principales (si hay preguntas ahí). La encuesta es anónima y las reseñas se muestran siempre, sin importar la respuesta. Una calificación de 1–2 envía una alerta.</p>
    </form>
</section>

<section>
    <h2>Preguntas</h2>
    <p class="muted">Las preguntas no se borran (sus respuestas pasadas se conservan): desactívelas. Si cambia el texto de una pregunta con respuestas, los reportes juntarán las respuestas viejas y nuevas: para una pregunta distinta, mejor agregue una nueva.</p>
    @foreach ($questions as $q)
        @php($n = (int) ($answers[$q->id] ?? 0))
        <fieldset @style(['opacity:.6' => ! $q->active])>
            <legend>{{ SC::GROUPS[$q->group] ?? $q->group }} · {{ SC::TYPES[$q->type] ?? $q->type }} @unless ($q->active)<span class="pill off">Desactivada</span>@endunless <span class="muted">· {{ $n }} respuestas</span></legend>
            <form method="post" action="{{ route('admin.survey.update', [$restaurant, $q->id]) }}">
                @csrf
                <div class="grid2">
                    <div><label for="qe{{ $q->id }}">Pregunta (español)</label><input id="qe{{ $q->id }}" name="prompt_es" maxlength="200" value="{{ $q->prompt['es'] ?? '' }}" required></div>
                    <div><label for="qi{{ $q->id }}">Pregunta (inglés)</label><input id="qi{{ $q->id }}" name="prompt_en" maxlength="200" value="{{ $q->prompt['en'] ?? '' }}"></div>
                </div>
                @if ($q->type === 'choice')
                    <table style="margin-top:8px">
                        <thead><tr><th>Opción (español)</th><th>Inglés</th><th title="Pide escribir cuál">«Otro»</th></tr></thead>
                        <tbody>
                        @php($i = 0)
                        @foreach ((array) $q->options as $o)
                            @continue(! empty($o['hidden']))
                            <tr>
                                <td><input type="hidden" name="opt[{{ $i }}][key]" value="{{ $o['key'] }}"><input name="opt[{{ $i }}][es]" maxlength="80" value="{{ $o['es'] }}" aria-label="Opción en español"></td>
                                <td><input name="opt[{{ $i }}][en]" maxlength="80" value="{{ $o['en'] ?? '' }}" aria-label="Opción en inglés"></td>
                                <td><input type="checkbox" name="opt[{{ $i }}][other]" value="1" @checked(! empty($o['other'])) style="width:auto" aria-label="Otro"></td>
                            </tr>
                            @php($i++)
                        @endforeach
                        @for ($k = 0; $k < 2; $k++)
                            <tr>
                                <td><input name="opt[{{ $i }}][es]" maxlength="80" placeholder="Nueva opción" aria-label="Nueva opción en español"></td>
                                <td><input name="opt[{{ $i }}][en]" maxlength="80" aria-label="Nueva opción en inglés"></td>
                                <td><input type="checkbox" name="opt[{{ $i }}][other]" value="1" style="width:auto" aria-label="Otro"></td>
                            </tr>
                            @php($i++)
                        @endfor
                        </tbody>
                    </table>
                    <p class="muted">Para quitar una opción, borre su texto en español (sus respuestas pasadas siguen en los reportes).</p>
                @endif
                <div class="row" style="margin-top:8px">
                    @if ($q->type !== 'text')
                    <div style="flex:0 1 12rem"><label for="qg{{ $q->id }}">Grupo</label>
                        <select id="qg{{ $q->id }}" name="group">
                            @foreach (['main', 'followup'] as $g)<option value="{{ $g }}" @selected($q->group === $g)>{{ SC::GROUPS[$g] }}</option>@endforeach
                        </select>
                    </div>
                    @else
                        <input type="hidden" name="group" value="comment">
                    @endif
                    <div style="flex:0 1 7rem"><label for="qp{{ $q->id }}">Orden</label><input id="qp{{ $q->id }}" type="number" name="position" min="0" max="999" value="{{ $q->position }}"></div>
                    <label style="display:flex;gap:6px;align-items:center;color:inherit;flex:0 1 auto"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked($q->active) style="width:auto"> Activa</label>
                    <div style="flex:0 0 auto;margin-left:auto"><button type="submit" class="small">Guardar</button></div>
                </div>
            </form>
        </fieldset>
    @endforeach
</section>

<section>
    <h2>Agregar pregunta</h2>
    <form method="post" action="{{ route('admin.survey.store', $restaurant) }}">
        @csrf
        <div class="grid2">
            <div><label for="type">Tipo</label>
                <select id="type" name="type">@foreach (SC::TYPES as $t => $label)<option value="{{ $t }}" @selected(old('type') === $t)>{{ $label }}</option>@endforeach</select>
            </div>
            <div><label for="group">Grupo</label>
                <select id="group" name="group">@foreach (['main', 'followup'] as $g)<option value="{{ $g }}" @selected(old('group') === $g)>{{ SC::GROUPS[$g] }}</option>@endforeach</select>
            </div>
            <div><label for="prompt_es">Pregunta (español)</label><input id="prompt_es" name="prompt_es" maxlength="200" value="{{ old('prompt_es') }}" required></div>
            <div><label for="prompt_en">Pregunta (inglés)</label><input id="prompt_en" name="prompt_en" maxlength="200" value="{{ old('prompt_en') }}"></div>
            <div style="grid-column:1/-1"><label for="options">Opciones (solo opción múltiple): una por renglón, «Español | English»</label><textarea id="options" name="options" rows="4" placeholder="Instagram | Instagram&#10;Recomendación | Recommendation">{{ old('options') }}</textarea></div>
        </div>
        <label style="display:flex;gap:6px;align-items:center;color:inherit;margin:8px 0"><input type="checkbox" name="other" value="1" @checked(old('other')) style="width:auto"> Agregar «Otro» con texto libre</label>
        <button type="submit">Agregar pregunta</button>
        <p class="muted">Texto libre siempre va como «Comentario» y solo aparece si está activado arriba.</p>
    </form>
</section>
@endsection
