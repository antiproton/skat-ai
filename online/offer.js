/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  26.12.2026
 * Version:             0.9.9.17
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
'use strict';

(() => {
    const dialog = document.getElementById('offerDialog');
    // Beim Neuladen des Spielstands bleibt das Fenster außerhalb von main erhalten.
    document.addEventListener('click', event => {
        if (!event.target.closest('.offer-open')) return;
        const name = document.querySelector('main input[name="name"]');
        if (name?.value) dialog.querySelector('#offerName').value = name.value;
        dialog.showModal();
    });
    dialog.querySelector('.offer-cancel').addEventListener('click', () => dialog.close());
    // Eigene Zielseite statt der asynchronen Zugverarbeitung des Mensch-Modus.
    dialog.addEventListener('submit', event => event.stopPropagation());
})();
