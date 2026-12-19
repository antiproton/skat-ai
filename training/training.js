/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    19.12.2026
 * Letzte Bearbeitung:  19.12.2026
 * Version:             0.9.9.4
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
'use strict';

const element = id => document.getElementById(id);
const {token, version, ...state} = JSON.parse(document.querySelector('main').dataset.initial);
const lang = document.documentElement.lang;
const t = (de, en) => lang === 'de' ? de : en;
const format = (value, digits = 0) => value.toLocaleString(lang, {
    minimumFractionDigits: digits,
    maximumFractionDigits: digits
});
let running = false;
let pausing = false;
let failed = false;

function render() {
    const s = state.series;
    const played = s?.played ?? 0;
    const target = s?.target ?? Number(element('target').value);
    const complete = played === target;
    const old = s && s.version !== version;
    const progress = document.querySelector('progress');
    progress.max = target;
    progress.value = played;
    element('count').textContent = format(played) + ' / ' + format(target);
    element('played').textContent = format(played);
    element('passed').textContent = format(s?.passed ?? 0);
    element('time').textContent = format(s?.seconds ?? 0, 2) + ' s';
    element('speed').textContent = s?.seconds ? format(played / s.seconds, 1) : '–';

    let status = t('Bereit', 'Ready');
    if (s) status = complete ? t('Abgeschlossen', 'Completed') : t('Pausiert', 'Paused');
    if (old) status = t('Frühere Version', 'Earlier version') + ' ' + s.version;
    if (running) status = pausing ? t('Pausiere …', 'Pausing …') : t('Läuft', 'Running');
    if (failed) status = t('Stand neu laden', 'Reload current results');
    element('status').textContent = status;
    element('target').disabled = element('start').disabled = running || failed;
    element('start').textContent = s ? t('Neue Serie', 'New series') : t('Serie starten', 'Start series');
    element('toggle').hidden = !s || complete || old || failed;
    element('toggle').disabled = pausing;
    element('toggle').textContent = running ? 'Pause' : t('Fortsetzen', 'Resume');
    element('download').disabled = !s || running || failed;
    element('reload').hidden = !failed;

    const body = document.querySelector('tbody');
    body.replaceChildren();
    for (let seat = 0; seat < 3; seat++) {
        const bot = s?.bots[seat];
        const wins = played ? bot.soloWins + bot.defenceWins : 0;
        const row = body.insertRow();
        const values = [
            seat + 1,
            format(s?.elo[seat] ?? 1000, 1),
            bot?.solo ? format(bot.soloWins) + '/' + format(bot.solo) : '–',
            bot && played > bot.solo ? format(bot.defenceWins) + '/' + format(played - bot.solo) : '–',
            played ? format(100 * wins / played, 1) + ' %' : '–',
            format(bot?.score ?? 0)
        ];
        values.forEach(value => row.insertCell().textContent = value);
    }
}

async function request(action) {
    const response = await fetch('index.php', {
        method: 'POST',
        body: new URLSearchParams({action, token, revision: state.revision, target: element('target').value})
    });
    if (!response.ok) throw new Error(String(response.status));
    Object.assign(state, await response.json());
}

async function run(fresh) {
    if (running || failed) return;
    if (fresh && state.series && !confirm(t('Bisherige Serie ersetzen?', 'Replace the current series?'))) return;
    running = true;
    render();
    try {
        if (fresh) await request('start');
        while (!pausing && state.series.played < state.series.target) {
            render();
            await request('next');
        }
    } catch {
        // Nach einer unterbrochenen Antwort zuerst den Serverstand neu laden.
        failed = true;
    } finally {
        running = pausing = false;
        render();
    }
}

element('start').onclick = () => run(true);
element('toggle').onclick = () => {
    if (running) {
        pausing = true;
        render();
    } else {
        run(false);
    }
};
element('download').onclick = () => {
    const data = new Blob([JSON.stringify(state.series, null, 2)], {type: 'application/json'});
    const link = document.createElement('a');
    link.href = URL.createObjectURL(data);
    link.download = 'skat-training-' + state.series.startedUtc.replaceAll(':', '-') + '.json';
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 1000);
};
element('target').onchange = render;
if (state.series) element('target').value = state.series.target;
render();
