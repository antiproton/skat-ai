/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  27.12.2026
 * Version:             0.9.9.52
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

'use strict';
const localGame = JSON.parse(document.body.dataset.settings).local;
const english = document.documentElement.lang === 'en';
const translations = {
    "Verdeckte Karte": "Face-down card",
    "Alle drei Bots passen – neue Partie erforderlich": "All three bots pass – start a new game",
    "Alleinspieler: Bot ": "Declarer: Bot ",
    " · am Zug": " · to play",
    "Aufgedeckter Skat": "Revealed skat",
    "Gedrückte Karten": "Discarded cards",
    "Alle passen – eingepasst": "All pass – passed in",
    "Partie beendet – 10 Stiche": "Game over – 10 tricks",
    "Stiche: ": "Tricks: ",
    "/10 · Zug ": "/10 · Move ",
    " · Stich an Bot ": " · Trick to Bot ",
    " gewinnt": " wins",
    " und ": " and ",
    " gewinnen": " win",
    "Alleinspieler: ": "Declarer: ",
    " Augen · Gegenspieler: ": " card points · Defenders: ",
    " Augen": " card points",
    " · Spielpunkte: ": " · Game score: ",
    " · Überreizt": " · Overbid",
    "Partie beendet": "Game over",
    "Reizphase": "Bidding",
    "Die Bots reizen": "Bots are bidding",
    "an": "on",
    "aus": "off",
    "Passe.": "Pass.",
    "Ja.": "Yes.",
    " drückt diese Karten": " discards these cards",
    "Ich spiele ": "I play ",
    "reizt": "bids",
    "hält": "holds",
    "passt": "passes",
    "Alle passen": "All pass",
    "Reizen beendet – Bot ": "Bidding over – Bot ",
    " nimmt den Skat auf": " picks up the skat",
    " beginnt mit dem Reizen": " starts bidding",
    "Keine Reizaktion vorhanden": "No bidding action",
    "Eingepasst": "Passed in",
    "Am Zug: Bot ": "To play: Bot ",
    "Vergebene Augen: ": "Card points played: ",
    "Offen": "Open",
    "Spielprotokoll nicht verfügbar (Browserspeicher)": "Game log unavailable (browser storage)",
    " s/Zug": " s/move"
};
const tr = value => english ? (translations[value] ?? value) : value;
const frames=JSON.parse(document.getElementById('frames').textContent);
const suits= {
    C:'club',S:'spade',H:'heart',D:'diamond'
},ranks= {
    A:'1',J:'jack',Q:'queen',K:'king'
};
const auction = JSON.parse(document.getElementById('auction').textContent);
let pos=0,timer=null;
let autoStartTimer = null;
let auctionPos = 0;
let auctionDone = !auction.automatic;
let announcing = false;
let skatPhase = 0;
const contractName = document.getElementById('actualMode').textContent;
const auctionLive = document.getElementById('auctionLive');
const auctionHistory = document.getElementById('auctionHistory');
const auctionDisplay = document.getElementById('auctionDisplay');
const auctionHome = auctionDisplay.parentElement;
const resultDialog = document.getElementById('gameResultDialog');
const resultButton = document.getElementById('showGameResult');
let finalTrickTimer = null;

function showGameResult() {
    if (!auctionDone || !frames[pos].finished || resultDialog.open) return;
    if (finalTrickTimer !== null) {
        clearTimeout(finalTrickTimer);
        finalTrickTimer = null;
        document.getElementById('trick').hidden = true;
        document.getElementById('endMessage').hidden = false;
        document.getElementById('playArrow')?.remove();
    }
    const offer = document.getElementById('offerDialog');
    if (offer?.open) {
        offer.addEventListener('close', showGameResult, {once: true});
        return;
    }
    resultDialog.showModal();
}
resultButton.addEventListener('click', showGameResult);
resultDialog.addEventListener('close', () => resultButton.focus({preventScroll: true}));

function moveAuction(player) {
    const seat = document.getElementById('seat' + player);
    if (seat) seat.append(auctionDisplay);
}
function interval() {
    const speed = Number(document.getElementById('gameSpeed').value);
    return skatPhase || announcing ? Math.max(localGame.announcement_ms, speed)
        : auctionDone ? speed : Math.max(soundEnabled ? localGame.bid_sound_ms : localGame.bot_delay_ms, speed);
}
const protocolId = auction.id;

