/**
 * Projekt: Web Skat AI
 * Erstellungsdatum: 16.12.2026
 * Letzte Bearbeitung: 27.12.2026
 * Version: 0.9.9.52
 * Ersteller: ChatGPT / Dr. R. Urban
 * Lizenz: MIT
 */
'use strict';
const localGame = JSON.parse(document.body.dataset.settings).local;
let busy = false;
let generation = 0;
const timers = new Set();
function stopTimers() {
    generation++;
    timers.forEach(clearTimeout);
    timers.clear();
}
// Wie im Bot-Modus: Pfeile aus den tatsächlichen Kartenpositionen berechnen.
function drawOriginArrows() {
    const table = document.querySelector('.game-layout .table');
    if (!table) return;
    table.querySelector('#humanPlayArrows')?.remove();
    const targets = table.querySelectorAll('#humanTrick .table-play[data-player]');
    if (!targets.length) return;
    table.style.position = 'relative';
    const bounds = table.getBoundingClientRect();
    if (!bounds.width || !bounds.height) return;
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns,'svg');
    svg.id = 'humanPlayArrows';
    svg.setAttribute('viewBox','0 0 '+bounds.width+' '+bounds.height);
    svg.setAttribute('aria-hidden','true');
    Object.assign(svg.style,{
        position:'absolute',inset:'0',width:'100%',height:'100%',
        pointerEvents:'none',zIndex:'15',overflow:'visible'
    });
    for (const target of targets) {
        const player = Number(target.dataset.player);
        const seat = table.querySelector('#seat'+player);
        const source = seat?.querySelector('.hand');
        const card = target.querySelector('svg.card');
        if (!source || !card) continue;
        const a = source.getBoundingClientRect();
        const b = card.getBoundingClientRect();
        const x1 = a.left+a.width/2-bounds.left;
        const y1 = (player===0?a.top:a.bottom)-bounds.top;
        const x2 = b.left+b.width/2-bounds.left;
        const y2 = (player===0?b.bottom:b.top)-bounds.top;
        const length = Math.hypot(x2-x1,y2-y1);
        if (length<24) continue;
        const ux=(x2-x1)/length, uy=(y2-y1)/length;
        const endX=x2-ux*7, endY=y2-uy*7;
        const color=['#80d4ff','#ffb56c','#d4afff'][player];
        const line=document.createElementNS(ns,'path');
        line.setAttribute('d','M '+x1+' '+y1+' L '+endX+' '+endY);
        line.setAttribute('stroke',color);
        line.setAttribute('stroke-width','4');
        line.setAttribute('stroke-linecap','round');
        line.setAttribute('fill','none');
        const head=document.createElementNS(ns,'path');
        head.setAttribute('d','M '+endX+' '+endY+
            ' L '+(endX-ux*14-uy*7)+' '+(endY-uy*14+ux*7)+
            ' L '+(endX-ux*14+uy*7)+' '+(endY-uy*14-ux*7)+' Z');
        head.setAttribute('fill',color);
        svg.append(line,head);
    }
    table.append(svg);
}
window.addEventListener('resize',drawOriginArrows);
function initialize() {
    const state = JSON.parse(document.getElementById('humanState').textContent);
    const current = generation;
    function later(callback, delay) {
        const id = setTimeout(() => {
            timers.delete(id);
            if (current !== generation || busy) return;
            if (document.getElementById('offerDialog')?.open) {
                later(callback, 250);
                return;
            }
            callback();
        }, delay);
        timers.add(id);
        return id;
    }
    document.getElementById('botMode').addEventListener('change', () => location.href='?play=bot');
    document.getElementById('humanMode').addEventListener('change', () => location.href='?play=bot');
    const sound = document.getElementById('humanSound');
    try {
        const saved = localStorage.getItem('skat-human-sound');
        if (saved !== null) sound.checked = saved === 'on';
    } catch (e) {}
    sound.addEventListener('change',()=>{
        try { localStorage.setItem('skat-human-sound',sound.checked?'on':'off'); } catch(e) {}
        if (!sound.checked && window.speechSynthesis) speechSynthesis.cancel();
    });
    const speechState = state.speech;
    const english = document.documentElement.lang==='en';
    function speakHuman(text, player=0) {
        if (!sound.checked || !window.speechSynthesis || !text) return;
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang=english?'en-GB':'de-DE';
        utterance.pitch=player===1?0.85:player===2?1.12:1;
        speechSynthesis.speak(utterance);
    }
    const last = speechState.log[speechState.log.length-1];
    const speechKey = JSON.stringify([speechState.game,speechState.log.length,speechState.phase,speechState.mode]);
    let fresh=true;
    try { fresh=sessionStorage.getItem('skat-human-spoken')!==speechKey; sessionStorage.setItem('skat-human-spoken',speechKey); } catch(e) {}
    if (fresh) {
        if (speechState.phase==='declared' && state.moveCount===0) {
            speakHuman((english ? 'I play ' : 'Ich spiele ') + speechState.label, speechState.winner);
        } else if (!speechState.done && last) {
            const words=english?{bid:'bids',hold:'holds',pass:'passes'}:{bid:'reizt',hold:'hält',pass:'passt'};
            speakHuman((last.player===0?(english?'Human':'Mensch'):'Bot '+last.player)+' '+words[last.action]+(last.action==='pass'?'':' '+last.value),last.player);
        }
    }
    const size = document.getElementById('cardSize');
    function resize() {
        document.documentElement.style.setProperty('--card-scale', Number(size.value)/100);
        document.getElementById('cardSizeValue').textContent = size.value+' %';
        try { localStorage.setItem('skat-card-size',size.value); } catch (e) {}
        drawOriginArrows();
    }
    try { size.value=localStorage.getItem('skat-card-size') || size.defaultValue; } catch (e) {}
    size.addEventListener('input',resize);
    resize();
    const contractMode = document.getElementById('contractMode');
    if (contractMode) {
        const hand = document.getElementById('humanHand');
        const suits = ['C','S','H','D'];
        function sortContract() {
            const mode = contractMode.selectedOptions[0].dataset.mode;
            const ranks = mode==='null' ? ['A','K','Q','J','10','9','8','7'] : ['A','10','K','Q','J','9','8','7'];
            function key(card) {
                const id = card.getAttribute('aria-label');
                const suit = id[0], rank = id.slice(1);
                if (mode!=='null' && rank==='J') return suits.indexOf(suit);
                return (suit===mode ? 10 : 50)+suits.indexOf(suit)*8+ranks.indexOf(rank);
            }
            const cards = [...hand.querySelectorAll('svg.card')].sort((a,b)=>key(a)-key(b));
            cards.forEach((card,i)=>{
                const offset=i-(cards.length-1)/2;
                card.style.setProperty('--angle',offset*3.5+'deg');
                card.style.setProperty('--lift',27*(offset/4.5)**2+'px');
                hand.appendChild(card);
            });
        }
        contractMode.addEventListener('change',sortContract);
        sortContract();
    }
    const resultDialog = document.getElementById('gameResultDialog');
    if (resultDialog) {
        // Den zehnten Stich noch kurz zeigen, dann Spieltisch und Pfeile leeren.
        // Der separate Dialog "Letzter Stich" und die Abrechnung bleiben unverändert.
        function clearFinalTrick() {
            document.getElementById('humanTrick')?.replaceChildren();
            document.getElementById('humanPlayArrows')?.remove();
        }
        function showResult() {
            clearFinalTrick();
            if (!resultDialog.open) {
                resultDialog.showModal();
            }
        }
        document.getElementById('showGameResult').addEventListener('click', showResult);
        if (resultDialog.dataset.auto === '1') {
            if (state.completedTrick && !state.paused) {
                later(function openResult() {
                    clearFinalTrick();
                    if (document.getElementById('lastTrickDialog')?.open) {
                        later(openResult, 200);
                        return;
                    }
                    showResult();
                }, localGame.last_trick_s * 1000);
            } else {
                showResult();
            }
        } else {
            clearFinalTrick();
        }
    }
    const lastTrickDialog = document.getElementById('lastTrickDialog');
    document.getElementById('showLastTrick')?.addEventListener('click',()=>lastTrickDialog.showModal());
    const playForm = document.getElementById('playForm');
    if (playForm) {
        let submitted=false;
        let reviewing=state.completedTrick && !state.paused;
        if (reviewing) {
            later(()=>{
                reviewing=false;
                if (state.humanWonTrick) {
                    document.getElementById('humanTrick').replaceChildren();
                    document.getElementById('currentTrickWinner')?.remove();
                    document.getElementById('gameStatus')?.classList.remove('trick-winner');
                    drawOriginArrows();
                }
            }, localGame.trick_s * 1000);
        }
        document.getElementById('undoForm')?.addEventListener('submit',()=>{ submitted=true; });
        function submitCard(card) {
            if (submitted || reviewing) return;
            submitted=true;
            document.getElementById('playCard').value=card;
            playForm.requestSubmit();
        }
        document.querySelectorAll('#humanHand .playable').forEach(card=>{
            card.addEventListener('click',()=>submitCard(card.getAttribute('aria-label')));
            card.addEventListener('keydown',e=>{
                if (e.key==='Enter'||e.key===' ') { e.preventDefault(); submitCard(card.getAttribute('aria-label')); }
            });
        });
        if (playForm.elements.namedItem('action').value==='botplay' && !state.paused) {
            later(function nextBotCard(){ if (lastTrickDialog?.open) { later(nextBotCard,200); return; } submitCard(''); },state.completedTrick ? localGame.trick_s * 1000 : localGame.bot_card_ms);
        }
    }
    const discardForm = document.getElementById('discardForm');
    if (discardForm) {
        const cards = [...discardForm.querySelectorAll('input[type=checkbox]')];
        const button = document.getElementById('discardButton');
        const label = button.textContent.split(' (')[0];
        function updateDiscard() {
            const count = cards.filter(c=>c.checked).length;
            cards.forEach(c=>c.disabled=count===2 && !c.checked);
            button.textContent=label+' ('+count+'/2)';
        }
        cards.forEach(c=>c.addEventListener('change', () => {
            updateDiscard();
            if (cards.filter(c=>c.checked).length===2) {
                discardForm.requestSubmit();
            }
        }));
        updateDiscard();
    }
    if (!state.speech.done && state.speech.turn!==0) {
    const speechDeadline=Date.now()+8000;
    later(function waitForSpeech(){
        if (sound.checked && window.speechSynthesis && speechSynthesis.speaking && Date.now()<speechDeadline) {
            later(waitForSpeech,200);
        } else {
            document.getElementById('bidForm').requestSubmit();
        }
    }, localGame.bot_delay_ms);
    }
    
}
document.addEventListener('submit', async event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || (form.getAttribute('method') || 'get').toLowerCase() !== 'post') return;
    event.preventDefault();
    if (busy) return;
    const data = new FormData(form);
    if (event.submitter?.name) data.append(event.submitter.name,event.submitter.value);
    busy = true;
    stopTimers();
    try {
        // Formularfelder namens "action" verdecken die DOM-Eigenschaft form.action.
        const target = new URL(form.getAttribute('action') || location.pathname, document.baseURI);
        const response = await fetch(target.href, {
            method:'POST', body:data, credentials:'same-origin',
            headers:{'X-Skat-Async':'1'}, cache:'no-store'
        });
        if (!response.ok) throw new Error('HTTP '+response.status);
        if (!(response.headers.get('content-type') || '').includes('application/json')) throw new Error('Expected JSON response');
        const payload = await response.json();
        const doc = new DOMParser().parseFromString(payload.html,'text/html');
        const nextMain = doc.querySelector('main');
        const nextState = doc.getElementById('humanState');
        if (!nextMain || !nextState) throw new Error('Invalid response');
        // Beim Austausch des Spielfelds die gewählte Ansicht beibehalten.
        const summaryFocused = document.activeElement?.matches('.game-overview > summary');
        const overview = nextMain.querySelector('.game-overview');
        if (overview) overview.open = document.querySelector('.game-overview')?.open ?? true;
        const detailsOpen = document.getElementById('gameProtocol')?.open;
        document.querySelector('main').replaceWith(nextMain);
        if (summaryFocused) overview?.querySelector('summary')?.focus({preventScroll:true});
        document.getElementById('humanState').textContent = nextState.textContent;
        if (detailsOpen && document.getElementById('gameProtocol')) document.getElementById('gameProtocol').open=true;
        busy=false;
        initialize();
    } catch (error) {
        busy=false;
        console.error(error);
        // Keine POST-Wiederholung: Serverzustand könnte bereits geändert sein.
        const en = document.documentElement.lang === 'en';
        await skatPrompt(
            en ? 'Game request failed' : 'Spielanfrage fehlgeschlagen',
            en ? 'The current game will be reloaded.' : 'Der aktuelle Spielstand wird neu geladen.',
            en ? 'Reload' : 'Neu laden'
        );
        location.reload();
    }
});
initialize();
