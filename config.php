<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  30.12.2026
 * Version:             0.9.9.100
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

declare(strict_types=1);

// Zentrale Einstellungen. Zeiten in Sekunden (_s) oder Millisekunden (_ms).
// Auf dem Server keine Zugangsdaten in den Browser-Einstellungen hinterlegen.
if (defined('SKAT_CONFIG')) {
    return SKAT_CONFIG;
}

define('SKAT_CONFIG', [
    'app_name' => 'Online Skat',
    'version' => '0.9.9.100',
    'language' => 'de',              // de oder en
    'show_title' => true,           // Name in der Fußzeile
    'show_version' => true,

    // Online-Tisch für alle Varianten. Serienlängen sind Vielfache von drei.
    'online' => [
        'games' => [3, 6, 9, 12, 15, 18, 21, 24, 27, 30, 33, 36],
        'default_games' => 3,
        'default_humans' => 2,      // 1 bis 3 Menschen
        'start_s' => 3,              // Alle Plätze besetzt
        'trick_s' => 5,              // Höchstens bis zum nächsten Ausspiel
        'last_trick_s' => 5,         // Vor der Abrechnung
        'standings_s' => 4,          // Zwischenstand vor dem nächsten Spiel
        'warn_s' => 120,             // Inaktivität ab der letzten Spielaktion
        'close_s' => 1200,           // Gesamtzeit einschließlich Warnung
        'heartbeat_s' => 10,
        'hide_offer_s' => 60,        // Ohne Lebenszeichen aus der Liste nehmen
        'expire_offer_s' => 120,     // Verlassenen Wartetisch schließen
        'presence_s' => 60,
        'max_tables' => 80,
        'name_length' => 20,
    ],

    // Lokaler Spieltisch. Persönliche Browserwerte haben Vorrang.
    'local' => [
        'mode' => 'bot',            // bot oder human
        'autostart' => true,        // Bot-Partie automatisch starten
        'card_percent' => 100,       // 70 bis 130 in Schritten von 5
        'speed_ms' => 900,           // 100 bis 5400 in Schritten von 100
        'sound' => true,
        'bot_delay_ms' => 1000,      // Reizen und automatischer Start
        'bot_card_ms' => 1800,       // Mensch gegen Bots
        'bid_sound_ms' => 1800,      // Mindestzeit beim Reizen mit Ton
        'announcement_ms' => 2500,   // Skataufnahme und Ansage
        'arrow_ms' => 750,
        'trick_s' => 3,              // Mensch gegen Bots
        'last_trick_s' => 3,
    ],

    // Chatverlauf je Tisch und Fristen für Sprach- und Videochat.
    'chat' => [
        'message_length' => 500,
        'history' => 50,
        'unreachable_s' => 35,
        'invitation_s' => 45,
        'connect_s' => 45,
        'video_width' => 640,
        'video_height' => 480,
        'stun' => 'stun:stun.l.google.com:19302',
    ],

    // Abfrageintervalle im Browser. Kleine Werte erhöhen die Serverlast.
    'poll' => [
        'table_ms' => 1500,
        'active_ms' => 500,
        'background_ms' => 5000,
        'offers_ms' => 5000,
        'dialog_ms' => 2000,
        'presence_ms' => 15000,
        'chat_ms' => 1800,
        'call_ms' => 950,
    ],

    // Bot-Training. Gerade Spielzahlen für Vergleichspaare, höchstens 50.000.
    'training' => [
        'games' => [100, 1000, 10000, 20000, 50000],
        'default_games' => 20000,
        'batch' => 50,
        'budget_ms' => 500,
    ],
]);

// Unpassende Einstellungen früh erkennen, bevor ein Spiel gespeichert wird.
(static function (array $config): void {
    if (!is_string($config['app_name']) || !is_bool($config['show_version']) || !is_bool($config['show_title'])) {
        throw new InvalidArgumentException('Ungültige Einstellungen für die Fußzeile.');
    }
    foreach (['online', 'local', 'chat', 'poll', 'training'] as $group) {
        foreach ($config[$group] as $key => $value) {
            if (in_array($key, ['games', 'mode', 'autostart', 'sound', 'stun'], true)) {
                continue;
            }
            if (!is_int($value) || $value < 1) {
                throw new InvalidArgumentException("Ungültige Einstellung $group.$key");
            }
        }
    }
    foreach (['online', 'training'] as $group) {
        $games = $config[$group]['games'];
        if (!is_array($games) || !in_array($config[$group]['default_games'], $games, true)
            || count(array_unique($games)) !== count($games)) {
            throw new InvalidArgumentException("Ungültige Spielauswahl $group");
        }
        foreach ($games as $n) {
            if (!is_int($n) || $n < 1 || $n > 50000 || $n % ($group === 'online' ? 3 : 2) !== 0) {
                throw new InvalidArgumentException("Ungültige Spielzahl $group");
            }
        }
    }
    $o = $config['online'];
    $local = $config['local'];
    $chat = $config['chat'];
    if (!in_array($o['default_humans'], [1, 2, 3], true)
        || max($o['warn_s'], $o['trick_s'], $o['last_trick_s'] + $o['standings_s']) >= $o['close_s']
        || $o['start_s'] >= $o['expire_offer_s'] || $o['heartbeat_s'] >= $o['hide_offer_s']
        || $o['hide_offer_s'] > $o['expire_offer_s'] || $o['heartbeat_s'] >= $o['close_s']
        || $o['presence_s'] * 1000 <= $config['poll']['presence_ms']
        || $o['name_length'] > 100 || $chat['message_length'] > 5000
        || !preg_match('~^stun:[a-z0-9.-]+(:[0-9]{1,5})?$~iD', $chat['stun'])) {
        throw new InvalidArgumentException('Ungültige Online- oder Chat-Einstellungen.');
    }
    if (!in_array($local['mode'], ['bot', 'human'], true) || !is_bool($local['autostart'])
        || !in_array($config['language'], ['de', 'en'], true) || !is_bool($local['sound'])
        || $local['card_percent'] < 70 || $local['card_percent'] > 130 || $local['card_percent'] % 5
        || $local['speed_ms'] > 5400 || $local['speed_ms'] % 100) {
        throw new InvalidArgumentException('Ungültige Sprache, Kartengröße oder Spielgeschwindigkeit.');
    }
})(SKAT_CONFIG);

return SKAT_CONFIG;
