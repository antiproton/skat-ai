/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  26.12.2026
 * Version:             0.9.9.33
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
    const findIndicator = () => document.querySelector('.offer-menu .waiting-open');
    let indicator = findIndicator();
    let available = 0;
    const label = indicator?.textContent.trim();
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

    function indicate(count) {
        available = count;
        if (!indicator) return;
        const title = count ? label + ' · ' + count : label;
        if (indicator.textContent !== title) indicator.textContent = title;
        indicator.toggleAttribute('data-available', count > 0);
    }

    // Die Online-Lobby aktualisiert sich bereits über table.js.
    function monitor() {
        if (!indicator || dialog.open) return;
        if (document.hidden) stop();
        else refresh(null, true);
    }

    async function refresh(body = null, background = false) {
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
            indicate(data.offers.length);
            if (background) return;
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
            indicate(0);
            if (background) return;
            help.textContent = text('Verbindung unterbrochen. Neuer Versuch …', 'Connection interrupted. Retrying …');
            join.disabled = tables.disabled = true;
        } finally {
            clearTimeout(timeout);
            if (request === current) {
                request = null;
                timer = background ? setTimeout(monitor, 5000) : setTimeout(refresh, 2000);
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
    dialog.addEventListener('close', () => {
        stop();
        monitor();
    });
    // Im Mensch-Modus ersetzt jeder Zug den Hauptbereich samt Seitenleiste.
    if (indicator) {
        const parent = indicator.closest('main')?.parentElement;
        if (parent) {
            new MutationObserver(() => {
                const next = findIndicator();
                if (next === indicator) return;
                const appeared = !indicator && next;
                indicator = next;
                indicate(available);
                if (appeared) monitor();
            }).observe(parent, { childList: true });
        }
    }
    document.addEventListener('visibilitychange', monitor);
    monitor();
    dialog.querySelectorAll('.offer-cancel').forEach(button => button.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('submit', event => event.stopPropagation());
})();

// Auch Lobby und Online-Tische melden Anwesenheit, ohne den Spieltimer zu verändern.
(() => {
    const csrf = document.querySelector('#offerForm input[name=csrf]').value;
    const en = document.documentElement.lang === 'en';
    let panel = document.querySelector('.presence');
    let state;
    let timer;
    let busy = false;

    function display() {
        if (!panel) return;
        panel.hidden = false;
        panel.toggleAttribute('data-live', !!state);
        const count = panel.querySelector('.presence-count');
        const entries = [];
        if (state) {
            count.textContent = 1 + state.players.length + state.guests;
            const self = en ? 'You' : 'Du';
            entries.push(state.self ? state.self + ' (' + self + ')' : self, ...state.players);
            if (state.guests) {
                const unit = state.guests === 1 ? (en ? 'guest' : 'Gast') : (en ? 'guests' : 'Gäste');
                entries.push(state.guests + ' ' + unit);
            }
        } else {
            count.textContent = state === undefined ? '…' : '–';
            entries.push(state === undefined ? (en ? 'Loading …' : 'Lade …')
                : (en ? 'Connection interrupted' : 'Verbindung unterbrochen'));
        }
        panel.querySelector('ul').replaceChildren(...entries.map(name => {
            const item = document.createElement('li');
            item.textContent = name;
            return item;
        }));
    }

    async function refresh() {
        clearTimeout(timer);
        if (busy) return;
        busy = true;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 10000);
        try {
            const response = await fetch('online/presence.php', {
                method: 'POST', body: new URLSearchParams({csrf}), signal: controller.signal, cache: 'no-store'
            });
            if (!response.ok) throw Error();
            state = await response.json();
        } catch {
            state = null;
        } finally {
            busy = false;
            clearTimeout(timeout);
            timer = setTimeout(refresh, 15000);
            display();
        }
    }

    if (panel) {
        document.addEventListener('toggle', event => {
            if (event.target === panel && panel.open) refresh();
        }, true);
        display();
        new MutationObserver(() => {
            const next = document.querySelector('.presence');
            if (!next || panel === next) return;
            next.open = panel.open;
            panel = next;
            display();
        }).observe(document.body, {childList:true});
    }
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
    window.addEventListener('pageshow', event => { if (event.persisted) refresh(); });
    refresh();
})();
