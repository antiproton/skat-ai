/* Web Skat AI | 15.12.2026 | Version: 0.2.2 | R. Urban / ChatGPT | MIT */
'use strict';
const frames=JSON.parse(document.getElementById('frames').textContent);
const suits={C:'club',S:'spade',H:'heart',D:'diamond'},ranks={A:'1',J:'jack',Q:'queen',K:'king'};
let pos=0,timer=null;
function card(c,back=false){
 const ns='http://www.w3.org/2000/svg',svg=document.createElementNS(ns,'svg'),use=document.createElementNS(ns,'use');
 svg.setAttribute('class','card');svg.setAttribute('viewBox','0 0 169.075 244.64');svg.setAttribute('role','img');svg.setAttribute('aria-label',back?'Verdeckte Karte':c.id);
 use.setAttribute('href','assets/cards/svg-cards.svg#'+(back?'back':suits[c.suit]+'_'+(ranks[c.rank]||c.rank)));svg.append(use);return svg;
}
function render(){
 const s=frames[pos];
 s.hands.forEach((h,p)=>{document.getElementById('hand'+p).replaceChildren(...h.map(c=>card(c)));document.getElementById('label'+p).textContent='Bot '+(p+1)+' · '+s.points[p]+' Augen'+(s.turn===p?' · am Zug':'');});
 document.getElementById('skat').replaceChildren(...s.skat.map(c=>card(c,!s.finished)));
 const last=s.history[s.history.length-1],plays=s.trick.length?s.trick:(last?last.plays:[]);
 document.getElementById('trick').replaceChildren(...plays.map(p=>{const el=document.createElement('span');el.append(card(p.card),document.createTextNode('Bot '+(p.player+1)));return el;}));
 document.getElementById('status').textContent=s.finished?'Partie beendet – 10 Stiche':('Stiche: '+s.history.length+'/10 · Zug '+pos+'/30'+(!s.trick.length&&last?' · Stich an Bot '+(last.winner+1):''));
 document.getElementById('start').disabled=s.finished;document.getElementById('step').disabled=s.finished;
}
function pause(){if(timer!==null){clearInterval(timer);timer=null;}}
function step(){if(pos<frames.length-1){pos++;render();}if(pos===frames.length-1)pause();}
document.getElementById('start').onclick=()=>{if(timer===null&&pos<frames.length-1)timer=setInterval(step,900);};
document.getElementById('pause').onclick=pause;document.getElementById('step').onclick=()=>{pause();step();};render();