// Die Simulation ist bereits gespeichert. Neue Werte erst am Ende der Wiedergabe zeigen.
function renderElo(elo, finished) {
    if (!elo) return;
    elo.before.forEach((start, seat) => {
        const label = document.querySelector('#seat' + seat + ' .bot-elo');
        if (!label) return;
        const end = elo.after[seat];
        const delta = Math.round(end) - Math.round(start);
        label.textContent = finished
            ? 'Elo ' + Math.round(end) + ' (' + (delta > 0 ? '+' : '') + delta + ')'
            : 'Elo ' + Math.round(start);
    });
}
const progressKey = 'skat-ai-progress:' + protocolId;
function saveProgress() {
    try {
        localStorage.setItem(progressKey, JSON.stringify({pos, auctionPos, auctionDone, skatPhase}));
    } catch (error) {
        // Browserspeicher nicht verfügbar.
    }
}
try {
    const saved = JSON.parse(localStorage.getItem(progressKey));
    if (saved && Number.isInteger(saved.pos) && saved.pos >= 0 && saved.pos < frames.length &&
        Number.isInteger(saved.auctionPos) && saved.auctionPos >= 0 && saved.auctionPos <= auction.log.length + 1) {
        pos = saved.pos;
        skatPhase = [0,1,2].includes(saved.skatPhase) ? saved.skatPhase : 0;
        auctionPos = saved.auctionPos;
        auctionDone = !auction.automatic || saved.auctionDone === true;
    }
} catch (error) {
    // Ohne gespeicherten Fortschritt beginnen.
}
const protocolLink=document.getElementById('protocolLink');
protocolLink.href='protokoll.php?id='+encodeURIComponent(protocolId);
function card(c,back=false) {
    const ns='http://www.w3.org/2000/svg',svg=document.createElementNS(ns,'svg'),use=document.createElementNS(ns,'use');
    svg.setAttribute('class','card');
    svg.setAttribute('viewBox','0 0 169.075 244.64');
    svg.setAttribute('role','img');
    svg.setAttribute('aria-label',back?tr('Verdeckte Karte'):c.id);
    use.setAttribute('href','assets/cards/svg-cards.svg#'+(back?'back':suits[c.suit]+'_'+(ranks[c.rank]||c.rank)));
    svg.append(use);
    return svg;
}
// Karten nach Spielart sortieren und den Fächer symmetrisch berechnen.
function sortedHand(hand, mode) {
    const suitOrder = ['C', 'S', 'H', 'D'];
    const rankOrder = !mode || mode === 'null'
        ? ['A', 'K', 'Q', 'J', '10', '9', '8', '7']
        : ['A', '10', 'K', 'Q', '9', '8', '7'];
    function key(c) {
        if (mode && mode !== 'null' && c.rank === 'J') return suitOrder.indexOf(c.suit);
        if (mode && mode !== 'null' && c.suit === mode) return 4 + rankOrder.indexOf(c.rank);
        return 20 + suitOrder.indexOf(c.suit) * 10 + rankOrder.indexOf(c.rank);
    }
    return [...hand].sort((a, b) => key(a) - key(b));
}
function renderHand(hand, player, mode) {
    const ordered = sortedHand(hand, mode);
    const cards = ordered.map((c, i) => {
        const el = card(c);
        const offset = i - (ordered.length - 1) / 2;
        el.style.setProperty('--angle', (offset * 3.5) + 'deg');
        el.style.setProperty('--lift', (27 * Math.pow(offset / 4.5, 2)) + 'px');
        return el;
    });
    document.getElementById('hand' + player).replaceChildren(...cards);
}
function render(keepFinalTrick = false) {
    saveProgress();
    const skatBox = document.getElementById('skatBox');
    const destination = auctionDone && !skatPhase && auction.winner !== null ? document.getElementById('seat' + auction.winner) : document.querySelector('.center-cards');
    if (skatPhase) announcing = true;
    if (skatBox.parentElement !== destination) destination.prepend(skatBox);
    const s=frames[pos];
    const finished = auctionDone && s.finished;
    const original = auction.originalDeal;
    const visibleHands = original && (!auctionDone || skatPhase === 1) ? original.hands : s.hands;
    document.getElementById('auctionDisplay').hidden = !auction.automatic || (auctionDone && !auction.passed && !announcing);
    document.getElementById('trickTitle').hidden = true;
    document.getElementById('trick').hidden = !auctionDone || !!skatPhase || auction.passed || (s.finished && !keepFinalTrick);
    if (auctionDone && auction.passed) {
        auctionHome.prepend(auctionDisplay);
        auctionLive.textContent = tr('Alle drei Bots passen – neue Partie erforderlich');
    }
    const notice = document.getElementById('contractNotice');
    notice.hidden = !auctionDone || auction.passed || s.finished;
    document.getElementById('contractNoticeName').textContent = contractName;
    document.getElementById('contractNoticePlayer').textContent = auctionDone && auction.winner !== null ? tr('Alleinspieler: Bot ') + (auction.winner + 1) : '';
    visibleHands.forEach((h,p)=> {
        document.getElementById('seat' + p).classList.toggle('declarer', auctionDone && !auction.passed && auction.winner === p);
        renderHand(h, p, auctionDone ? auction.mode : null);
        document.getElementById('label' + p).textContent = 'Bot ' + (p + 1) + (auctionDone && s.turn === p ? tr(' · am Zug') : '');
    });
    document.getElementById('skat').replaceChildren(...(original && (!auctionDone || skatPhase === 1) ? original.skat : s.skat).map(c=>card(c, !skatPhase && (!auctionDone || auction.passed || !original || auction.hand))));
    skatBox.querySelector('span').textContent = skatPhase === 1 ? tr('Aufgedeckter Skat') : auctionDone && !auction.hand && original ? tr('Gedrückte Karten') : 'Skat';
    const last=s.history[s.history.length-1],plays=s.trick.length?s.trick:(last?last.plays:[]);
    document.getElementById('trick').replaceChildren(...plays.map(p=> {
        const el=document.createElement('span');el.append(card(p.card),document.createTextNode('Bot '+(p.player+1)));return el;
    }));
    document.getElementById('status').textContent=auction.passed?tr('Alle passen – eingepasst'):s.finished?tr('Partie beendet – 10 Stiche'):(tr('Stiche: ')+s.history.length+tr('/10 · Zug ')+pos+'/30'+(!s.trick.length&&last?tr(' · Stich an Bot ')+(last.winner+1):''));
    renderElo(auction.elo, finished);
    const endMessage = document.getElementById('endMessage');
    endMessage.hidden = !finished || auction.passed || keepFinalTrick;
    if (finished && !auction.passed) {
        const heading = endMessage.querySelector('strong');
        const detail = endMessage.querySelector('small');
        if (auction.winner !== null) {
            const declarer = auction.winner;
            const eyes = s.points[declarer] + s.skat.reduce((sum, c) => sum + c.value, 0);
            const opponents = [0, 1, 2].filter(p => p !== declarer);
            const won = auction.settlement ? auction.settlement.won : auction.mode === 'null'
                ? !s.history.some(h => h.winner === declarer)
                : eyes >= 61;
            heading.textContent = won ? 'Bot ' + (declarer + 1) + tr(' gewinnt')
                : opponents.map(p => 'Bot ' + (p + 1)).join(tr(' und ')) + tr(' gewinnen');
            detail.textContent = tr('Alleinspieler: ') + eyes + tr(' Augen · Gegenspieler: ') + (120 - eyes) + tr(' Augen');
            if (auction.settlement) {
                const result = auction.settlement;
                detail.textContent += tr(' · Spielpunkte: ') + (result.score > 0 ? '+' : '') + result.score;
                if (result.overbid) detail.textContent += tr(' · Überreizt');
                if (result.schwarz) detail.textContent += ' · Schwarz';
                else if (result.schneider) detail.textContent += ' · Schneider';
            }
        } else {
            heading.textContent = tr('Partie beendet');
            detail.textContent = s.points.map((eyes, p) => 'Bot ' + (p + 1) + ': ' + eyes + tr(' Augen')).join(' · ') + ' · Skat: ' + s.skat.reduce((sum, c) => sum + c.value, 0) + tr(' Augen');
        }
    }
    updateScores(s);
    if (!auctionDone) {
        document.getElementById('status').textContent = tr('Reizphase');
        document.getElementById('activeBot').textContent = tr('Die Bots reizen');
    }
    for (const id of ['skatBox', 'auctionWinner', 'auctionDetails', 'actualMode']) {
        const el = document.getElementById(id);
        if (el) el.hidden = id === 'skatBox' ? (auctionDone && (auction.passed || s.finished)) : !auctionDone;
    }
    document.getElementById('start').disabled = finished;
    document.getElementById('step').disabled = finished;
    document.getElementById('pause').disabled = finished;
    resultButton.hidden = !finished;
}
// Optionale deutsche Sprachausgabe während des Reizens.
const speech = window.speechSynthesis;
const soundButton = document.getElementById('auctionSound');
const canSpeak = Boolean(speech && window.SpeechSynthesisUtterance);
let soundEnabled = canSpeak && localGame.sound;
try {
    const storedSound = localStorage.getItem('skat-auction-sound');
    if (storedSound !== null) soundEnabled = canSpeak && storedSound === 'on';
} catch (error) {}
function updateSoundButton() {
    soundButton.disabled = !speech || !window.SpeechSynthesisUtterance;
    soundButton.checked = soundEnabled;
    document.getElementById('soundState').textContent = soundEnabled ? tr('an') : tr('aus');
}
soundButton.addEventListener('change', () => {
    soundEnabled = soundButton.checked;
    if (!soundEnabled) speech.cancel();
    try { localStorage.setItem('skat-auction-sound', soundEnabled ? 'on' : 'off'); } catch (error) {}
    updateSoundButton();
});
updateSoundButton();
function speakAuction(entry, message = null) {
    if (!soundEnabled) return;
    try {
        const voices = speech.getVoices().filter(v => (english ? /^en(?:[-_]|$)/i : /^de(?:[-_]|$)/i).test(v.lang));
        const phrase = message ?? (entry.action === 'pass' ? tr('Passe.') : entry.action === 'hold' ? tr('Ja.') : String(entry.value));
        const utterance = new SpeechSynthesisUtterance(phrase);
        utterance.lang = english ? 'en-GB' : 'de-DE';
        if (voices.length) utterance.voice = voices[entry.player % voices.length];
        utterance.pitch = [0.8, 1.15, 1.0][entry.player];
        utterance.rate = [0.95, 1.05, 1.0][entry.player];
        speech.cancel();
        speech.speak(utterance);
    } catch (error) {
        // Das Spiel bleibt auch ohne Sprachausgabe bedienbar.
    }
}
// Zugpfeil als unabhängige SVG-Ebene über dem Tisch.
let arrowTimer = null;
function showPlayArrow(player) {
    const table = document.querySelector('.game-layout .table');
    table.style.position = 'relative';
    const source = document.getElementById('hand' + player);
    const target = document.querySelector('#trick span:last-child .card');
    if (!source || !target) return;
    document.getElementById('playArrow')?.remove();
    clearTimeout(arrowTimer);
    const ns = 'http://www.w3.org/2000/svg';
    const bounds = table.getBoundingClientRect();
    const a = source.getBoundingClientRect();
    const b = target.getBoundingClientRect();
    const x1 = a.left + a.width / 2 - bounds.left;
    const y1 = (player === 0 ? a.top : a.bottom) - bounds.top;
    const x2 = b.left + b.width / 2 - bounds.left;
    const y2 = (player === 0 ? b.bottom : b.top) - bounds.top;
    const length = Math.hypot(x2 - x1, y2 - y1);
    if (length < 8) return;
    const ux = (x2 - x1) / length;
    const uy = (y2 - y1) / length;
    const endX = x2 - ux * 5;
    const endY = y2 - uy * 5;
    const color = ['#80d4ff', '#ffb56c', '#d4afff'][player];
    const svg = document.createElementNS(ns, 'svg');
    svg.id = 'playArrow';
    svg.setAttribute('viewBox', '0 0 ' + bounds.width + ' ' + bounds.height);
    svg.setAttribute('aria-hidden', 'true');
    Object.assign(svg.style, {
        position: 'absolute', inset: '0', width: '100%', height: '100%',
        pointerEvents: 'none', zIndex: '15', overflow: 'visible'
    });
    const line = document.createElementNS(ns, 'path');
    line.setAttribute('d', 'M ' + x1 + ' ' + y1 + ' L ' + endX + ' ' + endY);
    line.setAttribute('stroke', color);
    line.setAttribute('stroke-width', '4');
    line.setAttribute('stroke-linecap', 'round');
    line.setAttribute('fill', 'none');
    const head = document.createElementNS(ns, 'path');
    head.setAttribute('d', 'M ' + endX + ' ' + endY +
        ' L ' + (endX - ux * 14 - uy * 7) + ' ' + (endY - uy * 14 + ux * 7) +
        ' L ' + (endX - ux * 14 + uy * 7) + ' ' + (endY - uy * 14 - ux * 7) + ' Z');
    head.setAttribute('fill', color);
    svg.append(line, head);
    table.append(svg);
    // Pfeil ohne Blinken oder Überblendung anzeigen.
    arrowTimer = setTimeout(() => svg.remove(), localGame.arrow_ms);
}
function cancelAutoStart() {
    clearTimeout(autoStartTimer);
    autoStartTimer = null;
}
function pause() {
    cancelAutoStart();
    if (speech) speech.cancel();
    if(timer!==null) {
        clearInterval(timer);
        timer=null;
    }
}
function step() {
    if (document.getElementById('offerDialog')?.open) return;
    if (skatPhase === 1) {
        skatPhase = 2;
        auctionLive.textContent = 'Bot ' + (auction.winner + 1) + tr(' drückt diese Karten');
        render();
        return;
    }
    if (skatPhase === 2) {
        skatPhase = 0;
        auctionLive.textContent = tr('Ich spiele ') + contractName + '.';
        speakAuction({player: auction.winner}, auctionLive.textContent);
        render();
        return;
    }
    if (announcing) {
        if (soundEnabled && speech.speaking) return;
        announcing = false;
        render();
        if (timer !== null) { clearInterval(timer); timer = setInterval(step, interval()); }
        return;
    }
    if (!auctionDone) {
        const entry = auction.log[auctionPos++];
        if (entry) {
            moveAuction(entry.player);
            speakAuction(entry);
            auctionLive.textContent = 'Bot ' + (entry.player + 1) + ': ' + ({bid:tr('reizt'),hold:tr('hält'),pass:tr('passt')}[entry.action]) + (entry.action === 'pass' ? '' : ' ' + entry.value);
            const line = document.createElement('div');
            line.textContent = auctionLive.textContent;
            auctionHistory.append(line);
            auctionHistory.scrollTop = auctionHistory.scrollHeight;
            saveProgress();
            return;
        }
        auctionDone = true;
        if (auction.winner !== null) moveAuction(auction.winner);
        else auctionHome.prepend(auctionDisplay);
        auctionLive.textContent = auction.passed ? tr('Alle passen') : tr('Reizen beendet – Bot ') + (auction.winner + 1) + tr(' gewinnt');
        announcing = !auction.passed && auction.winner !== null;
        if (announcing) {
            auctionHistory.replaceChildren();
            if (auction.originalDeal && !auction.hand) {
                skatPhase = 1;
                auctionLive.textContent = 'Bot ' + (auction.winner + 1) + tr(' nimmt den Skat auf');
                render();
                if (timer !== null) { clearInterval(timer); timer = setInterval(step, interval()); }
                return;
            }
            auctionLive.textContent = tr('Ich spiele ') + contractName + '.';
            speakAuction({player: auction.winner}, auctionLive.textContent);
        }
        render();
        if (auction.passed) {
            pause();
            showGameResult();
        } else if (timer !== null) {
            clearInterval(timer);
            timer = setInterval(step, interval());
        }
        return;
    }
    if (pos < frames.length - 1) {
        const player = frames[pos].turn;
        pos++;
        const finished = frames[pos].finished;
        render(finished);
        if (Number.isInteger(player)) showPlayArrow(player);
        if (finished) {
            pause();
            // Wie im Mensch-Modus den vollständigen zehnten Stich kurz sichtbar lassen.
            finalTrickTimer = setTimeout(showGameResult, localGame.last_trick_s * 1000);
        }
    }
}
document.getElementById('start').onclick=()=> {
    cancelAutoStart();
    if (timer !== null || (auctionDone && !announcing && pos >= frames.length - 1)) return;
    // Erste Aktion unmittelbar durch die Benutzerinteraktion auslösen.
    step();
    if (announcing || !auctionDone || pos < frames.length - 1) {
        timer = setInterval(step, interval());
    }
};
document.getElementById('pause').onclick=pause;
document.getElementById('step').onclick=()=> {
    pause();
    step();
};
if (!auctionDone) {
    const firstBidder = auction.log[0]?.player;
    auctionLive.textContent = Number.isInteger(firstBidder)
        ? 'Bot ' + (firstBidder + 1) + tr(' beginnt mit dem Reizen')
        : tr('Keine Reizaktion vorhanden');
    for (const entry of auction.log.slice(0, auctionPos)) {
        moveAuction(entry.player);
        auctionLive.textContent = 'Bot ' + (entry.player + 1) + ': ' + ({bid:tr('reizt'),hold:tr('hält'),pass:tr('passt')}[entry.action]) + (entry.action === 'pass' ? '' : ' ' + entry.value);
        const line = document.createElement('div');
        line.textContent = auctionLive.textContent;
        auctionHistory.append(line);
    }
}
render();
function updateScores(s) {
    document.getElementById('activeBot').textContent=auction.passed?tr('Eingepasst'):s.finished?tr('Partie beendet'):tr('Am Zug: Bot ')+(s.turn+1);
    const tbody=document.getElementById('scores');
    tbody.replaceChildren();
    for(let p=0;p<3;p++) {
        const tr=document.createElement('tr');
        if(s.turn===p)tr.className='active-bot';
        for(const v of ['Bot '+(p+1),s.history.filter(h=>h.winner===p).length,s.points[p]]) {
            const td=document.createElement('td');
            td.textContent=v;
            tr.append(td);
        }
        tbody.append(tr);
    }
    document.getElementById('remaining').textContent=tr('Vergebene Augen: ')+s.points.reduce((a,b)=>a+b,0)+' / 120'+(s.finished && !auction.passed?' · Skat: '+s.skat.reduce((a,c)=>a+c.value,0):'');
    const symbols= {
        C:'♣',S:'♠',H:'♥',D:'♦'
    },names= {
        J:english ? 'J' : 'B',Q:english ? 'Q' : 'D'
    };
    const rows=[];
    function entry(plays,winner,points,i) {
        rows.push([i+1,plays.map(p=>'Bot '+(p.player+1)+' '+symbols[p.card.suit]+(names[p.card.rank]||p.card.rank)).join(' · '),winner===null?tr('Offen'):'Bot '+(winner+1),winner===null?'–':points]);
    }
    s.history.forEach((h,i)=>entry(h.plays,h.winner,h.points,i));
    if(s.trick.length)entry(s.trick,null,0,s.history.length);
    try {
        localStorage.setItem('skat-ai-protocol:'+protocolId,JSON.stringify( {
            mode:document.getElementById('actualMode').textContent,status:document.getElementById('status').textContent,scores:s.points.map((p,i)=>'Bot '+(i+1)+': '+p+tr(' Augen')),rows
        }));
    }
    catch(e) {
        protocolLink.textContent=tr('Spielprotokoll nicht verfügbar (Browserspeicher)');
    }
}

