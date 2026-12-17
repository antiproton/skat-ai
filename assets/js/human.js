/**
 * Projekt: Web Skat AI
 * Erstellungsdatum: 16.12.2026
 * Letzte Bearbeitung: 17.12.2026
 * Version: 0.9.7.0
 * Ersteller: ChatGPT / Dr. R. Urban
 * Lizenz: MIT
 */
'use strict';
let busy = false;
let generation = 0;
const timers = new Set();
function stopTimers() {
    generation++;
    timers.forEach(clearTimeout);
    timers.clear();
}
function initialize() {
    const state = JSON.parse(document.getElementById('humanState').textContent);
    const current = generation;
    function later(callback, delay) {
        const id = setTimeout(() => {
            timers.delete(id);
            if (current === generation && !busy) callback();
        }, delay);
        timers.add(id);
        return id;
    }
    document.getElementById('botMode').addEventListener('change', () => location.href='?play=bot');
    document.getElementById('humanMode').addEventListener('change', () => location.href='?play=bot');
    const sound = document.getElementById('humanSound');
    try { sound.checked = localStorage.getItem('skat-human-sound') !== 'off'; } catch(e) {}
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
            const names=english?{C:'Clubs',S:'Spades',H:'Hearts',D:'Diamonds',grand:'Grand',null:'Null'}:{C:'Kreuz',S:'Pik',H:'Herz',D:'Karo',grand:'Grand',null:'Null'};
            speakHuman((english?'I play ':'Ich spiele ')+names[speechState.mode]+(speechState.hand?' Hand':''),speechState.winner);
        } else if (!speechState.done && last) {
            const words=english?{bid:'bids',hold:'holds',pass:'passes'}:{bid:'reizt',hold:'hält',pass:'passt'};
            speakHuman((last.player===0?(english?'Human':'Mensch'):'Bot '+(last.player+1))+' '+words[last.action]+(last.action==='pass'?'':' '+last.value),last.player);
        }
    }
    const size = document.getElementById('cardSize');
    function resize() {
        document.documentElement.style.setProperty('--card-scale', Number(size.value)/100);
        document.getElementById('cardSizeValue').textContent = size.value+' %';
        try { localStorage.setItem('skat-card-size',size.value); } catch (e) {}
    }
    try { size.value=localStorage.getItem('skat-card-size') || '100'; } catch (e) {}
    size.addEventListener('input',resize);
    resize();
    const contractMode = document.getElementById('contractMode');
    if (contractMode) {
        const hand = document.getElementById('humanHand');
        const suits = ['C','S','H','D'];
        function sortContract() {
            const mode = contractMode.value;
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
        document.getElementById('showGameResult').addEventListener('click',()=>resultDialog.showModal());
        if (resultDialog.dataset.auto==='1') resultDialog.showModal();
    }
    const lastTrickDialog = document.getElementById('lastTrickDialog');
    document.getElementById('showLastTrick')?.addEventListener('click',()=>lastTrickDialog.showModal());
    const playForm = document.getElementById('playForm');
    if (playForm) {
        let submitted=false;
        document.getElementById('undoForm')?.addEventListener('submit',()=>{ submitted=true; });
        function submitCard(card) {
            if (submitted) return;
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
            later(function nextBotCard(){ if (lastTrickDialog?.open) { later(nextBotCard,200); return; } submitCard(''); },state.completedTrick ? 2500 : 1100);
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
    }, 1000);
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
        const detailsOpen = document.querySelector('.scoreboard details')?.open;
        document.querySelector('main').replaceWith(nextMain);
        document.getElementById('humanState').textContent = nextState.textContent;
        if (detailsOpen && document.querySelector('.scoreboard details')) document.querySelector('.scoreboard details').open=true;
        busy=false;
        initialize();
    } catch (error) {
        busy=false;
        console.error(error);
        // Keine POST-Wiederholung: Serverzustand könnte bereits geändert sein.
        alert((document.documentElement.lang==='en'?'Game request failed. Reloading current game.':'Spielanfrage fehlgeschlagen. Der aktuelle Spielstand wird neu geladen.')+'\n'+error.message);
        location.reload();
    }
});
initialize();
