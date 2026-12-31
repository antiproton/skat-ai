/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  31.12.2026
 * Version:             0.9.9.116
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
'use strict';

const tablePoll = JSON.parse(document.body.dataset.settings).poll;
const main = document.querySelector('main');
const offline = document.querySelector('#network');
// Die Seitenleiste bleibt bei normalen Spielzügen samt Scrollposition erhalten.
const scoreDialog = document.getElementById('scoreDialog');
const scoreContent = document.getElementById('scoreContent');
const wideTable = matchMedia('(min-width: 1050px)');
let scoreRequest;
let scoreKey;
let scoreStamp;
scoreContent.addEventListener('change', event => {
    if (event.target.id !== 'scoreSeries') return;
    scoreStamp = scoreKey = null;
    refreshScores();
});
async function refreshScores() {
    const button = main.querySelector('#showScores');
    if (!button) {
        scoreDialog.close();
        return;
    }
    button.setAttribute('aria-expanded', scoreTab.getAttribute('aria-expanded'));
    const id = main.querySelector('[name=id]').value;
    const key = id + ':' + button.dataset.scoreKey;
    const stamp = main.querySelector('form').dataset.stamp;
    if (stamp === scoreStamp) return;
    // Bei einem Zug nur das laufende Spiel laden, nicht alle bisherigen Abrechnungen.
    const live = scoreKey === key && scoreContent.querySelector('#scoreLive');
    scoreRequest?.abort();
    const current = new AbortController();
    scoreRequest = current;
    scoreStamp = stamp;
    const url = new URL(location.href);
    url.searchParams.set('scores', id);
    if (live) url.searchParams.set('live', '1');
    const selector = scoreContent.querySelector('#scoreSeries');
    if (!live && selector) url.searchParams.set('serie', selector.value);
    const timeout = setTimeout(() => current.abort(), 10000);
    try {
        const response = await fetch(url, {cache:'no-store', signal:current.signal});
        if (!response.ok) throw new Error();
        const html = await response.text();
        if (current !== scoreRequest || !scoreDialog.open) return;
        const scroll = scoreContent.scrollTop;
        const target = live || scoreContent;
        const previous = [...target.querySelectorAll('.score-game')];
        const restoreFocus = selector && document.activeElement === selector && !live;
        target.innerHTML = html;
        if (restoreFocus) scoreContent.querySelector('#scoreSeries')?.focus({preventScroll:true});
        scoreKey = key;
        for (const game of previous) {
            const next = scoreContent.querySelector('[data-game="' + game.dataset.game + '"]');
            if (!next) continue;
            next.open = game.open;
            const children = next.querySelectorAll('details');
            game.querySelectorAll('details').forEach((el, i) => { if (children[i]) children[i].open = el.open; });
        }
        scoreContent.scrollTop = scroll;
    } catch {
        if (current !== scoreRequest) return;
        scoreKey = scoreStamp = null;
        scoreContent.textContent = document.documentElement.lang === 'en'
            ? 'Scores unavailable. Reopen to retry.' : 'Spielstand nicht verfügbar. Bitte erneut öffnen.';
    } finally {
        clearTimeout(timeout);
    }
}
const scoreTab = document.getElementById('scoreTab');
const recallTab = document.getElementById('recallTab');
const panelTitle = document.getElementById('scoreTitle');
const scoresTitle = panelTitle.textContent;
let showingRecall = false;
function expandScores(expanded) {
    scoreDialog.classList.toggle('expanded', expanded);
    scoreTab.setAttribute('aria-expanded', String(expanded && !showingRecall));
    recallTab.setAttribute('aria-expanded', String(expanded && showingRecall));
    main.querySelector('#showScores')?.setAttribute('aria-expanded', String(expanded && !showingRecall));
    main.querySelector('#showRecall')?.setAttribute('aria-expanded', String(expanded && showingRecall));
}
function refreshPanel() {
    if (!showingRecall) return refreshScores();
    const cards = main.querySelector('#recallCards');
    if (!cards) return scoreDialog.close();
    main.querySelector('#showRecall')?.setAttribute('aria-expanded', recallTab.getAttribute('aria-expanded'));
    scoreContent.replaceChildren(cards.content.cloneNode(true));
}
function resetPanel() {
    scoreRequest?.abort();
    scoreRequest = scoreKey = scoreStamp = null;
    scoreContent.replaceChildren();
}
async function closeScores() {
    if (!scoreDialog.open) return;
    expandScores(false);
    // Erst nach dem Einfahren schließen. Ein erneuter Klick kehrt die Bewegung um.
    await Promise.allSettled(scoreDialog.getAnimations().map(animation => animation.finished));
    if (!scoreDialog.classList.contains('expanded')) scoreDialog.close();
}
function toggleScores(recall) {
    if (scoreDialog.classList.contains('expanded') && showingRecall === recall) return closeScores();
    if (showingRecall !== recall) resetPanel();
    showingRecall = recall;
    panelTitle.textContent = recall ? main.querySelector('#showRecall').textContent.trim() : scoresTitle;
    if (!recall && !scoreContent.childElementCount) {
        scoreContent.textContent = document.documentElement.lang === 'en' ? 'Loading …' : 'Lade Spielstand …';
    }
    if (!scoreDialog.open) {
        if (wideTable.matches) scoreDialog.show();
        else scoreDialog.showModal();
        // Die Startposition vor der ersten Bewegung berechnen lassen.
        scoreDialog.getBoundingClientRect();
    }
    expandScores(true);
    refreshPanel();
}
main.addEventListener('click', event => {
    if (event.target.closest('#showScores')) toggleScores(false);
    if (event.target.closest('#showRecall')) toggleScores(true);
});
scoreTab.addEventListener('click', () => toggleScores(false));
recallTab.addEventListener('click', () => toggleScores(true));
scoreDialog.querySelector('button').addEventListener('click', closeScores);
scoreDialog.addEventListener('cancel', event => {
    event.preventDefault();
    closeScores();
});
wideTable.addEventListener('change', () => scoreDialog.close());
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && scoreDialog.open && !document.querySelector('dialog:modal')) closeScores();
});
scoreDialog.addEventListener('close', () => {
    if (scoreDialog.open) return;
    expandScores(false);
    resetPanel();
    const button = wideTable.matches ? (showingRecall ? recallTab : scoreTab)
        : main.querySelector(showingRecall ? '#showRecall' : '#showScores');
    button?.focus({preventScroll:true});
});

