<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.6.3
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../engine/settlement.php';
$deck = array_column(SkatCards::createDeck(), null, 'id');
$cards = array_map(static fn($id) => $deck[$id], ['CJ','CA','C10','CK','CQ','C9','C8','C7','SA','HA','DA','S7']);
foreach ([
    [61, 5, 24, 24, false],
    [60, 5, 24, -48, false],
    [90, 8, 24, 36, false],
    [30, 2, 24, -72, false],
    [120, 10, 24, 48, false],
    [0, 0, 24, -96, false],
    [70, 5, 35, -72, true],
    [90, 8, 35, 36, false],
] as [$eyes, $tricks, $bid, $score, $overbid]) {
    $result = SkatSettlement::calculate($cards, 'C', $bid, $eyes, $tricks);
    if ($result['score'] !== $score || $result['overbid'] !== $overbid) {
        throw new RuntimeException('Abrechnung fehlerhaft: ' . json_encode($result));
    }
    echo "OK: $eyes Augen, Reizwert $bid, Spielpunkte $score\n";
}

foreach ([[0, 23], [1, -46], [10, -46]] as [$tricks, $score]) {
    $result = SkatSettlement::calculate($cards, 'null', 23, 0, $tricks);
    if ($result['score'] !== $score || $result['schneider'] || $result['schwarz']) {
        throw new RuntimeException('Nullabrechnung fehlerhaft');
    }
    echo "OK: Nullspiel mit $tricks Stichen\n";
}

foreach ([['C', 36, 61, 5, 36], ['null', 35, 0, 0, 35], ['null', 35, 0, 1, -70]] as [$mode, $bid, $eyes, $tricks, $score]) {
    if (SkatSettlement::calculate($cards, $mode, $bid, $eyes, $tricks, true)['score'] !== $score) throw new RuntimeException('Handspielabrechnung fehlerhaft');
    echo "OK: Handspiel $mode $score\n";
}

foreach ([
    ['C', true, 'schneider', 90, 8, 60],
    ['C', true, 'schneider', 89, 8, -120],
    ['C', true, 'schwarz', 120, 10, 84],
    ['C', true, 'schwarz', 100, 9, -168],
    ['C', true, 'ouvert', 120, 10, 96],
    ['null', false, 'ouvert', 0, 0, 46],
    ['null', true, 'ouvert', 0, 0, 59],
    ['null', true, 'ouvert', 0, 1, -118],
] as [$mode, $hand, $announcement, $eyes, $tricks, $score]) {
    $result = SkatSettlement::calculate($cards, $mode, 18, $eyes, $tricks, $hand, $announcement);
    if ($result['score'] !== $score) throw new RuntimeException('Ansageabrechnung fehlerhaft: ' . json_encode($result));
    echo "OK: $mode $announcement $score\n";
}
