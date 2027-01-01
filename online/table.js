/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  01.01.2027
 * Version:             0.9.9.140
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
function syncTools() {
    document.getElementById('giftTab').disabled = !main.querySelector('#giftRest:enabled');
    document.getElementById('revealTab').disabled = !main.querySelector('#revealHand:enabled');
}
syncTools();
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
    panelTitle.textContent = recall ? recallTab.title : scoresTitle;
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
// Auch nach einem Tischupdate dieselbe Sicherheitsabfrage wie auf dem Smartphone nutzen.
document.getElementById('giftTab')?.addEventListener('click', () => main.querySelector('#giftRest')?.click());
document.getElementById('revealTab')?.addEventListener('click', () => main.querySelector('#revealHand')?.click());
document.getElementById('resignTab')?.addEventListener('click', () => {
    main.querySelector('.score-tools .resign-series')?.click();
});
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
const watching = document.body.classList.contains('spectator');
const runBots = document.getElementById('watchRun');
const botSpeed = document.getElementById('watchSpeed');
const englishTable = document.documentElement.lang === 'en';
// Pause gilt nur für diese Serie in diesem Tab, auch nach F5.
const pauseKey = 'skat.pausedSeries';
const seriesId = () => main.querySelector('input[name="id"]')?.value;
let paused = false;
if (runBots) {
    try { paused = sessionStorage.getItem(pauseKey) === seriesId(); } catch {}
}
function watchLabels() {
    if (!runBots) return;
    const label = paused ? (englishTable ? 'Resume' : 'Fortsetzen') : 'Pause';
    runBots.textContent = label;
    for (const button of document.querySelectorAll('#giftRest, #giftTab')) {
        button.title = label;
        button.setAttribute('aria-label', label);
        button.querySelector('use').setAttribute('href', paused ? '#tool-resume' : '#tool-gift');
    }
    for (const button of document.querySelectorAll('#revealHand, #revealTab')) {
        button.setAttribute('aria-pressed', String(!document.body.classList.contains('closed-hands')));
    }
}
function nextBotAction() {
    if (request || !main.querySelector('form[data-plays]')) return;
    const body = new FormData(main.querySelector('form'));
    body.set('action', watching ? 'tick' : 'botStep');
    sync(body);
}
function pauseBots(value, remember = true) {
    paused = value;
    if (remember) {
        try {
            if (value) sessionStorage.setItem(pauseKey, seriesId());
            else sessionStorage.removeItem(pauseKey);
        } catch { /* Ohne Browserspeicher gilt die Pause bis zum Neuladen. */ }
    }
    clearTimeout(timer);
    watchLabels();
    if (!request) scheduleSync();
}
if (botSpeed) {
    const speedKey = watching ? 'skat.watchSpeed' : 'skat.soloSpeed';
    try { botSpeed.value = localStorage.getItem(speedKey) || botSpeed.value; } catch {}
    function speedLabel() {
        const seconds = Number(botSpeed.value) / 1000;
        botSpeed.nextElementSibling.textContent = seconds.toLocaleString(englishTable ? 'en' : 'de') + ' s';
    }
    speedLabel();
    botSpeed.oninput = () => {
        speedLabel();
        try { localStorage.setItem(speedKey, botSpeed.value); } catch {}
        if (!request) { clearTimeout(timer); scheduleSync(); }
    };
}
if (runBots) {
    runBots.onclick = () => pauseBots(!paused);
    document.getElementById('watchStep').onclick = () => {
        pauseBots(true);
        nextBotAction();
    };
    main.addEventListener('click', event => {
        if (event.target.closest('#giftRest')) pauseBots(!paused);
        if (event.target.closest('#revealHand')) {
            document.body.classList.toggle('closed-hands');
            watchLabels();
        }
    });
    watchLabels();
}


// Die Zeit kommt auch bei unverändertem Spielfeld vom Server.
let countdown;
function showWarning(seconds) {
    clearInterval(countdown);
    const warning = main.querySelector('#idleWarning');
    if (!warning) return;
    warning.hidden = !seconds;
    if (!seconds) return;
    const deadline = Date.now() + seconds * 1000;
    function tick() {
        const left = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
        warning.textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
        if (!left) clearInterval(countdown);
    }
    tick();
    countdown = setInterval(tick, 1000);
}
showWarning(Number(main.querySelector('#idleWarning')?.dataset.seconds));

// Die Restzeit kommt vom Server. Eine lokale Uhrzeit ist nicht erforderlich.
let startTick;
function scheduleSync() {
    clearTimeout(startTick);
    if (watching && (!runBots || main.querySelector('#resultTitle') || document.hidden)) return;
    const counter = main.querySelector('[data-start-ms]');
    if (!counter || !offline.hidden) {
        if (watching) {
            if (!offline.hidden) timer = setTimeout(sync, 2000);
            else if (!paused) timer = setTimeout(nextBotAction, Number(botSpeed.value));
            return;
        }
        if (botSpeed && offline.hidden && main.querySelector('form[data-bot-turn]')) {
            if (!document.hidden) timer = setTimeout(nextBotAction, Number(botSpeed.value));
            return;
        }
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
            if (watching && nextGame) nextBotAction();
            else sync();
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
    if (body && !watching) main.inert = true;
    try {
        const response = await fetch(url, {
            method: body ? 'POST' : 'GET', body, signal: current.signal, cache: 'no-store'
        });
        if (watching && response.status === 409) {
            location.reload();
            return;
        }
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
            syncTools();
            watchLabels();
            if (scoreDialog.open) refreshPanel();
            setupContractSelect();
            scheduleTrickClear();
            if (details && main.querySelector('details')) main.querySelector('details').open = true;
        }
        if (request !== current) return;
        showWarning(Number(response.headers.get('X-Skat-Warning')));
        offline.hidden = true;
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
        clearTrickTimer = setTimeout(() => trick.replaceChildren(), Number(trick.dataset.clearMs));
    }
}
scheduleTrickClear();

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
    if (watching && button?.value === 'startBots') return;
    if (watching && ['leave', 'resignSeries'].includes(button?.value)) {
        event.preventDefault();
        const wasPaused = paused;
        if (runBots) pauseBots(true, false);
        const label = button.getAttribute('aria-label') || button.textContent.trim();
        const confirmed = await skatPrompt(label + '?', button.dataset.confirm, label, englishTable ? 'Cancel' : 'Abbrechen');
        if (!confirmed) {
            if (runBots) pauseBots(wasPaused, false);
            return;
        }
        const form = main.querySelector('form');
        const action = document.createElement('input');
        action.type = 'hidden';
        action.name = 'action';
        action.value = button.value;
        form.append(action);
        form.submit();
        return;
    }
    if (watching && button?.value === 'rematch') paused = false;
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
        const label = button.getAttribute('aria-label') || button.textContent.trim();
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
    if (watching && !runBots) return;
    if (botSpeed) { clearTimeout(timer); clearTimeout(startTick); }
    if (!document.hidden && !request) sync();
});
scheduleSync();
