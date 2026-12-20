<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    16.12.2026
 * Letzte Bearbeitung:  20.12.2026
 * Version:             0.9.9.14
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
function tr(string $de): string {
    global $lang;
    static $en = ['Aktuelles Spiel' => 'Current game',
        'Aktueller Stich' => 'Current trick',
        'Partie beendet' => 'Game over',
        'Alle zehn Stiche sind gespielt. Eine neue Partie kann gestartet werden.' => 'All ten tricks have been played. Start a new game.',
        'Spielmodus' => 'Game mode',
        'Mensch vs. Bot – noch nicht implementiert.' => 'Human vs. Bot – not implemented yet.',
        'Mensch vs. Bot' => 'Human vs. Bot',
        'Ton' => 'Sound',
        'an' => 'on',
        'Kartengröße:' => 'Card size:',
        'Spielgeschwindigkeit:' => 'Game speed:',
        '0,9 s/Zug' => '0.9 s/move',
        'Neue Partie' => 'New game',
        'Start / Fortsetzen' => 'Start / Resume',
        'Einzelschritt' => 'Single step',
        'Pause' => 'Pause',
        'Spielübersicht' => 'Game overview',
        'Spielart:' => 'Contract:',
        'Alleinspieler:' => 'Declarer:',
        'Reizwert' => 'Bid',
        'Reizprotokoll' => 'Bidding log',
        'Spieler' => 'Player',
        'Stiche' => 'Tricks',
        'Augen' => 'Card points',
        'Spielprotokoll öffnen' => 'Open game log',
        'Entwicklung:' => 'Development:',
        'Kartengrafiken:' => 'Card artwork:',
        'Kreuz' => 'Clubs',
        'Pik' => 'Spades',
        'Herz' => 'Hearts',
        'Karo' => 'Diamonds',
        'Eingepasst' => 'Passed in',
        'passt' => 'passes',
        'reizt' => 'bids',
        'hält' => 'holds',
        'Spielprotokoll' => 'Game log',
        'Warte auf eine Partie …' => 'Waiting for a game …',
        'Stich' => 'Trick',
        'Ausgespielte Karten' => 'Cards played',
        'Verdeckte Karte' => 'Face-down card',
        'Spielabrechnung' => 'Game results',
        'Eingepasst – alle Spieler passen.' => 'Passed in – all players passed.',
        'Keine Spielpunkte.' => 'No game points.',
        'gewonnen' => 'won',
        'verloren' => 'lost',
        'Alleinspieler / Gegenpartei' => 'Declarer / defenders',
        'Spitzen' => 'Matadors',
        'Mit' => 'With',
        'Ohne' => 'Without',
        'Grundwert × Gewinnstufen' => 'Base × multiplier',
        'Ansage erfüllt' => 'Announcement fulfilled',
        'Ja' => 'Yes',
        'Nein' => 'No',
        'Überreizt' => 'Overbid',
        'Spielwert' => 'Game value',
        'Abrechnungswert' => 'Charged value',
        'Spielpunkte des Alleinspielers' => 'Declarer game score',
        'Stichaugen' => 'Trick points',
        'Gesamtaugen' => 'Total points',
        'Stichprotokoll' => 'Trick log',
        'Karten in Spielreihenfolge' => 'Cards in play order',
        'Spielprotokoll herunterladen (JSON)' => 'Download game log (JSON)',
        'Neue Skatrunde' => 'New Skat round',
        'Ergebnis schließen' => 'Close results',
        'Gewinner' => 'Winner'];
    return htmlspecialchars($lang === 'en' ? ($en[$de] ?? $de) : $de, ENT_QUOTES, 'UTF-8');
}

// Einheitliche Bezeichnung für Auswahl, Ansage, Spieltisch und Ergebnis.
function skatContractLabel(array $contract, string $lang): string
{
    $english = $lang === 'en';
    $mode = $contract['mode'];
    $names = $english
        ? ['C'=>'Clubs', 'S'=>'Spades', 'H'=>'Hearts', 'D'=>'Diamonds', 'grand'=>'Grand', 'null'=>'Null']
        : ['C'=>'Kreuz', 'S'=>'Pik', 'H'=>'Herz', 'D'=>'Karo', 'grand'=>'Grand', 'null'=>'Null'];
    $name = $names[$mode];
    $hand = !empty($contract['hand']) ? ' Hand' : '';
    $announcement = $contract['announcement'] ?? 'none';
    if ($announcement === 'ouvert') {
        return $name . ' ouvert' . ($mode === 'null' ? $hand : '');
    }
    return $name . $hand . match ($announcement) {
        'schneider' => $english ? ' · Schneider announced' : ' · Schneider angesagt',
        'schwarz' => $english ? ' · Schwarz announced' : ' · Schwarz angesagt',
        default => '',
    };
}