let timer;
let request;

// Die Zeit kommt auch bei unverändertem Spielfeld vom Server.
const warning = document.getElementById('idleWarning');
let countdown;
function showWarning(seconds) {
    clearInterval(countdown);
    warning.hidden = !seconds;
    if (!seconds) return;
    const deadline = Date.now() + seconds * 1000;
    function tick() {
        const left = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
        warning.querySelector('strong').textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
        if (!left) clearInterval(countdown);
    }
    tick();
    countdown = setInterval(tick, 1000);
}
showWarning(Number(warning.dataset.seconds));

// Die Restzeit kommt vom Server. Eine lokale Uhrzeit ist nicht erforderlich.
let startTick;
function scheduleSync() {
    clearTimeout(startTick);
    const counter = main.querySelector('[data-start-ms]');
    if (!counter || !offline.hidden) {
        // Während des Kartenspiels auch kurze Stichpausen zeitnah anzeigen.
        const fast = offline.hidden && main.querySelector('.waiting-room, .felt.playing');
        timer = setTimeout(sync, document.hidden ? tablePoll.background_ms : fast ? tablePoll.active_ms : tablePoll.table_ms);
        return;
    }
    const nextGame = counter.closest('.next-round');
    const deadline = performance.now() + Number(counter.dataset.startMs);
    function tick() {
        const left = deadline - performance.now();
        if (left <= 0) {
            // Die drei Karten sofort abräumen, auch wenn die Serverantwort noch aussteht.
            main.querySelector('.trick:has(> div:nth-child(3))')?.replaceChildren();
            sync();
            return;
        }
        const seconds = Math.ceil(left / 1000);
        if (counter.textContent !== String(seconds)) counter.textContent = String(seconds);
        // Nur den sichtbaren Zwischenstand vertonen, ohne einen zweiten Timer.
        if (nextGame) main.dispatchEvent(new CustomEvent('skat:next-game-tick', {detail: seconds}));
        startTick = setTimeout(tick, left - (seconds - 1) * 1000 + 5);
    }
    tick();
}

