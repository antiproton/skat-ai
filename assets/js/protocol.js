/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.3.0
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

'use strict';
const key='skat-ai-protocol:'+new URLSearchParams(location.search).get('id');
function refresh() {
    let s;
    try {
        s=JSON.parse(localStorage.getItem(key));
    }
    catch(e) {
        return;
    }
    if(!s)return;
    document.getElementById('protocolStatus').textContent=s.mode+' · '+s.status+' · '+s.scores.join(' | ');
    const body=document.getElementById('protocolRows');
    body.replaceChildren();
    for(const row of s.rows) {
        const tr=document.createElement('tr');
        for(const value of row) {
            const td=document.createElement('td');
            td.textContent=value;
            tr.append(td);
        }
        body.append(tr);
    }
}
window.addEventListener('storage',e=> {
    if(e.key===key)refresh();
});
refresh();
