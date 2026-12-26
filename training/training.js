/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    19.12.2026
 * Letzte Bearbeitung:  26.12.2026
 * Version:             0.9.9.19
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

function seriesMode(series) {
    if (series.discard) return 'discard';
    if (series.defence) return 'defence';
    if (series.bidding) return 'bidding';
    return series.comparison ? 'compare' : 'series';
}

function describe() {
    const pairs = format(Number(element('target').value) / 2);
    const bidding = element('mode').value === 'bidding';
    element('targetLabel').textContent = bidding ? t('Runden', 'Rounds') : t('Spiele', 'Games');
    if (bidding) {
        element('description').textContent = t(
            'Jede der ' + pairs + ' Verteilungen wird zweimal gereizt. Auch eingepasste Runden zählen.',
            'Each of the ' + pairs + ' deals is auctioned twice. Passed-out rounds count too.'
        );
        return;
    }
    if (element('mode').value === 'discard') {
        element('description').textContent = t(
            'Der Alleinspieler bekommt in jedem der ' + pairs + ' Paare dieselben zwölf Karten. Beide Strategien bewerten alle 66 Möglichkeiten zum Drücken.',
            'The declarer gets the same twelve cards in each of the ' + pairs + ' pairs. Both strategies evaluate all 66 possible discards.'
        );
        return;
    }
    if (element('mode').value === 'defence') {
        element('description').textContent = t(
            'Die Bots spielen ' + pairs + ' Farbspiele ohne Zusatzansage jeweils zweimal. Nur die beiden Gegenspieler wechseln ihre Taktik.',
            'The bots play ' + pairs + ' suit games without additional announcements twice each. Only the two defenders change tactics.'
        );
        return;
    }
    element('description').textContent = element('mode').value === 'compare'
        ? t('Die Bots spielen jede der ' + pairs + ' Verteilungen zweimal. Nur am Testplatz wechselt die Strategie.',
            'The bots play each of the ' + pairs + ' deals twice. Only the test seat changes strategy.')
        : t('Drei Bots mit festen Strategien. Jede Serie startet bei 1000 Elo. Die gespeicherten Wertungen bleiben unverändert.',
            'Three bots with fixed strategies. Each series starts at 1000 Elo. Saved ratings stay unchanged.');
}

function showRole(row, wins, total) {
    const cell = row.insertCell();
    cell.textContent = total ? format(100 * wins / total, 2) + ' %' : '–';
    if (total) {
        const count = document.createElement('span');
        count.textContent = format(wins) + '/' + format(total);
        cell.append(count);
    }
}

function showVersion(row, label, version) {
    const name = row.insertCell();
    name.textContent = label;
    const number = document.createElement('span');
    number.textContent = version;
    name.append(number);
}

function renderBidding(stats) {
    const n = stats?.pairs ?? 0;
    element('bidPairs').textContent = format(n) + t(' Paare', ' pairs');
    const body = element('bidRates');
    body.replaceChildren();
    for (const [i, label] of ['A', 'B'].entries()) {
        const row = body.insertRow();
        showVersion(row, label, stats?.strategies[i] ?? element('bidding').dataset[i ? 'current' : 'previous']);
        showRole(row, stats?.soloWins[i], stats?.solo[i]);
        row.insertCell().textContent = n ? format(stats.score[i]) : '–';
        row.insertCell().textContent = n ? format(stats.pointsPerDeal[i], 2) : '–';
    }
    element('bidDelta').textContent = n ? (stats.difference > 0 ? '+' : '') + format(stats.difference, 2)
        + t(' Punkte je Gebung', ' points per deal') : '–';
    const counts = values => 'A ' + format(values[0]) + ' / B ' + format(values[1]);
    element('bidDetails').textContent = n ? [
        t('Siege insgesamt ', 'Total wins ') + counts(stats.soloWins.map((wins, i) => wins + stats.defenceWins[i])),
        t('Eingepasst ', 'Passed out ') + counts(stats.passed),
        t('Überreizt ', 'Overbid ') + counts(stats.overbids)
    ].join(' · ') : '';
}