// Einstellungen für Kartengröße und Zugintervall.
const sizeControl = document.getElementById('cardSize');
const speedControl = document.getElementById('gameSpeed');

function applySettings() {
    document.querySelector('.game-layout .table').style.setProperty('--card-scale', Number(sizeControl.value) / 100);
    document.getElementById('cardSizeValue').textContent = sizeControl.value + ' %';
    document.getElementById('gameSpeedValue').textContent = (Number(speedControl.value) / 1000).toLocaleString(english ? 'en-GB' : 'de-DE') + tr(' s/Zug');
    try {
        localStorage.setItem('skat-card-size', sizeControl.value);
        localStorage.setItem('skat-game-speed', speedControl.value);
    } catch (error) {
        // Einstellungen bleiben für die aktuelle Seite wirksam.
    }
}

try {
    sizeControl.value = localStorage.getItem('skat-card-size') || sizeControl.defaultValue;
    speedControl.value = localStorage.getItem('skat-game-speed') || speedControl.defaultValue;
} catch (error) {
    // Standardwerte verwenden.
}
sizeControl.addEventListener('input', applySettings);
speedControl.addEventListener('input', () => {
    applySettings();
    if (timer !== null) {
        clearInterval(timer);
        timer = setInterval(step, interval());
    }
});
applySettings();

// Neue, noch nicht begonnene Reizphase automatisch starten.
if (localGame.autostart && auction.automatic && !auctionDone && auctionPos === 0 && pos === 0) {
    autoStartTimer = setTimeout(() => {
        autoStartTimer = null;
        if (!document.getElementById('humanMode').checked) {
            document.getElementById('start').click();
        }
    }, localGame.bot_delay_ms);
}
