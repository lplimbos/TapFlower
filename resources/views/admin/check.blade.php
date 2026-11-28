@extends('admin.layout')
@section('title', 'Revisar tarjeta')
@section('content')
<style>
    .steps{counter-reset:step}
    .step h2::before{counter-increment:step;content:counter(step) ". "}
    video{width:100%;max-height:18rem;border-radius:8px;background:#000;margin-top:.75rem}
    .msg{margin:.6rem 0 0;font-size:.95rem}
    .msg.bad{color:var(--bad)} .msg.ok{color:var(--ok)}
    .info{display:grid;grid-template-columns:auto 1fr;gap:.2rem .9rem;font-size:.95rem;margin:.25rem 0 0}
    .info dt{color:var(--muted)} .info dd{margin:0}
    .big-code{font:700 2rem/1.1 ui-monospace,"SF Mono",Consolas,monospace;letter-spacing:.12em;margin:.25rem 0 .75rem}
    .checks{list-style:none;padding:0;margin:0 0 1rem}
    .checks li{padding:.35rem 0;display:flex;gap:.5rem}
    .checks li::before{content:"○";color:var(--muted);width:1.2rem}
    .checks li.ok::before{content:"✓";color:var(--ok);font-weight:700}
    .checks li.bad::before{content:"✗";color:var(--bad);font-weight:700}
    .tick{display:flex;gap:.5rem;align-items:flex-start;color:inherit;font-size:1rem;margin:.5rem 0}
    .tick input{width:auto;margin-top:.2rem}
    .manual{margin-top:.75rem}
    .manual .row>*{flex:1 1 14rem}
    #support{font-size:.9rem}
    .done{background:#e6f4ea;color:var(--ok);border-radius:8px;padding:1rem;font-weight:600}
</style>

<h1>Revisar tarjeta</h1>
<p class="muted" id="support"></p>

<div class="steps">
<section class="step">
    <h2>Escanear el QR de la tarjeta</h2>
    <button type="button" id="qrScan">Escanear QR con la cámara</button>
    <button type="button" class="secondary" id="qrStop" hidden>Detener cámara</button>
    <video id="video" playsinline muted hidden></video>
    <div class="manual">
        <div class="row">
            <div><label for="qrManual">…o pegue la URL del QR, o escriba el código impreso</label><input id="qrManual" placeholder="https://…/c/K7Q2MX?q  o  K7Q2MX" autocomplete="off" autocapitalize="characters"></div>
            <div style="flex:0 0 auto"><button type="button" class="secondary" id="qrUse">Usar</button></div>
        </div>
    </div>
    <p class="msg" id="qrMsg"></p>
    <dl class="info" id="cardInfo" hidden></dl>
</section>

<section class="step">
    <h2>Chip NFC</h2>
    <div class="row" style="align-items:center">
        <div style="flex:0 0 auto"><button type="button" id="chipRead" disabled>Leer chip</button></div>
        <div style="flex:0 0 auto"><button type="button" class="secondary" id="chipWrite" disabled>Escribir chip</button></div>
    </div>
    <div class="manual">
        <div class="row">
            <div><label for="chipManual">…o pegue la URL leída del chip (p. ej. con la app NFC Tools)</label><input id="chipManual" placeholder="https://…/c/K7Q2MX?n" autocomplete="off"></div>
            <div style="flex:0 0 auto"><button type="button" class="secondary" id="chipUse" disabled>Usar</button></div>
        </div>
    </div>
    <p class="msg" id="chipMsg"></p>
    <div id="lockBox" hidden>
        <label class="tick"><input type="checkbox" id="lockSure"> Entiendo que bloquear es permanente: el chip no se podrá volver a escribir.</label>
        <button type="button" class="danger" id="chipLock" disabled>Bloquear chip</button>
    </div>
</section>

<section class="step">
    <h2>Confirmar</h2>
    <p class="muted" style="margin:0">Código que debe estar impreso en la tarjeta:</p>
    <div class="big-code" id="bigCode">——————</div>
    <label class="tick"><input type="checkbox" id="printedOk" disabled> El código impreso en la tarjeta es exactamente este.</label>
    <label class="tick"><input type="checkbox" id="lockedOk" disabled> El chip está bloqueado (solo lectura).</label>
    <ul class="checks" id="checks"></ul>
    <div class="row">
        <div style="flex:0 0 auto"><button type="button" id="confirm" disabled>Marcar como revisada</button></div>
        <div style="flex:0 0 auto"><button type="button" class="secondary" id="next">Siguiente tarjeta</button></div>
    </div>
    <p class="msg" id="confirmMsg"></p>
</section>
</div>

<script>
(() => {
    const LOOKUP = @json(url('admin/revisar')) + '/';
    const CSRF = document.querySelector('meta[name=csrf-token]').content;
    const $ = (id) => document.getElementById(id);
    const hasNfc = 'NDEFReader' in window;
    const hasQr = 'BarcodeDetector' in window && !!navigator.mediaDevices?.getUserMedia;

    let card = null, qrUrl = null, chipUrl = null, lockedHere = false;
    let stream = null, scanning = false, nfcAbort = null;

    $('support').textContent = (hasNfc && hasQr)
        ? 'Este navegador puede leer el QR, leer/escribir el chip y bloquearlo.'
        : 'Para leer y escribir chips y escanear con la cámara use Chrome en Android. En otros navegadores puede pegar las URL a mano.';

    function say(id, text, kind) {
        const el = $(id);
        el.textContent = text || '';
        el.className = 'msg' + (kind ? ' ' + kind : '');
    }

    function codeFrom(input) {
        const raw = input.trim();
        if (/^[A-Za-z0-9]{6}$/.test(raw)) return raw.toUpperCase();
        try {
            const m = new URL(raw).pathname.match(/^\/c\/([A-Za-z0-9]{6})$/);
            return m ? m[1].toUpperCase() : null;
        } catch { return null; }
    }

    // ---- Step 1: QR -----------------------------------------------------------------
    async function scanQr() {
        if (!hasQr) { say('qrMsg', 'Este navegador no puede escanear con la cámara. Pegue la URL o escriba el código.', 'bad'); return; }
        try {
            const detector = new BarcodeDetector({ formats: ['qr_code'] });
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            const video = $('video');
            video.srcObject = stream;
            video.hidden = false; $('qrStop').hidden = false; $('qrScan').disabled = true;
            await video.play();
            scanning = true;
            say('qrMsg', 'Apunte la cámara al QR de la tarjeta…');
            while (scanning) {
                const found = await detector.detect(video).catch(() => []);
                if (found.length) { stopQr(); useQr(found[0].rawValue, true); return; }
                await new Promise((r) => setTimeout(r, 200));
            }
        } catch (e) {
            stopQr();
            say('qrMsg', 'No se pudo abrir la cámara (' + e.message + ').', 'bad');
        }
    }

    function stopQr() {
        scanning = false;
        stream?.getTracks().forEach((t) => t.stop());
        stream = null;
        $('video').hidden = true; $('qrStop').hidden = true; $('qrScan').disabled = false;
    }

    async function useQr(value, scanned) {
        const code = codeFrom(value);
        if (!code) { say('qrMsg', 'Eso no es un QR de TapFlower: ' + value, 'bad'); return; }
        if (!card || card.code !== code) resetChip();
        // A typed code is not a scanned QR: the QR check stays open until the real QR is scanned or pasted.
        qrUrl = /^[A-Za-z0-9]{6}$/.test(value.trim()) ? null : value.trim();
        await loadCard(code);
        if (card && scanned) say('qrMsg', 'QR leído.', 'ok');
    }

    async function loadCard(code) {
        const res = await fetch(LOOKUP + code, { headers: { Accept: 'application/json' } });
        if (!res.ok) {
            card = null; render();
            say('qrMsg', res.status === 404 ? 'No existe ninguna tarjeta con el código ' + code + '.' : 'Error al buscar la tarjeta (' + res.status + ').', 'bad');
            return;
        }
        card = await res.json();
        say('qrMsg', '');
        render();
    }

    // ---- Step 2: chip ---------------------------------------------------------------
    function resetChip() {
        nfcAbort?.abort();
        chipUrl = null; lockedHere = false;
        $('chipManual').value = ''; $('lockSure').checked = false;
        $('lockedOk').checked = false; $('printedOk').checked = false;
        say('chipMsg', ''); say('confirmMsg', '');
    }

    function needNfc() {
        if (hasNfc) return true;
        say('chipMsg', 'Este navegador no tiene acceso a NFC. Use Chrome en Android o pegue la URL del chip.', 'bad');
        return false;
    }

    async function readChip() {
        if (!needNfc()) return;
        nfcAbort?.abort();
        nfcAbort = new AbortController();
        const reader = new NDEFReader();
        try {
            await reader.scan({ signal: nfcAbort.signal });
        } catch (e) { say('chipMsg', 'No se pudo activar NFC (' + e.message + ').', 'bad'); return; }
        say('chipMsg', 'Acerque la tarjeta a la parte trasera del teléfono…');
        reader.onreadingerror = () => say('chipMsg', 'No se pudo leer el chip. Intente de nuevo.', 'bad');
        reader.onreading = (event) => {
            nfcAbort.abort();
            let url = null;
            for (const record of event.message.records) {
                if (record.recordType === 'url' || record.recordType === 'absolute-url') {
                    url = new TextDecoder().decode(record.data);
                    break;
                }
            }
            if (!url) { chipUrl = null; render(); say('chipMsg', 'El chip está vacío o no tiene una URL. Puede escribirlo con "Escribir chip".', 'bad'); return; }
            useChip(url);
        };
    }

    function useChip(url) {
        chipUrl = url.trim();
        render();
        if (chipUrl === card.nfc_url) say('chipMsg', 'Chip correcto.', 'ok');
        else if (codeFrom(chipUrl) && codeFrom(chipUrl) !== card.code) say('chipMsg', 'Este chip es de OTRA tarjeta (' + codeFrom(chipUrl) + '). Chip y QR no coinciden.', 'bad');
        else say('chipMsg', 'El chip tiene otra URL: ' + chipUrl, 'bad');
    }

    async function writeChip() {
        if (!needNfc() || !card) return;
        nfcAbort?.abort();
        say('chipMsg', 'Acerque la tarjeta para escribir ' + card.nfc_url + ' …');
        try {
            await new NDEFReader().write({ records: [{ recordType: 'url', data: card.nfc_url }] });
            chipUrl = null; render();
            say('chipMsg', 'Chip escrito. Ahora pulse "Leer chip" para comprobarlo.', 'ok');
        } catch (e) {
            say('chipMsg', 'No se pudo escribir (' + e.message + '). Si el chip ya está bloqueado, no se puede reescribir.', 'bad');
        }
    }

    async function lockChip() {
        if (!needNfc() || chipUrl !== card?.nfc_url || !$('lockSure').checked) return;
        nfcAbort?.abort();
        say('chipMsg', 'Acerque la tarjeta para bloquearla…');
        try {
            await new NDEFReader().makeReadOnly();
            lockedHere = true; $('lockedOk').checked = true; render();
            say('chipMsg', 'Chip bloqueado.', 'ok');
        } catch (e) {
            say('chipMsg', 'No se pudo bloquear (' + e.message + ').', 'bad');
        }
    }

    // ---- Step 3: confirm ------------------------------------------------------------
    function checks() {
        return [
            [card?.live, card ? 'Tarjeta activa' + (card.restaurant ? ' en ' + card.restaurant : '') : 'Tarjeta encontrada'],
            [card && qrUrl === card.qr_url, 'QR de esta tarjeta' + (qrUrl && card && qrUrl !== card.qr_url ? ' (el QR tiene otra URL: ' + qrUrl + ')' : '')],
            [card && chipUrl === card.nfc_url, 'Chip de esta tarjeta'],
            [$('lockedOk').checked, 'Chip bloqueado'],
            [$('printedOk').checked, 'Código impreso coincide'],
        ];
    }

    function render() {
        const info = $('cardInfo');
        if (card) {
            const rows = [['Código', card.code], ['Restaurante', card.restaurant || '—'], ['Mesero', card.waiter || 'Sin asignar'],
                ['Lote', card.batch || '—'], ['Estado', card.status], ['Revisada', card.checked_at || 'No']];
            info.replaceChildren(...rows.flatMap(([k, v]) => {
                const dt = document.createElement('dt'); dt.textContent = k;
                const dd = document.createElement('dd'); dd.textContent = v;
                return [dt, dd];
            }));
            info.hidden = false;
        } else {
            info.hidden = true;
        }

        $('bigCode').textContent = card ? card.code : '——————';
        $('chipRead').disabled = !card; $('chipWrite').disabled = !card; $('chipUse').disabled = !card;
        $('printedOk').disabled = !card; $('lockedOk').disabled = !card;
        $('lockBox').hidden = !(card && chipUrl === card.nfc_url && hasNfc);
        $('chipLock').disabled = !$('lockSure').checked || lockedHere;

        const list = checks();
        $('checks').replaceChildren(...list.map(([ok, text]) => {
            const li = document.createElement('li');
            li.textContent = text;
            if (ok) li.className = 'ok';
            else if ((text.startsWith('QR') && qrUrl) || (text.startsWith('Chip de') && chipUrl)) li.className = 'bad';
            return li;
        }));
        $('confirm').disabled = !list.every(([ok]) => ok);
    }

    async function confirm() {
        $('confirm').disabled = true;
        const res = await fetch(LOOKUP + card.code, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({ chip_url: chipUrl, qr_url: qrUrl, printed_ok: true }),
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.ok) {
            card = data; render();
            $('confirmMsg').className = 'msg done';
            $('confirmMsg').textContent = '✓ Tarjeta ' + card.code + ' revisada. Puede entregarla. Pulse "Siguiente tarjeta".';
        } else {
            render();
            say('confirmMsg', (data.problems || [data.message || 'No se pudo guardar (' + res.status + ').']).join(' '), 'bad');
        }
    }

    function next() {
        stopQr(); resetChip();
        card = null; qrUrl = null;
        $('qrManual').value = ''; say('qrMsg', '');
        render();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    $('qrScan').onclick = scanQr;
    $('qrStop').onclick = stopQr;
    $('qrUse').onclick = () => useQr($('qrManual').value, false);
    $('qrManual').onkeydown = (e) => { if (e.key === 'Enter') useQr($('qrManual').value, false); };
    $('chipRead').onclick = readChip;
    $('chipWrite').onclick = writeChip;
    $('chipUse').onclick = () => card && useChip($('chipManual').value);
    $('chipLock').onclick = lockChip;
    $('lockSure').onchange = render;
    $('printedOk').onchange = render;
    $('lockedOk').onchange = render;
    $('confirm').onclick = confirm;
    $('next').onclick = next;
    render();
})();
</script>
@endsection
