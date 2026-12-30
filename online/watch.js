/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    30.12.2026
 * Letzte Bearbeitung:  30.12.2026
 * Version:             0.9.9.89
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
'use strict';

(() => {
    const script = document.currentScript;
    const id = script.dataset.table;
    const interval = Number(script.dataset.interval);
    const form = document.getElementById('pendingOffer');
    const table = new URL('../online.php', script.src);
    table.searchParams.set('lang', document.documentElement.lang);
    const status = new URL(table);
    status.searchParams.set('waiting', '1');
    let timer;
    let request;

    function stop() {
        clearTimeout(timer);
        request?.abort();
        request = null;
    }

    async function check() {
        stop();
        const current = new AbortController();
        request = current;
        const timeout = setTimeout(() => current.abort(), 10000);
        try {
            const response = await fetch(status, {signal: current.signal, cache: 'no-store'});
            if (!response.ok) return;
            const data = await response.json();
            if (current !== request) return;
            if (data.watch !== id) {
                // Zurückgezogen, abgelaufen oder in einem anderen Tab bereits geöffnet.
                stop();
                if (form) location.reload();
                return;
            }
            if (!data.pending) {
                // Nur der sichtbare Tab soll den Spieltisch und den Chat öffnen.
                if (!document.hidden) {
                    stop();
                    location.replace(table);
                }
                return;
            }
            if (!form) return;
            form.elements.revision.value = data.pending.revision;
            const count = data.pending.names.length + '/' + data.pending.humans;
            const label = form.querySelector('b');
            if (label.textContent !== count) label.textContent = count;
            const names = form.querySelector('small');
            const list = data.pending.names.join(' · ');
            if (names.textContent !== list) names.textContent = list;
        } catch {
            // Nach einem Verbindungsabbruch erneut prüfen.
        } finally {
            clearTimeout(timeout);
            if (current === request) {
                request = null;
                timer = setTimeout(check, interval);
            }
        }
    }

    form?.addEventListener('submit', stop);
    window.addEventListener('pagehide', stop);
    window.addEventListener('pageshow', event => { if (event.persisted) check(); });
    document.addEventListener('visibilitychange', check);
    check();
})();