async function sync(body = null) {
    clearTimeout(startTick);
    clearTimeout(timer);
    if (request) request.abort();
    const current = new AbortController();
    request = current;
    const timeout = setTimeout(() => current.abort(), 12000);
    const form = main.querySelector('form');
    const url = new URL(location.href);
    url.searchParams.set('fragment', '1');
    if (!body && !form.querySelector('[data-start-ms]')) url.searchParams.set('since', form.dataset.stamp);
    if (body) main.inert = true;
    try {
        const response = await fetch(url, {
            method: body ? 'POST' : 'GET', body, signal: current.signal, cache: 'no-store'
        });
        if (response.status === 403) {
            location.reload();
            return;
        }
        if (!response.ok) throw new Error();
        if (response.status !== 204) {
            const html = await response.text();
            if (request !== current) return;
            const details = form.querySelector('details')?.open;
            main.innerHTML = html;
            if (scoreDialog.open) refreshPanel();
            setupContractSelect();
            scheduleTrickClear();
            if (details && main.querySelector('details')) main.querySelector('details').open = true;
        }
        if (request !== current) return;
        showWarning(Number(response.headers.get('X-Skat-Warning')));
        offline.hidden = true;
        if (response.status !== 204) fitTable();
    } catch (error) {
        if (request === current) offline.hidden = false;
    } finally {
        clearTimeout(timeout);
        if (request === current) {
            main.inert = false;
            request = null;
            scheduleSync();
        }
    }
}

// Unabhängig von der Tischabfrage. Ein neuer Zug ersetzt das alte Element sofort.
let clearTrickTimer;
function scheduleTrickClear() {
    clearTimeout(clearTrickTimer);
    const trick = main.querySelector('.trick[data-clear-ms]');
    if (trick) {
        clearTrickTimer = setTimeout(() => {
            trick.replaceChildren();
            fitTable();
        }, Number(trick.dataset.clearMs));
    }
}
scheduleTrickClear();

// Das SVG-Blatt und der Stich teilen die freie Höhe. Texte und Schaltflächen
// behalten ihre Schriftgröße. Bei sehr kleinen Fenstern bleibt Scrollen möglich.
let fittedTable;
function fitTable() {
    const table = main.querySelector('.felt');
    if (!table || !matchMedia('(min-width: 900px)').matches) return;
    const top = table.getBoundingClientRect().top + window.scrollY;
    const height = Math.floor(window.innerHeight - top - 10);
    const available = Math.max(0, Math.min(height, 1280));
    const width = table.clientWidth;
    const empty = !!table.querySelector('.trick:not(:has(> div))');
    if (fittedTable?.empty === empty && fittedTable.table === table && fittedTable.width === width &&
        fittedTable.available === available && fittedTable.viewport === innerHeight) return;
    fittedTable = {table, width, available, empty, viewport: innerHeight};
    table.style.setProperty('--table-height', available + 'px');
    // Größtmögliche Kartenbreite suchen, auch bei mehrzeiligen Spielernamen.
    let low = 60, high = 196;
    while (low < high) {
        const size = Math.ceil((low + high) / 2);
        table.style.setProperty('--card-limit', size + 'px');
        if (table.offsetHeight > available) high = size - 1;
        else low = size;
    }
    table.style.setProperty('--card-limit', low + 'px');
}
const tableLayout = new ResizeObserver(fitTable);
tableLayout.observe(main);
tableLayout.observe(warning);
tableLayout.observe(offline);
tableLayout.observe(document.querySelector('header'));
window.addEventListener('resize', fitTable);

// Lange Ansagen umbrechen, die native Auswahlliste bleibt bedienbar.
function setupContractSelect() {
    const select = main.querySelector('.contract-select select');
    if (!select) return;
    const label = document.createElement('span');
    label.setAttribute('aria-hidden', 'true');
    const declare = main.querySelector('button[value=declare]');
    const update = () => {
        label.textContent = select.selectedOptions[0].text;
        declare.disabled = !select.value;
    };
    update();
    select.after(label);
    select.addEventListener('change', update);
}
setupContractSelect();
fitTable();

main.addEventListener('change', () => {
    const discard = main.querySelector('button[value=discard]');
    if (discard) discard.disabled = main.querySelectorAll('input:checked').length !== 2;
});

