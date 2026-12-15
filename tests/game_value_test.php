<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.5.1
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/../engine/game_value.php';
$deck = array_column(SkatCards::createDeck(), null, 'id');
$cases = [
    [['CJ'], 'C', false, false, false, true, 1, 24],
    [['SJ'], 'S', false, false, false, false, 1, 22],
    [['CJ','SJ','HJ'], 'grand', false, false, false, true, 3, 96],
    [['DJ'], 'grand', false, false, false, false, 3, 96],
    [['CJ','SJ','HJ','DJ','HA'], 'H', false, false, false, true, 5, 60],
    [['CJ'], 'D', true, true, true, true, 1, 45],
    [['CJ'], 'grand', false, false, true, true, 1, 96],
    [['C7'], 'grand', false, false, false, false, 4, 120],
];
foreach ($cases as [$ids,$mode,$hand,$schneider,$schwarz,$with,$count,$value]) {
    $cards = array_map(static fn($id) => $deck[$id], $ids);
    $result = SkatGameValue::calculate($cards,$mode,$hand,$schneider,$schwarz);
    if ($result['with'] !== $with || $result['matadors'] !== $count || $result['value'] !== $value) {
        throw new RuntimeException('Spielwert falsch: ' . json_encode($result));
    }
}
echo "OK: 8 Spielwerttests.\n";
