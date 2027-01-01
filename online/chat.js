/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  01.01.2027
 * Version:             0.9.9.136
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
'use strict';

(() => {
    const {chat, poll} = JSON.parse(document.body.dataset.settings);
    const box = document.getElementById('communication');
    const main = document.querySelector('main');
    const t = (de, en) => document.documentElement.lang === 'en' ? en : de;
    const voice = t('Sprachchat', 'Voice chat');
    const video = t('Videochat', 'Video chat');
    const text = t('Textchat', 'Text chat');
    const sound = t('Spiellautstärke', 'Game volume');
    const icon = path => `<svg viewBox="0 0 24 24" aria-hidden="true"><path d="${path}"/></svg>`;
    // Nur feste Beschriftungen. Namen und Nachrichten werden als Text eingefügt.
    box.innerHTML = `
        <div class="chat-heading">
            <strong>${t('Tischchat','Table chat')}</strong>
            <div class="game-volume">
                ${icon('M3 9h4l5-4v14l-5-4H3z M16 8q4 4 0 8 M19 5q7 7 0 14')}
                <input id="tones" type="range" min="0" max="100" value="0" aria-label="${sound}">
                <span id="level" aria-hidden="true"></span>
            </div>
        </div>
        <div class="chat-panel">
            <div class="chat-tools chat-modes">
                <button id="video">${icon('M2 5h13v14H2z M15 10l7-4v12l-7-4')}${video}</button>
                <button id="voice">${icon('M9 5a3 3 0 0 1 6 0v7a3 3 0 0 1-6 0z M5 11a7 7 0 0 0 14 0 M12 18v4 M9 22h6')}${voice}</button>
                <button id="text" aria-expanded="false" aria-controls="writing">${icon('M3 4h18v13H9l-6 4z M7 9h10 M7 13h7')}${text}</button>
            </div>
            <div id="chatError" role="status"></div>
            <div id="calling" hidden>
                <strong id="callNote" role="status"></strong>
                <small>${t('Direktverbindung über STUN', 'Direct connection via STUN')} (${chat.stun.slice(5)}) · ${t('Mitspieler können deine IP-Adresse sehen.', 'Other players may see your IP address.')}</small>
                <div id="screens"></div>
                <div id="participants" class="chat-tools"></div>
                <div class="chat-tools">
                    <button id="accept">${t('Annehmen', 'Accept')}</button>
                    <button id="mute"></button>
                    <button id="camera" hidden></button>
                    <button id="playMedia" hidden>${t('Ton wiedergeben', 'Play audio')}</button>
                    <button id="stop"></button>
                </div>
            </div>
            <div id="writing" hidden>
                <div class="line"><strong>${text}</strong>
                    <label><input id="readChat" type="checkbox"> ${t('Vorlesen', 'Read aloud')}</label>
                    <button id="closeChat" aria-label="${t('Schließen','Close')}">×</button></div>
                <div id="messages" role="log"></div>
                <form id="sendChat"><input aria-label="${text}" autocomplete="off" maxlength="${chat.message_length}" required
                    placeholder="${t('Nachricht an den Tisch …','Message the table …')}">
                    <button>${t('Senden','Send')}</button></form>
            </div>
        </div>`;
    const el = id => box.querySelector('#' + id);
    let room, audio;
    const slider = el('tones');
    const volumeControl = slider.closest('.game-volume');
    const level = el('level');
    const spectator = document.body.classList.contains('spectator');
    const storageKey = spectator ? 'skat.watchVolume' : 'skat.online.gameVolume';
    let soundButton, speechButton, lastVolume = 50;
    let speechEnabled = true;
    try {
        if (spectator) speechEnabled = localStorage.getItem('skat.watchSpeech') !== 'off';
        const saved = Number(localStorage.getItem(storageKey));
        if (Number.isInteger(saved) && saved >= 0 && saved <= 100) slider.value = saved;
    } catch { /* Ohne Browserspeicher gilt der Wert nur am aktuellen Tisch. */ }
    let volume = slider.valueAsNumber / 100;
    // Spielansagen und Chat teilen eine Stimme, bleiben aber getrennt abschaltbar.
    const synthesis = window.speechSynthesis;
    const canSpeak = Boolean(synthesis && window.SpeechSynthesisUtterance);
    let speaking = null;
    let pending = [];
    function nextSpeech() {
        if (speaking || !pending.length) return;
        const item = speaking = pending.shift();
        const utterance = new SpeechSynthesisUtterance(item.message);
        if (item.channel === 'game') utterance.volume = volume;
        utterance.lang = t('de-DE', 'en-US');
        utterance.rate = item.channel === 'game' ? 1.12 : 1;
        utterance.onend = utterance.onerror = () => {
            if (speaking !== item) return;
            speaking = null;
            nextSpeech();
        };
        synthesis.speak(utterance);
    }
    function speak(channel, message) {
        if (!canSpeak || (spectator && !speechEnabled)) return;
        // Bei schnellem Abspieltempo keine veralteten Ansagen aufstauen.
        if (spectator && speaking) pending.length = 0;
        pending.push({channel, message});
        nextSpeech();
    }
    function silence(channel) {
        pending = pending.filter(item => item.channel !== channel);
        if (speaking?.channel === channel) {
            speaking = null;
            synthesis.cancel();
            nextSpeech();
        }
    }

    const suits = {
        C: t('Kreuz', 'clubs'), S: t('Pik', 'spades'),
        H: t('Herz', 'hearts'), D: t('Karo', 'diamonds')
    };
    const ranks = {
        7: t('Sieben', 'seven'), 8: t('Acht', 'eight'), 9: t('Neun', 'nine'),
        10: t('Zehn', 'ten'), J: t('Bube', 'jack'), Q: t('Dame', 'queen'),
        K: t('König', 'king'), A: t('Ass', 'ace')
    };
    function announce(r, form, initial = false) {
        const {dealer, bids, declaration, moves} = JSON.parse(form.dataset.plays);
        const sameRound = r.dealer === dealer;
        const newMoves = moves.slice(sameRound ? r.moves : 0);
        if (!sameRound) silence('game');
        // Beide Botplätze anhand der Sitzreihenfolge am Tisch markieren.
        if (!initial && r.names.length < 3) {
            const seats = form.querySelectorAll('.playing .seats > div');
            for (const [seat] of newMoves) {
                if (seat >= r.names.length) seats[(seat - r.seat + 2) % 3]?.classList.add('bot-played');
            }
        }
        if (volume && !initial) {
            const name = seat => r.names[seat] ?? (r.names.length === 0 ? 'Bot ' + (seat + 1) : r.names.length === 1 ? 'Bot ' + seat : 'Bot');
            const verbs = {bid:t('reizt', 'bids'), hold:t('hält', 'holds'), pass:t('passt', 'passes')};
            for (const [seat, action, value] of bids.slice(sameRound ? r.bids : 0)) {
                const amount = action === 'pass' ? '' : ' ' + value;
                speak('game', name(seat) + ' ' + verbs[action] + amount + '.');
            }
            // Die bestätigte Spielwahl kommt vor der ersten Karte, auch beim Bot.
            if (declaration && (!sameRound || !r.declared)) {
                const [seat, label] = declaration;
                speak('game', name(seat) + t(' spielt ', ' plays ') + label.replace(' · ', ', ') + '.');
            }
            // Ein Bot kann den Stich beenden und direkt wieder ausspielen.
            for (const [seat, id] of newMoves) {
                const suit = suits[id[0]];
                const rank = ranks[id.slice(1)];
                speak('game', name(seat) + t(' spielt ' + suit + ' ' + rank, ' plays the ' + rank + ' of ' + suit) + '.');
            }
        }
        r.dealer = dealer;
        r.bids = bids.length;
        r.declared = Boolean(declaration);
        r.moves = moves.length;
    }

    // Kurzes gefiltertes Rauschen beim Ablegen der Karte.
    function cardSound() {
        if (!audio || !volume) return;
        const buffer = audio.createBuffer(1, Math.floor(audio.sampleRate * .105), audio.sampleRate);
        const samples = buffer.getChannelData(0);
        for (let i = 0; i < samples.length; i++) {
            const t = i / samples.length;
            samples[i] = (2 * Math.random() - 1) * Math.sin(Math.PI * t) * (1 - t);
        }
        const source = audio.createBufferSource();
        source.buffer = buffer;
        const filter = audio.createBiquadFilter();
        filter.frequency.value = 2300;
        const gain = audio.createGain();
        gain.gain.value = volume * .65;
        source.connect(filter).connect(gain).connect(audio.destination);
        source.start();
    }
    function tone(high = false) {
        if (!volume || !audio) return;
        const osc = audio.createOscillator();
        const gain = audio.createGain();
        osc.frequency.value = high ? 740 : 490;
        gain.gain.value = 0.1 * volume;
        gain.gain.exponentialRampToValueAtTime(0.001, audio.currentTime + 0.23);
        osc.connect(gain).connect(audio.destination);
        osc.start();
        osc.stop(audio.currentTime + 0.24);
    }
    main.addEventListener('skat:next-game-tick', event => tone(event.detail === 1));
    slider.title = canSpeak ? t('Reizen, Spielwahl, Karten und Hinweistöne', 'Bids, declarations, cards and alerts')
        : t('Nur Hinweistöne · Sprachausgabe nicht verfügbar', 'Alerts only · Speech unavailable');
    function soundLabel() {
        const label = volume ? slider.value + '%' : t('Aus', 'Off');
        level.textContent = label;
        soundButton?.setAttribute('aria-pressed', String(volume > 0));
        speechButton?.setAttribute('aria-pressed', String(speechEnabled));
        slider.setAttribute('aria-valuetext', label);
    }
    // Nach dem Neuladen darf der Browser Audio erst bei einer Benutzergeste starten.
    function activateAudio() {
        if (!volume || !window.AudioContext) return;
        audio ??= new AudioContext();
        if (audio.state === 'suspended') audio.resume();
    }
    document.addEventListener('pointerup', activateAudio, {once: true});
    document.addEventListener('keydown', activateAudio, {once: true});
    if (spectator) {
        soundButton = document.createElement('button');
        soundButton.type = 'button';
        soundButton.append(volumeControl.querySelector('svg'), t('Ton', 'Sound'));
        volumeControl.prepend(soundButton);
        soundButton.onclick = () => {
            slider.value = volume ? 0 : lastVolume;
            slider.oninput();
            slider.onchange();
        };
        if (canSpeak) {
            speechButton = document.createElement('button');
            speechButton.type = 'button';
            speechButton.textContent = t('Ansagen', 'Speech');
            speechButton.onclick = () => {
                speechEnabled = !speechEnabled;
                if (!speechEnabled) silence('game');
                try { localStorage.setItem('skat.watchSpeech', speechEnabled ? 'on' : 'off'); } catch {}
                soundLabel();
            };
            volumeControl.append(speechButton);
        }
        if (volume) lastVolume = slider.valueAsNumber;
    }
    soundLabel();
    slider.oninput = () => {
        volume = slider.valueAsNumber / 100;
        if (!volume) silence('game');
        else lastVolume = slider.valueAsNumber;
        soundLabel();
        try {
            localStorage.setItem(storageKey, slider.value);
        } catch { /* Der Regler funktioniert auch ohne dauerhafte Speicherung. */ }
    };
    slider.onchange = () => {
        activateAudio();
        tone();
    };
    el('readChat').parentElement.hidden = !canSpeak;
    const error = msg => { el('chatError').textContent = msg; };
    const closeTracks = stream => stream?.getTracks().forEach(track => track.stop());
    function release(r) {
        const c = r.media;
        r.media = null;
        if (c) {
            clearTimeout(c.timer);
            c.peers.forEach(pc => pc.close());
            closeTracks(c.stream);
        }
        for (const player of el('screens').querySelectorAll('video')) {
            player.srcObject = null;
        }
        el('screens').replaceChildren();
        el('participants').replaceChildren();
        el('camera').hidden = true;
        el('playMedia').hidden = true;
        el('calling').hidden = true;
        for (const id of ['video','voice']) el(id).removeAttribute('aria-pressed');
        el('voice').disabled = el('video').disabled = false;
    }

    // Pro Browser nur eine Anfrage gleichzeitig, unabhängig vom Spielzug.
    function send(op, extra = {}, r = room) {
        if (!r || r !== room) return;
        clearTimeout(r.timer);
        r.queue = r.queue.then(async () => {
            if (r !== room) return;
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 9000);
            try {
                const known = r.call && Object.keys(r.call.signals).length === r.names.length - 1 ? r.call.id : '';
                const response = await fetch('online.php?chat=1', {
                    method: 'POST', body: new URLSearchParams({...r.base, known, op, ...extra}), signal: controller.signal
                });
                // Ein geschlossener Tisch hat keine gültige Chat-Sitzung mehr.
                if (response.status === 409 && op === 'poll' && room === r) {
                    leave();
                    return;
                }
                if (!response.ok) throw Error();
                const data = await response.json();
                if (room !== r) return;
                r.last = Date.now();
                if (r.network || op === 'text' || op === 'open') { error(''); r.network = false; }
                updateText(r, data);
                if (known && data.call?.id === known && data.call.mine) data.call.signals = r.call.signals;
                updateCall(r, data.call);
                return true;
            } catch {
                if (room !== r) return;
                if (op === 'signal' || Date.now() - r.last > 16000) {
                    if (r.call?.mine && r.ending !== r.call.id) hangup(r);
                    else release(r);
                }
                r.network = op === 'poll';
                error(t('Chat nicht verfügbar. Bitte erneut versuchen.', 'Chat unavailable. Please try again.'));
            } finally {
                clearTimeout(timeout);
                if (room === r) {
                    clearTimeout(r.timer);
                    r.timer = setTimeout(() => send('poll', {}, r), r.call ? poll.call_ms : poll.chat_ms);
                }
            }
        });
        return r.queue;
    }

    function writing(show) {
        el('writing').hidden = !show;
        el('text').setAttribute('aria-expanded', show);
        if (show) {
            el('messages').scrollTop = el('messages').scrollHeight;
            box.scrollIntoView({block:'nearest'});
        } else {
            silence('chat');
        }
    }
    function updateText(r, data) {
        const id = data.open?.id || 0;
        if (r.seq === id) return;
        const incoming = r.seq !== undefined && data.open && data.open.from !== r.seat;
        const log = el('messages');
        log.replaceChildren();
        for (const msg of data.messages) {
            const line = document.createElement('div');
            const name = document.createElement('strong');
            name.textContent = r.names[msg.from] + ' · ';
            line.append(name, msg.text);
            log.append(line);
            if (msg.id > r.seq && msg.from !== r.seat && el('readChat').checked) {
                speak('chat', msg.text);
            }
        }
        r.seq = id;
        if (incoming) {
            tone(true);
            if (el('writing').hidden) writing(true);
        }
        log.scrollTop = log.scrollHeight;
    }
    el('text').onclick = () => {
        writing(el('writing').hidden);
        if (!el('writing').hidden) {
            send('open');
            el('sendChat').querySelector('input').focus();
        }
    };
    el('closeChat').onclick = () => writing(false);
    el('sendChat').onsubmit = async event => {
        event.preventDefault();
        const input = el('sendChat').querySelector('input');
        if (!input.value.trim() || input.disabled) return;
        input.disabled = true;
        if (await send('text', {text: input.value})) input.value = '';
        input.disabled = false;
        input.focus();
    };
    el('readChat').onchange = () => { if (!el('readChat').checked) silence('chat'); };

    function hangup(r, msg = '') {
        if (r !== room || !r.call) return;
        const call = r.call.id;
        r.ending = call;
        release(r);
        error(msg);
        send('stop', {call}, r);
    }
    const failed = t('Verbindung fehlgeschlagen. Geräte und Netzwerk prüfen.', 'Connection failed. Check devices and network.');
    function screen(r, seat, stream) {
        const local = seat === r.seat;
        const withVideo = r.call.mode === 'video';
        const stage = el('screens');
        const names = el('participants');
        const player = document.createElement('video');
        player.autoplay = player.playsInline = true;
        player.muted = local;
        player.srcObject = stream;
        player.setAttribute('aria-label', r.names[seat]);
        player.className = local ? 'preview' : 'remote';
        player.hidden = !withVideo;
        const name = r.names[seat] + (local ? t(' (Du)', ' (you)') : '');
        if (withVideo && r.names.length === 3) {
            // Gleiche Reihenfolge wie am Tisch, auch wenn die Streams vertauscht eintreffen.
            const tile = document.createElement('figure');
            const caption = document.createElement('figcaption');
            caption.textContent = name;
            caption.title = name;
            tile.style.order = (seat - r.seat + 2) % 3;
            tile.append(player, caption);
            stage.append(tile);
        } else {
            stage.append(player);
            if (!withVideo || !local) {
                const label = document.createElement('span');
                label.textContent = name;
                names.append(label);
            }
        }
        player.play().catch(() => { if (player.isConnected) el('playMedia').hidden = false; });
    }
    el('playMedia').onclick = () => {
        el('playMedia').hidden = true;
        box.querySelectorAll('video').forEach(player => player.play().catch(() => { el('playMedia').hidden = false; }));
    };

    // Je Paar beginnt der Spieler mit der kleineren Sitznummer. Jeder Teilnehmer sendet genau eine SDP je Gegenstelle.
    async function describe(r, c, pc, to) {
        await pc.setLocalDescription();
        if (pc.iceGatheringState !== 'complete') {
            await new Promise(resolve => {
                const limit = setTimeout(resolve, 5000);
                pc.onicegatheringstatechange = () => {
                    if (pc.iceGatheringState === 'complete') { clearTimeout(limit); resolve(); }
                };
            });
        }
        if (r.media === c) send('signal', {call:c.id, to, sdp:pc.localDescription.sdp}, r);
    }
    async function advance(r, c) {
        if (c.busy) return;
        c.busy = true;
        try {
            if (!c.stream) {
                const stream = await navigator.mediaDevices.getUserMedia({
                    audio: true, video: r.call.mode === 'video' ? {width:{ideal:chat.video_width}, height:{ideal:chat.video_height}} : false
                });
                if (r.media !== c) { closeTracks(stream); return; }
                c.stream = stream;
                screen(r, r.seat, stream);
                el('mute').hidden = false;
                el('camera').hidden = !stream.getVideoTracks().length;
                el('camera').textContent = t('Kamera aus', 'Camera off');
                for (const track of stream.getTracks()) track.onended = () => {
                    if (r.media === c) hangup(r, failed);
                };
                for (let i = 0; i < r.names.length; i++) {
                    if (i === r.seat) continue;
                    const pc = new RTCPeerConnection({iceServers:[{urls:chat.stun}]});
                    c.peers.set(i, pc);
                    pc.ontrack = event => {
                        if (r.media !== c || c.received.has(i)) return;
                        c.received.add(i);
                        screen(r, i, event.streams[0]);
                    };
                    pc.onconnectionstatechange = () => {
                        if (r.media !== c) return;
                        if (pc.connectionState === 'failed') hangup(r, failed);
                        else if ([...c.peers.values()].every(peer => peer.connectionState === 'connected')) {
                            clearTimeout(c.timer);
                            el('callNote').textContent = r.call.mode === 'video' ? video : voice;
                        }
                    };
                    stream.getTracks().forEach(track => pc.addTrack(track, stream));
                }
            }
            for (const [i, pc] of c.peers) {
                if (r.media !== c) return;
                if (i > r.seat && !pc.localDescription) await describe(r, c, pc, i);
                const sdp = r.call.signals[i];
                if (sdp && !pc.remoteDescription) {
                    await pc.setRemoteDescription({type:i < r.seat ? 'offer' : 'answer', sdp});
                    if (i < r.seat && r.media === c) await describe(r, c, pc, i);
                }
            }
        } catch {
            if (r.media === c) hangup(r, failed);
        } finally {
            c.busy = false;
        }
    }
    function updateCall(r, call) {
        const changed = r.call?.id !== call?.id;
        if (changed) release(r);
        r.call = call;
        if (!call || r.ending === call.id) return;
        const otherTab = !call.mine && call.accepted.includes(r.seat);
        const incoming = !call.mine && !otherTab;
        const mode = call.mode === 'video' ? video : voice;
        el('calling').hidden = false;
        el('video').disabled = el('voice').disabled = true;
        el('accept').hidden = !incoming;
        el('stop').hidden = otherTab;
        el('stop').textContent = incoming ? t('Ablehnen','Decline') : t('Beenden','End call');
        if (changed) {
            el(call.mode).setAttribute('aria-pressed', 'true');
            el('mute').hidden = true;
            el('mute').textContent = t('Mikro aus','Mute');
            if (incoming) tone(true);
            box.scrollIntoView({block:'nearest'});
        }
        if (otherTab) {
            el('callNote').textContent = t('Anruf in anderem Tab','Call in another tab');
        } else if (incoming) {
            el('callNote').textContent = r.names[call.from] + ' · ' + mode + '?';
        } else if (!call.live) {
            el('callNote').textContent = mode + ' · ' + t('Zugesagt','Accepted') + ' ' + call.accepted.length + '/' + r.names.length;
        } else if (call.mine) {
            if (!r.media) {
                el('callNote').textContent = mode + ' · ' + t('Verbinde …','Connecting …');
                r.media = {id:call.id, peers:new Map(), received:new Set(), timer:setTimeout(() => hangup(r, failed), chat.connect_s * 1000)};
            }
            advance(r, r.media);
        }
    }
    function invite(mode) {
        error('');
        if (!navigator.mediaDevices?.getUserMedia || !window.RTCPeerConnection) {
            error(t('Für Anrufe HTTPS oder localhost mit WebRTC verwenden.', 'Use HTTPS or localhost with WebRTC for calls.'));
            return;
        }
        if (mode) send('invite', {mode});
        else if (room.call) send('accept', {call:room.call.id});
    }
    el('video').onclick = () => invite('video');
    el('voice').onclick = () => invite('voice');
    el('accept').onclick = () => invite();
    el('stop').onclick = () => hangup(room);
    el('camera').onclick = () => {
        for (const track of room.media.stream.getVideoTracks()) {
            track.enabled = !track.enabled;
            el('camera').textContent = track.enabled ? t('Kamera aus','Camera off') : t('Kamera an','Camera on');
        }
    };
    el('mute').onclick = () => {
        for (const track of room.media.stream.getAudioTracks()) {
            track.enabled = !track.enabled;
            el('mute').textContent = track.enabled ? t('Mikro aus','Mute') : t('Mikrofon an','Unmute');
        }
    };
    function leave() {
        if (!room) return;
        const r = room;
        room = null;
        if (r.names.length <= 1) box.querySelector('.chat-heading').append(volumeControl);
        silence('game');
        clearTimeout(r.timer);
        release(r);
        if (r.call?.mine) {
            navigator.sendBeacon('online.php?chat=1', new URLSearchParams({...r.base, op:'stop', call:r.call.id}));
        }
        writing(false);
        el('messages').replaceChildren();
        el('sendChat').reset();
        el('readChat').checked = false;
        error('');
        box.hidden = true;
    }
    // Der Chat liegt außerhalb des bei jedem Zug ersetzten Formulars.
    function attach() {
        const form = main.querySelector('form[data-players]');
        const id = form?.querySelector('[name=id]').value;
        if (room && room.base.id !== id) leave();
        if (!form) return;
        if (room) {
            // Beim Zwischenstand ersetzt der erste Countdown-Ton den allgemeinen Hinweis.
            if (room.stamp !== form.dataset.stamp && !form.querySelector('.next-round')) {
                if (spectator && JSON.parse(form.dataset.plays).moves.length > room.moves) cardSound();
                else tone(!!form.querySelector('.seats div:last-child.active'));
            }
            announce(room, form);
            room.stamp = form.dataset.stamp;
            return;
        }
        // Auch am Einzeltisch Spielansagen und Signaltöne, ohne Chatverbindung.
        const names = JSON.parse(form.dataset.players);
        if (names.length <= 1) {
            room = {base:{id}, names, seat:Number(form.dataset.seat), stamp:form.dataset.stamp};
            const controls = spectator && document.querySelector('.watch-controls');
            if (controls) controls.append(volumeControl);
            else document.querySelector('header > span').after(volumeControl);
            announce(room, form, true);
            return;
        }
        const client = Array.from(crypto.getRandomValues(new Uint8Array(16)), x => x.toString(16).padStart(2,'0')).join('');
        room = {
            base:{id, client, csrf:form.querySelector('[name=csrf]').value}, names,
            seat:Number(form.dataset.seat), stamp:form.dataset.stamp, queue:Promise.resolve(), last:Date.now()
        };
        announce(room, form, true);
        box.hidden = false;
        send('poll');
    }
    new MutationObserver(attach).observe(main, {childList:true});
    window.addEventListener('pagehide', leave);
    window.addEventListener('pageshow', attach);
    attach();
})();
