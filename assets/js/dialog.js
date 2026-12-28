/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  28.12.2026
 * Version:             0.9.9.75
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
'use strict';

// Bestätigungen und Hinweise auch per Tastatur bedienen. Escape bestätigt nie.
function skatPrompt(title, message, accept, cancel = '', preview = null) {
    return new Promise(resolve => {
        const dialog = document.createElement('dialog');
        dialog.className = 'skat-window';
        dialog.setAttribute('aria-labelledby', 'promptTitle');
        const heading = document.createElement('h2');
        heading.id = 'promptTitle';
        heading.textContent = title;
        dialog.append(heading);
        if (message) {
            const description = document.createElement('p');
            description.textContent = message;
            dialog.append(description);
        }
        if (preview) dialog.append(preview);
        const addButton = (label, style, value) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = style;
            button.textContent = label;
            button.addEventListener('click', () => dialog.close(value));
            dialog.append(button);
            return button;
        };
        addButton(accept, 'offer-publish', 'ok');
        if (cancel) addButton(cancel, 'offer-cancel', 'cancel').autofocus = true;
        dialog.addEventListener('close', () => {
            dialog.remove();
            resolve(dialog.returnValue === 'ok');
        }, {once: true});
        document.body.append(dialog);
        dialog.showModal();
    });
}
