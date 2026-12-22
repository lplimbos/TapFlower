{{-- What each number means, in the words a restaurant uses. Inicio and Meseros. --}}
@use('App\Services\Reports\WeeklyReport', 'WR')
<details class="glossary">
    <summary>¿Qué significa cada número?</summary>
    <dl>
        <div><dt>Visitas</dt><dd>Veces que un cliente abrió la página: tocando una tarjeta con el teléfono (NFC), escaneando su código QR o entrando por el enlace. Recargar la página no cuenta otra vez.</dd></div>
        <div><dt>Clics a reseñas</dt><dd>Veces que tocaron el botón de Google, TripAdvisor u otro sitio de reseñas. Es la intención de dejar una reseña: el sitio no nos dice si la publicaron.</dd></div>
        <div><dt>% de las visitas</dt><dd>De cada 100 visitas, cuántas abrieron una página de reseñas. Sirve para comparar a quien atiende muchas mesas con quien atiende pocas.</dd></div>
        <div><dt>Calificación</dt><dd>Promedio de las preguntas de 1 a 5 estrellas de la encuesta. Con menos de {{ WR::MIN_SAMPLE }} calificaciones todavía dice poco.</dd></div>
        @if ($restaurant->hasModule('waiters'))
        <div><dt>Se presentó</dt><dd>Clientes que dijeron que el mesero les dio su nombre, si la encuesta lo pregunta.</dd></div>
        <div><dt>Por revisar</dt><dd>Clics a reseñas que podrían ser del propio mesero abriendo su tarjeta. Siguen contando; solo se señalan.</dd></div>
        @endif
        <div><dt>▲ ▼</dt><dd>Diferencia con el mismo tramo del periodo anterior. Si la semana va en martes, se compara con la semana pasada hasta el martes a la misma hora.</dd></div>
    </dl>
</details>
