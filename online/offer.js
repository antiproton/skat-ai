/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  26.12.2026
 * Version:             0.9.9.18
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
'use strict';

(() => {
    const dialog = document.getElementById('offerDialog');
    const offer = document.getElementById('offerForm');
    const waiting = document.getElementById('waitingForm');
    const tables = document.getElementById('waitingTable');
    const help = document.getElementById('waitingHelp');
    const variant = document.getElementById('waitingVariant');
    const error = document.getElementById('waitingError');
    const join = waiting.querySelector('button[type=submit]');
    const text = (de, en) => document.documentElement.lang === 'en' ? en : de;
    let timer;
    let request;
    let snapshot;

    function stop() {
        clearTimeout(timer);
        request?.abort();
        request = null;
    }

    function describe() {
        variant.textContent = tables.selectedOptions[0]?.dataset.variant || '';
    }

    function update(offers) {
        const next = JSON.stringify(offers);
        if (snapshot !== next) {
            const previous = tables.value;
            snapshot = next;
            tables.replaceChildren();
            for (const table of offers) {
                const title = table.names.join(' · ') + ' (' + table.names.length + '/' + table.seats + ')';
                const option = new Option(title, table.id);
                option.dataset.variant = table.variant;
                tables.add(option);
            }
            if (!offers.length) {
                tables.add(new Option(text('Kein offener Tisch', 'No open tables'), ''));
            } else if (previous) {
                // Niemals unbemerkt an einen anderen Tisch wechseln.
                tables.value = previous;
                if (!tables.value) {
                    tables.add(new Option(text('Bitte Tisch wählen', 'Choose a table'), ''), 0);
                    tables.selectedIndex = 0;
                }
            }
            describe();
        }
        tables.disabled = !offers.length;
        join.disabled = !tables.value;
        const message = offers.length
            ? text('Wähle einen Tisch und gib deinen Spielernamen ein.', 'Choose a table and enter your player name.')
            : text('Zurzeit wartet niemand. Die Liste wird automatisch aktualisiert.', 'Nobody is waiting. The list updates automatically.');
        if (help.textContent !== message) help.textContent = message;
    }

    async function refresh(body = null) {
        stop();
        const current = new AbortController();
        request = current;
        const timeout = setTimeout(() => current.abort(), 10000);
        const url = new URL(waiting.action);
        url.searchParams.set('waiting', '1');
        if (body) {
            join.disabled = true;
            tables.disabled = true;
        }
        try {
            const response = await fetch(url, {
                method: body ? 'POST' : 'GET', body, signal: current.signal, cache: 'no-store'
            });
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (request !== current) return;
            if (data.seated) {
                location.assign(waiting.action);
                return;
            }
            update(data.offers);
            if (body) {
                error.textContent = data.error;
                error.hidden = !data.error;
            }
        } catch {
            if (request !== current) return;
            help.textContent = text('Verbindung unterbrochen. Neuer Versuch …', 'Connection interrupted. Retrying …');
            join.disabled = tables.disabled = true;
        } finally {
            clearTimeout(timeout);
            if (request === current) {
                request = null;
                timer = setTimeout(refresh, 2000);
            }
        }
    }

    tables.addEventListener('change', () => {
        describe();
        join.disabled = !tables.value;
        error.hidden = true;
    });
    waiting.addEventListener('submit', event => {
        event.preventDefault();
        if (!join.disabled) refresh(new FormData(waiting));
    });
    // Das gemeinsame Fenster bleibt auch beim Austausch des Spielfeldes erhalten.
    document.addEventListener('click', event => {
        const button = event.target.closest('.offer-open, .waiting-open');
        if (!button) return;
        const list = button.classList.contains('waiting-open');
        waiting.hidden = !list;
        offer.hidden = list;
        dialog.setAttribute('aria-labelledby', list ? 'waitingTitle' : 'offerTitle');
        dialog.setAttribute('aria-describedby', list ? 'waitingHelp' : 'offerHelp');
        if (list) {
            snapshot = null;
            tables.replaceChildren();
            variant.textContent = '';
            tables.disabled = join.disabled = true;
            error.hidden = true;
            help.textContent = text('Suche offene Tische …', 'Looking for open tables …');
            refresh();
        }
        dialog.showModal();
    });
    dialog.addEventListener('close', stop);
    dialog.querySelectorAll('.offer-cancel').forEach(button => button.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('submit', event => event.stopPropagation());
})();
