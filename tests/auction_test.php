<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.4.0
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../engine/auction.php';

$cases = [
    [[0, 0, 0], 2, null, 0],
    [[18, 0, 0], 2, 0, 18],
    [[0, 18, 0], 2, 1, 18],
    [[0, 0, 18], 2, 2, 18],
    [[18, 18, 18], 2, 0, 18],
    [[18, 20, 0], 2, 1, 20],
    [[18, 20, 22], 2, 2, 22],
    [[18, 18, 18], 0, 1, 18],
    [[264, 264, 264], 2, 0, 264],
];

foreach ($cases as $index => [$limits, $dealer, $winner, $bid]) {
    $result = SkatAuction::run($limits, $dealer);

    if ($result['declarer'] !== $winner || $result['bid'] !== $bid) {
        throw new RuntimeException('Reiztest fehlgeschlagen: ' . ($index + 1));
    }

    echo 'OK: Reiztest ' . ($index + 1) . PHP_EOL;
}

echo 'Alle Reiztests erfolgreich.' . PHP_EOL;
