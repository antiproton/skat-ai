/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  01.01.2027
 * Version:             0.9.9.132
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
'use strict';
const offerPoll = JSON.parse(document.body.dataset.settings).poll;
document.querySelector('a[href="#guide"]')?.addEventListener('click', () => {
    document.getElementById('guide').open = true;
});

(() => {
    const dialog = document.getElementById('offerDialog');
    const offer = document.getElementById('offerForm');
    const waiting = document.getElementById('waitingForm');
    const pending = document.getElementById('pendingOffer');
    const home = 'index.php?lang=' + document.documentElement.lang;
    const tables = document.getElementById('waitingTable');
    const help = document.getElementById('waitingHelp');
    const variant = document.getElementById('waitingVariant');
    const error = document.getElementById('waitingError');
    const join = waiting.querySelector('button[type=submit]');
    const text = (de, en) => document.documentElement.lang === 'en' ? en : de;
    const nameKey = 'skat-player-name:' + new URL(waiting.action).pathname;
    const names = [offer, waiting].map(form => form.elements.namedItem('name'));
    function saveName(field) {
        const name = field.value.trim();
        for (const other of names) if (other !== field) other.value = name;
        try { localStorage.setItem(nameKey, name); } catch {}
    }
    for (const field of names) {
        field.addEventListener('change', () => saveName(field));
        field.form.addEventListener('submit', () => saveName(field));
    }
    const mode = document.getElementById('offerMode');
    const publish = offer.querySelector('[value=create]');
    const offerHelp = document.getElementById('offerHelp');
    const defaultHelp = offerHelp.textContent;
    const defaultLabel = publish.textContent;
    const title = document.getElementById('offerTitle');
    const defaultTitle = title.textContent;
    function describeMode() {
        const solo = mode.value === '1';
        title.textContent = solo ? text('Gegen zwei Bots', 'Against two bots') : defaultTitle;
        publish.textContent = solo ? text('Spiel starten', 'Start game') : defaultLabel;
        offerHelp.textContent = solo
            ? text('Du spielst gegen zwei Bots. Der Countdown startet sofort.', 'You play against two bots. The countdown starts immediately.')
            : defaultHelp;
    }
    mode.addEventListener('change', describeMode);
    const findIndicator = () => document.querySelector('.offer-menu .waiting-open');
    let indicator = findIndicator();
    let available = 0;
    const label = indicator?.textContent.trim();
    let timer;
    let request;
    let snapshot;
    let automatic = false;
    // Nur Tisch-IDs merken. Abbrechen gilt auch nach dem Neuladen dieses Tabs.
    const seenKey = 'skat-seen-offers:' + new URL(waiting.action).pathname;
    let seen = new Set();
    try {
        seen = new Set(JSON.parse(sessionStorage.getItem(seenKey) || '[]'));
    } catch { /* Ohne Sitzungsspeicher gilt die Liste bis zum Seitenwechsel. */ }

    function remember(offers) {
        seen = new Set(offers.map(table => table.id));
        try { sessionStorage.setItem(seenKey, JSON.stringify([...seen])); } catch {}
    }

    const inLobby = () => document.querySelector('main .lobby .waiting-open');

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
        // Auf der Startseite zählen Personen, in der Seitenleiste wie bisher offene Tische.
        const total = indicator.querySelector('[data-waiting]');
        if (total) {
            const value = String(count ?? '–');
            if (total.textContent !== value) total.textContent = value;
            indicator.toggleAttribute('data-available', count > 0);
            return;
        }
        const title = count ? label + ' · ' + count : label;
        if (indicator.textContent !== title) indicator.textContent = title;
        indicator.toggleAttribute('data-available', count > 0);
    }

    // Nur freie Spieler benachrichtigen, nie am eigenen Online-Tisch.
    function monitor() {
        if (pending) return;
        if (dialog.open || (!indicator && !inLobby())) return;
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
            indicate(indicator?.querySelector('[data-waiting]')
                ? data.offers.reduce((sum, table) => sum + table.names.length, 0)
                : data.offers.length);
            let incoming;
            if (background) {
                if (data.seated || document.hidden || (!indicator && !inLobby())) return;
                incoming = data.offers.find(table => !seen.has(table.id));
                if (!incoming || document.querySelector('dialog[open]')) return;
                showDialog(true, incoming);
                background = false;
            }
            if (data.seated) {
                location.assign(data.pending ? home : waiting.action);
                return;
            }
            update(data.offers);
            if (incoming) {
                tables.value = incoming.id;
                describe();
            }
            remember(data.offers);
            if (automatic && !body && !data.offers.length) {
                dialog.close();
                return;
            }
            if (body) {
                error.textContent = data.error;
                error.hidden = !data.error;
            }
        } catch {
            if (request !== current) return;
            indicate(null);
            if (background) return;
            help.textContent = text('Verbindung unterbrochen. Neuer Versuch …', 'Connection interrupted. Retrying …');
            join.disabled = tables.disabled = true;
        } finally {
            clearTimeout(timeout);
            if (request === current) {
                request = null;
                timer = background ? setTimeout(monitor, offerPoll.offers_ms) : setTimeout(refresh, offerPoll.dialog_ms);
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
    function showDialog(list, incoming = null) {
        try {
            const saved = localStorage.getItem(nameKey);
            if (saved !== null) for (const field of names) field.value = saved;
        } catch { /* Ohne Browserspeicher bleibt der Sitzungsname erhalten. */ }
        describeMode();
        automatic = !!incoming;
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
            if (!incoming) refresh();
        } else {
            stop();
        }
        dialog.showModal();
    }
    document.addEventListener('click', event => {
        const button = event.target.closest('.offer-open, .waiting-open');
        if (!button || dialog.open) return;
        // Auf der Startseite kann die Kachel die Tischbesetzung direkt vorgeben.
        if (button.dataset.humans) mode.value = button.dataset.humans;
        showDialog(button.classList.contains('waiting-open'));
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
    // table.js ersetzt die Lobby auch nach dem Verlassen einer Partie.
    if (!indicator && document.querySelector('main form[data-stamp]')) {
        new MutationObserver(monitor).observe(document.querySelector('main'), {childList:true});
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
    const active = document.querySelector('.live-stats [data-active]');
    const waiting = document.querySelector('.live-stats > span [data-waiting]');
    let state;
    let timer;
    let busy = false;

    function display() {
        if (!panel) return;
        panel.hidden = false;
        panel.toggleAttribute('data-live', !!state);
        const count = panel.querySelector('.presence-count');
        if (active) active.textContent = state?.active ?? '–';
        if (waiting) waiting.textContent = state?.waiting ?? '–';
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
                method: 'POST', body: new URLSearchParams(active ? {csrf, stats: 1} : {csrf}), signal: controller.signal, cache: 'no-store'
            });
            if (!response.ok) throw Error();
            state = await response.json();
        } catch {
            state = null;
        } finally {
            busy = false;
            clearTimeout(timeout);
            timer = setTimeout(refresh, offerPoll.presence_ms);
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
