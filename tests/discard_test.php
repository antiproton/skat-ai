<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.6.1
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/../engine/discard.php';

foreach (['C', 'S', 'H', 'D', 'grand', 'null'] as $mode) {
    for ($i = 0; $i < 100; $i++) {
        $deal = SkatCards::deal();
        $player = $i % 3;
        $result = SkatDiscard::apply($deal, $player, $mode);
        new SkatGame($mode, 2, $result);
        foreach ($deal['hands'] as $p => $hand) {
            if ($p !== $player && $result['hands'][$p] !== $hand) {
                throw new RuntimeException('Gegenspielerhand verändert');
            }
        }
        if ($result !== SkatDiscard::apply($deal, $player, $mode)) {
            throw new RuntimeException('Nicht deterministisch');
        }
    }
}
echo "OK: 600 Skataufnahmen, Kartenbestand und Gegenspieler geprüft.\n";