function renderDiscard(stats, body, n) {
    element('opponents').textContent = t(
        'Nur der Alleinspieler ändert das Drücken. Alle spielen mit Taktik 5. „Ø Skat“ zeigt die gedrückten Augen, „Ø Augen“ die Gesamtaugen einschließlich Skat.',
        'Only the declarer’s discard strategy changes. All bots use Tactics 5. “Avg skat” counts the discarded card points. “Avg total” includes the skat.'
    );
    for (const [i, label] of ['A', 'B'].entries()) {
        const row = body.insertRow();
        showVersion(row, label, stats?.strategies[i] ?? element('discardHead').dataset[i ? 'current' : 'previous']);
        row.insertCell().textContent = n ? format(stats.skatEyes[i] / n, 2) : '–';
        row.insertCell().textContent = n ? format(stats.eyes[i] / n, 2) : '–';
        showRole(row, stats?.wins[i], n);
    }
    element('discardDetails').textContent = n ? [
        t('Abweichende Kartenpaare ', 'Different discards ') + format(stats.changed) + ' / ' + format(n),
        t('Spielpunkte je Partie ', 'Score per game ') + 'A ' + format(stats.score[0] / n, 2)
            + ' / B ' + format(stats.score[1] / n, 2)
    ].join(' · ') : '';
    const skipped = format(stats?.skipped ?? 0);
    element('excluded').textContent = t(
        'Nur Farbspiele mit Skataufnahme zählen. Übersprungen wurden ' + skipped + ' Gebungen mit Handspiel, Grand oder Null.',
        'Only suit games with skat pickup count. The comparison skipped ' + skipped + ' deals with Hand, Grand or Null.'
    );
}

function renderDefence(stats, body, n) {
    element('opponents').textContent = t(
        'Beide Gegenspieler wechseln von Taktik 4 zu Taktik 5. Karten und Reizung bleiben gleich. Der Alleinspieler nutzt immer Taktik 4.',
        'Both defenders switch from Tactics 4 to Tactics 5. Cards and bidding stay the same. The declarer always uses Tactics 4.'
    );
    const names = [t('A · Taktik 4', 'A · Tactics 4'), t('B · Taktik 5', 'B · Tactics 5')];
    for (const [i, name] of names.entries()) {
        const row = body.insertRow();
        row.insertCell().textContent = name;
        row.insertCell().textContent = n ? format(stats.eyes[i] / n, 2) : '–';
        row.insertCell().textContent = n ? format(stats.wins[i]) : '–';
        row.insertCell().textContent = n ? format(100 * stats.wins[i] / n, 2) + ' %' : '–';
    }
    const skipped = format(stats?.skipped ?? 0);
    element('excluded').textContent = t(
        'Jeder Teamsieg zählt einmal. Wegen Grand, Null oder Zusatzansagen wurden ' + skipped + ' Gebungen übersprungen.',
        'Each team win counts once. The comparison skipped ' + skipped + ' deals with Grand, Null or additional announcements.'
    );
}

function renderStrategies(stats, body, n) {
    const rate = (wins, total) => total ? format(100 * wins / total, 2) + ' %' : '–';
    // Frühere Berichte behalten die damaligen Bezeichnungen.
    const candidate = stats?.strategies?.[1];
    let names = [t('A · Taktik 3', 'A · Tactics 3'), t('B · Taktik 4', 'B · Tactics 4')];
    let details = t(
        'Nur als Alleinspieler in Farbspielen ändert B das Trumpfspiel. Die beiden anderen Bots spielen wie A.',
        'B changes how it plays trumps only as declarer in suit games. The other two bots use A.'
    );
    if (candidate === 'tactics-v1') {
        names = ['A · Standard', t('B · Taktik', 'B · Tactics')];
        details = t('Beide Strategien spielen gegen zwei damalige Standardbots.',
            'Both strategies face two standard bots from that version.');
    } else if (candidate === 'tactics-v2') {
        names = ['A · 0.9.9.6', t('B · Taktik 2', 'B · Tactics 2')];
        details = t('A spielt wie in 0.9.9.6. B merkt sich gespielte Karten und fehlende Farben. Die beiden anderen Bots spielen wie A.',
            'A plays as in 0.9.9.6. B tracks played cards and missing suits. The two other bots use A.');
    } else if (candidate === 'tactics-v3') {
        names = [t('A · Taktik 2', 'A · Tactics 2'), t('B · Taktik 3', 'B · Tactics 3')];
        details = t('In Farbspielen setzt B als Gegenspieler hohe Karten früher ein und spart Trumpf. Die beiden anderen Bots spielen wie A.',
            'When defending suit games, B plays high cards earlier and saves trumps. The other two bots use A.');
    }
    element('opponents').textContent = details;
    for (const [i, name] of names.entries()) {
        const solo = stats?.soloWins[i] ?? 0;
        const defence = stats?.defenceWins[i] ?? 0;
        const row = body.insertRow();
        row.insertCell().textContent = name;
        showRole(row, solo, stats?.solo);
        showRole(row, defence, n - (stats?.solo ?? 0));
        row.insertCell().textContent = rate(solo + defence, n);
    }
}