function discardName(id, en) {
    const suits = en ? {C: 'clubs', S: 'spades', H: 'hearts', D: 'diamonds'}
        : {C: 'Kreuz', S: 'Pik', H: 'Herz', D: 'Karo'};
    const ranks = en ? {J: 'Jack', Q: 'Queen', K: 'King', A: 'Ace'}
        : {J: 'Bube', Q: 'Dame', K: 'König', A: 'Ass'};
    const rank = ranks[id.slice(1)] ?? id.slice(1);
    return en ? rank + ' of ' + suits[id[0]] : suits[id[0]] + '-' + rank;
}

// Symbolkarten für die Ansage, unabhängig von den tatsächlichen Handkarten.
function declarationPreview(mode) {
    const game = mode.split(':')[0];
    const suits = {C: 'club', S: 'spade', H: 'heart', D: 'diamond'};
    const preview = document.createElement('div');
    preview.className = 'declaration-preview';
    preview.setAttribute('aria-hidden', 'true');
    if (game === 'null') {
        const zero = document.createElement('span');
        zero.textContent = '0';
        preview.append(zero);
        return preview;
    }
    const symbols = game === 'grand'
        ? Object.values(suits).map(suit => suit + '_jack')
        : [suits[game] + '_1'];
    for (const symbol of symbols) {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 169.075 244.64');
        const use = document.createElementNS(svg.namespaceURI, 'use');
        use.setAttribute('href', 'assets/cards/svg-cards.svg#' + symbol);
        svg.append(use);
        preview.append(svg);
    }
    return preview;
}

main.addEventListener('submit', async event => {
    const button = event.submitter;
    // Bei Rücknahme folgt der Browser direkt der Weiterleitung zum Spieltisch.
    if (!main.inert && button?.name === 'action' && button.value === 'withdraw') {
        clearTimeout(timer);
        clearTimeout(startTick);
        request?.abort();
        return;
    }
    event.preventDefault();
    if (!button || main.inert) return;
    const declaration = button.name === 'action' && button.value === 'declare';
    const discard = button.name === 'action' && button.value === 'discard';
    if (discard || declaration || button.hasAttribute('data-confirm')) {
        const en = document.documentElement.lang === 'en';
        const label = button.textContent.trim();
        let title = label + '?';
        let message = button.dataset.confirm || (en ? 'This closes the table for everyone.' : 'Damit schließt du den Tisch für alle Spieler.');
        let mode, cards, preview;
        if (discard) {
            cards = new FormData(event.target).getAll('cards[]');
            if (cards.length !== 2) return;
            // Nur die ausgewählten Kartenbilder kopieren, keine Eingabefelder.
            preview = document.createElement('div');
            preview.className = 'discard-preview';
            preview.setAttribute('aria-hidden', 'true');
            for (const image of event.target.querySelectorAll('.fan input:checked + svg')) {
                preview.append(image.cloneNode(true));
            }
            const pair = cards.map(id => discardName(id, en)).join(en ? ' and ' : ' und ');
            message = en ? `Discard ${pair}?` : `Möchtest du ${pair} drücken?`;
        } else if (declaration) {
            const select = event.target.elements.namedItem('mode');
            mode = select.value;
            if (!mode) return;
            const game = select.selectedOptions[0].text;
            preview = declarationPreview(mode);
            title = en ? 'Confirm declaration' : 'Spielwahl bestätigen';
            message = en ? `Declare “${game}”?` : `Möchtest du „${game}“ ansagen?`;
        }
        const confirmed = await skatPrompt(
            title, message,
            label, en ? 'Cancel' : 'Abbrechen', preview
        );
        if (!confirmed) return;
        // Nur das tatsächlich bestätigte Kartenpaar übernehmen.
        const changed = discard && new FormData(event.target).getAll('cards[]').join() !== cards.join();
        if (!event.target.isConnected || changed || (declaration && event.target.elements.namedItem('mode').value !== mode)) {
            await skatPrompt(
                en ? 'Table updated' : 'Tisch aktualisiert',
                en ? 'The action was not applied. Check the current game.' : 'Die Aktion wurde nicht ausgeführt. Bitte prüfe den aktuellen Spielstand.',
                'OK'
            );
            return;
        }
    }
    const body = new FormData(event.target);
    body.set(button.name, button.value);
    sync(body);
});

document.addEventListener('visibilitychange', () => {
    if (!document.hidden && !request) sync();
});
scheduleSync();
