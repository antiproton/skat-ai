/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  26.12.2026
 * Version:             0.9.9.16
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
'use strict';

const main = document.querySelector('main');
const offline = document.querySelector('#network');
let timer;
let request;

async function sync(body = null) {
    clearTimeout(timer);
    if (request) request.abort();
    const current = new AbortController();
    request = current;
    const timeout = setTimeout(() => current.abort(), 12000);
    const form = main.querySelector('form');
    const url = new URL(location.href);
    url.searchParams.set('fragment', '1');
    if (!body) url.searchParams.set('since', form.dataset.stamp);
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
            const name = form.elements.namedItem('name');
            const mode = form.elements.namedItem('humans')?.value;
            const focus = name && document.activeElement === name;
            const details = form.querySelector('details')?.open;
            main.innerHTML = html;
            const next = main.querySelector('input[name=name]');
            if (name && next) {
                next.value = name.value;
                main.querySelector('input[value="' + mode + '"]').checked = true;
                if (focus) next.focus();
            }
            if (details && main.querySelector('details')) main.querySelector('details').open = true;
        }
        offline.hidden = true;
    } catch (error) {
        if (request === current) offline.hidden = false;
    } finally {
        clearTimeout(timeout);
        if (request === current) {
            main.inert = false;
            request = null;
            timer = setTimeout(sync, document.hidden ? 5000 : 1500);
        }
    }
}

main.addEventListener('change', () => {
    const discard = main.querySelector('button[value=discard]');
    if (discard) discard.disabled = main.querySelectorAll('input:checked').length !== 2;
});

main.addEventListener('submit', event => {
    event.preventDefault();
    const button = event.submitter;
    if (!button || main.inert || (button.dataset.confirm && !confirm(button.dataset.confirm))) return;
    const body = new FormData(event.target);
    body.set(button.name, button.value);
    sync(body);
});

document.addEventListener('visibilitychange', () => {
    if (!document.hidden && !request) sync();
});
timer = setTimeout(sync, 1500);