function renderComparison(stats, mode) {
    const n = stats?.pairs ?? 0;
    const options = {
        compare: ['strategyHead', renderStrategies],
        defence: ['defenceHead', renderDefence],
        discard: ['discardHead', renderDiscard]
    };
    const [head, drawRows] = options[mode];
    element('comparisonTitle').textContent = element('mode').querySelector('option[value="' + mode + '"]').textContent;
    element('pairs').textContent = format(n) + t(' Paare', ' pairs');
    for (const [id] of Object.values(options)) {
        element(id).hidden = id !== head;
    }
    element('excluded').hidden = mode === 'compare';
    element('discardDetails').hidden = mode !== 'discard';
    const body = element('rates');
    body.replaceChildren();
    drawRows(stats, body, n);
    const signed = value => (value > 0 ? '+' : '') + format(value, 2);
    const unit = t(' Prozentpunkte', ' percentage points');
    element('delta').textContent = n ? signed(stats.differencePP) + unit : '–';
    element('outcomes').textContent = n ? [
        t('Nur A gewinnt ', 'Only A wins ') + format(stats.onlyA),
        t('Nur B gewinnt ', 'Only B wins ') + format(stats.onlyB),
        t('Beide gewinnen ', 'Both win ') + format(stats.both),
        t('Beide verlieren ', 'Both lose ') + format(stats.neither)
    ].join(' · ') : '';
    const ci = stats?.interval95PP;
    element('verdict').textContent = '';
    if (!ci) {
        element('interval').textContent = t('Das 95-%-Intervall erscheint am Serienende.',
            'The 95% interval appears at the end of the series.');
        return;
    }
    const [low, high] = ci;
    element('interval').textContent = t('95-%-Intervall nach Hoeffding von ', '95% Hoeffding interval from ')
        + signed(Math.floor(low * 100) / 100) + t(' bis ', ' to ') + signed(Math.ceil(high * 100) / 100) + unit;
    element('verdict').textContent = low > 0 ? t('Vorteil für B in diesem Vergleich.', 'B leads in this comparison.')
        : high < 0 ? t('Vorteil für A in diesem Vergleich.', 'A leads in this comparison.')
        : t('Kein eindeutiger Vorteil.', 'No clear advantage.');
}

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

    element('mode').disabled = running || failed;
    const selection = element('mode').value;
    const mode = s ? seriesMode(s) : selection;
    element('selectionNote').hidden = !s || (selection === mode && Number(element('target').value) === target);
    const paired = mode === 'compare' || mode === 'defence' || mode === 'discard';
    const bidding = mode === 'bidding';
    element('playedLabel').textContent = bidding ? t('Reizungen', 'Auctions') : t('Gewertet', 'Rated');
    element('speedLabel').textContent = bidding ? t('Runden/s', 'Rounds/s') : t('Spiele/s', 'Games/s');
    element('bidding').hidden = !bidding;
    element('comparison').hidden = !paired;
    element('regular').hidden = paired || bidding;
    if (bidding) {
        renderBidding(s?.bidding);
        return;
    }
    if (paired) {
        renderComparison(s?.[mode === 'compare' ? 'comparison' : mode], mode);
        return;
    }
    const body = element('seats');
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
        body: new URLSearchParams({action, token, revision: state.revision, mode: element('mode').value, target: element('target').value})
    });
    if (!response.ok) throw new Error(String(response.status));
    Object.assign(state, await response.json());
}

async function run(fresh) {
    if (running || failed) return;
    if (fresh && state.series && !await skatPrompt(
        t('Bisherige Serie ersetzen?', 'Replace the current series?'),
        t('Die bisherigen Ergebnisse werden überschrieben.', 'The previous results will be overwritten.'),
        t('Neue Serie starten', 'Start new series'), t('Abbrechen', 'Cancel')
    )) return;
    if (!fresh) {
        element('mode').value = seriesMode(state.series);
        element('target').value = state.series.target;
        describe();
    }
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
element('target').onchange = element('mode').onchange = () => {
    describe();
    render();
};
if (state.series) {
    element('mode').value = seriesMode(state.series);
}
describe();
render();
