@php
    // DRAFT: to be reviewed by the owner or a lawyer before launch (LFPDPPP, DOF 20-03-2025).
    $lang = request()->query('lang') === 'en' || (request()->query('lang') !== 'es' && request()->cookie(\App\Support\TapLocale::COOKIE) === 'en') ? 'en' : 'es';
    $contact = 'lplimbos@gmail.com';
@endphp
<!doctype html>
<html lang="{{ $lang }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $lang === 'en' ? 'Privacy notice' : 'Aviso de privacidad' }} · TapFlower</title>
<style>
    :root { color-scheme: light dark; --ink:#1d2733; --muted:#5b6876; --bg:#f7f8fa; --card:#fff; --line:#dde3ea; --link:#0b5fa5; }
    @media (prefers-color-scheme: dark) { :root { --ink:#e6edf3; --muted:#9aa8b6; --bg:#0f1720; --card:#16212c; --line:#26343f; --link:#7fb8ec; } }
    body { margin: 0; background: var(--bg); color: var(--ink); font: 400 1rem/1.6 system-ui, -apple-system, "Segoe UI", sans-serif; }
    main { max-width: 42rem; margin: 0 auto; padding: 20px 18px 48px; }
    .top { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 8px; }
    .top a { color: var(--link); font-weight: 600; text-decoration: none; }
    .toggle a { padding: 6px 12px; border-radius: 999px; border: 1px solid var(--line); color: var(--ink); font-size: .85rem; }
    .toggle a[aria-current] { background: var(--ink); color: var(--bg); }
    h1 { font-size: 1.6rem; line-height: 1.2; margin: 12px 0 4px; }
    h2 { font-size: 1.1rem; margin: 26px 0 6px; }
    p, li { color: var(--ink); }
    ul { padding-left: 1.2rem; }
    .muted { color: var(--muted); font-size: .9rem; }
    a { color: var(--link); }
    section { background: var(--card); border: 1px solid var(--line); border-radius: 14px; padding: 4px 18px 14px; margin-top: 16px; }
</style>
</head>
<body>
<main>
    <div class="top">
        <a href="javascript:history.back()">{{ $lang === 'en' ? '← Back' : '← Volver' }}</a>
        <span class="toggle">
            <a href="?lang=es" @if ($lang === 'es') aria-current="true" @endif lang="es">ES</a>
            <a href="?lang=en" @if ($lang === 'en') aria-current="true" @endif lang="en">EN</a>
        </span>
    </div>

@if ($lang === 'es')
    <h1>Aviso de privacidad integral</h1>
    <p class="muted">TapFlower · páginas de restaurantes a las que se llega con tarjeta, código QR o enlace</p>

    <section>
        <h2>Responsable</h2>
        <p>Sunflower Marketing, con domicilio en Valle Del Nispero 265, Bahía de Banderas, Nayarit, C.P. 63735, México, es responsable del tratamiento de sus datos personales en esta página. Contacto para privacidad: <a href="mailto:{{ $contact }}">{{ $contact }}</a>.</p>
    </section>

    <section>
        <h2>Datos que tratamos</h2>
        <ul>
            <li><strong>Al abrir la página</strong> (tocando una tarjeta, escaneando su QR o entrando al enlace): fecha y hora, la tarjeta y el restaurante, el idioma y el tipo de navegador o dispositivo, y un identificador que se calcula a partir de su dirección IP con una función criptográfica y una clave secreta. <strong>No guardamos su dirección IP.</strong></li>
            <li><strong>Botones que toca</strong> en la página (menú, reseñas, redes sociales, sucursales, Wi-Fi).</li>
            <li><strong>Respuestas a la encuesta.</strong> Son anónimas: no le pedimos nombre ni datos de contacto para contestarla.</li>
            <li><strong>"Avisar al gerente directamente":</strong> el mensaje que escriba y, solo si usted decide dejarlos, su nombre, teléfono o correo electrónico.</li>
            <li><strong>Una cookie de idioma</strong> (<code>tf_lang</code>) que recuerda si prefiere español o inglés. No usamos cookies de publicidad ni de seguimiento de terceros.</li>
            <li><strong>Un número al azar guardado en su navegador</strong> (almacenamiento local, <code>tf_d</code>). No contiene su nombre ni ningún dato suyo; nosotros solo guardamos un identificador calculado a partir de él con una función criptográfica y una clave secreta. Sirve para reconocer el mismo teléfono en visitas distintas. Puede borrarlo borrando los datos del sitio en su navegador.</li>
        </ul>
        <p>No solicitamos datos personales sensibles. Le pedimos no incluirlos en sus mensajes.</p>
    </section>

    <section>
        <h2>Para qué los usamos</h2>
        <p>Finalidades necesarias para el servicio:</p>
        <ul>
            <li>Mostrarle la página del restaurante en su idioma.</li>
            <li>Elaborar estadísticas para el restaurante (visitas, uso de cada botón y resultados de la encuesta por sucursal y por mesero) que le ayudan a mejorar su servicio. El restaurante recibe resultados agregados, no datos que lo identifiquen a usted.</li>
            <li>Filtrar visitas automáticas (robots) y no contar dos veces una misma visita.</li>
            <li>Detectar clics repetidos a los botones de reseñas desde un mismo teléfono (por ejemplo, alguien del personal abriendo su propia tarjeta), para que las estadísticas del restaurante sean confiables.</li>
            <li>Si usa "Avisar al gerente directamente": hacer llegar su mensaje al restaurante y, si dejó datos de contacto, permitir que le respondan. Al escribir sus datos de contacto voluntariamente, usted consiente su tratamiento para esta finalidad.</li>
        </ul>
        <p>No usamos sus datos para publicidad, no los vendemos y no los usamos para otras finalidades.</p>
    </section>

    <section>
        <h2>Con quién los compartimos</h2>
        <ul>
            <li><strong>El restaurante</strong> cuya página visitó: estadísticas agregadas y, en su caso, su mensaje y los datos de contacto que haya dejado, para que pueda atenderle.</li>
            <li><strong>Proveedores</strong> que nos dan servicio de alojamiento web y correo electrónico, y que tratan los datos solo por nuestra cuenta y siguiendo nuestras instrucciones.</li>
            <li><strong>Autoridades</strong>, cuando una ley lo exija.</li>
        </ul>
    </section>

    <section>
        <h2>Cuánto tiempo los conservamos</h2>
        <p>Los mensajes al gerente y los datos de contacto, hasta 12 meses. Los registros de visitas, hasta 24 meses; después se eliminan o se conservan solo como cifras agregadas que no identifican a nadie.</p>
    </section>

    <section>
        <h2>Sus derechos</h2>
        <p>Puede ejercer sus derechos de acceso, rectificación, cancelación y oposición (ARCO), revocar su consentimiento o limitar el uso de sus datos escribiendo a <a href="mailto:{{ $contact }}">{{ $contact }}</a>. Incluya su nombre, una forma de responderle, qué solicita y cualquier dato que nos ayude a localizar la información (por ejemplo, la fecha y el restaurante del mensaje). Podemos pedirle que acredite su identidad. Le responderemos en los plazos que establece la Ley Federal de Protección de Datos Personales en Posesión de los Particulares.</p>
        <p>Como las encuestas son anónimas y no guardamos direcciones IP, es posible que no podamos relacionar esa información con usted.</p>
        <p>Si considera que su derecho a la protección de datos ha sido vulnerado, puede acudir a la Secretaría Anticorrupción y Buen Gobierno.</p>
    </section>

    <section>
        <h2>Cambios a este aviso</h2>
        <p>Cualquier cambio se publicará en esta misma página.</p>
        <p class="muted">Última actualización: diciembre de 2026.</p>
    </section>
@else
    <h1>Privacy notice</h1>
    <p class="muted">TapFlower · restaurant pages reached by card, QR code or link. The Spanish version is the official one.</p>

    <section>
        <h2>Who is responsible</h2>
        <p>Sunflower Marketing, Valle Del Nispero 265, Bahía de Banderas, Nayarit, 63735, Mexico, is responsible for the personal data processed on this page. Privacy contact: <a href="mailto:{{ $contact }}">{{ $contact }}</a>.</p>
    </section>

    <section>
        <h2>What data we process</h2>
        <ul>
            <li><strong>When you open the page</strong> (tapping a card, scanning its QR or following the link): date and time, the card and restaurant, your browser language and browser or device type, and an identifier computed from your IP address with a cryptographic function and a secret key. <strong>We do not store your IP address.</strong></li>
            <li><strong>Buttons you tap</strong> on the page (menu, reviews, social media, locations, Wi-Fi).</li>
            <li><strong>Survey answers.</strong> They are anonymous: we don't ask for your name or contact details to answer.</li>
            <li><strong>"Tell the manager directly":</strong> the message you write and, only if you choose to leave them, your name, phone number or email.</li>
            <li><strong>A language cookie</strong> (<code>tf_lang</code>) that remembers whether you prefer Spanish or English. We don't use advertising or third-party tracking cookies.</li>
            <li><strong>A random number stored in your browser</strong> (local storage, <code>tf_d</code>). It contains no name or other data about you; we only keep an identifier computed from it with a cryptographic function and a secret key. It lets us recognise the same phone across visits. You can remove it by clearing this site's data in your browser.</li>
        </ul>
        <p>We don't ask for sensitive personal data. Please don't include it in your messages.</p>
    </section>

    <section>
        <h2>What we use it for</h2>
        <p>Purposes needed for the service:</p>
        <ul>
            <li>Showing you the restaurant's page in your language.</li>
            <li>Producing statistics for the restaurant (visits, use of each button and survey results by location and by server) to help it improve its service. The restaurant receives aggregated results, not data that identifies you.</li>
            <li>Filtering automated visits (bots) and not counting the same visit twice.</li>
            <li>Spotting repeated clicks on the review buttons from the same phone (for example, a staff member opening their own card), so the restaurant's statistics can be trusted.</li>
            <li>If you use "Tell the manager directly": delivering your message to the restaurant and, if you left contact details, letting them reply. By entering your contact details voluntarily, you consent to their use for this purpose.</li>
        </ul>
        <p>We don't use your data for advertising, we don't sell it, and we don't use it for any other purpose.</p>
    </section>

    <section>
        <h2>Who we share it with</h2>
        <ul>
            <li><strong>The restaurant</strong> whose page you visited: aggregated statistics and, where applicable, your message and the contact details you left, so it can help you.</li>
            <li><strong>Service providers</strong> for web hosting and email, who process the data only on our behalf and under our instructions.</li>
            <li><strong>Authorities</strong>, when required by law.</li>
        </ul>
    </section>

    <section>
        <h2>How long we keep it</h2>
        <p>Messages to the manager and contact details, up to 12 months. Visit records, up to 24 months; after that they are deleted or kept only as aggregated figures that identify no one.</p>
    </section>

    <section>
        <h2>Your rights</h2>
        <p>You can exercise your rights of access, rectification, cancellation and objection (ARCO), withdraw your consent or limit the use of your data by writing to <a href="mailto:{{ $contact }}">{{ $contact }}</a>. Include your name, how to reply to you, what you are asking for and anything that helps us find the information (for example, the date and restaurant of your message). We may ask you to prove your identity. We will reply within the time limits set by Mexico's Federal Law on the Protection of Personal Data Held by Private Parties.</p>
        <p>Because surveys are anonymous and we don't store IP addresses, we may not be able to link that information to you.</p>
        <p>If you believe your data protection rights have been violated, you can contact Mexico's Secretaría Anticorrupción y Buen Gobierno.</p>
    </section>

    <section>
        <h2>Changes to this notice</h2>
        <p>Any change will be published on this page.</p>
        <p class="muted">Last updated: December 2026.</p>
    </section>
@endif
</main>
</body>
</html>
