<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    18.12.2026
 * Letzte Bearbeitung:  18.12.2026
 * Version:             0.9.9.0
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../engine/elo.php';

$protocol = [
    'status' => 'finished', 'simulationVersion' => '0.9.9.0',
    'auction' => ['declarer' => 0], 'settlement' => ['score' => -36],
];
if (!SkatElo::eligible('bot', $protocol)
    || SkatElo::eligible('human', $protocol)
    || SkatElo::eligible('bot', ['status' => 'passed'] + $protocol)
    || SkatElo::eligible('bot', ['auction' => null] + $protocol)
    || SkatElo::eligible('bot', ['simulationVersion' => '0.9.8.5'] + $protocol)) {
    throw new RuntimeException('Falsche Auswahl der Wertungspartien.');
}
echo "OK: Wertungsfilter\n";
foreach ([0, 1, 2] as $solo) {
    foreach ([true, false] as $won) {
        $after = SkatElo::calculate([1000, 1000, 1000], $solo, $won);
        foreach ($after as $seat => $rating) {
            $expected = 1000 + ($won ? 1 : -1) * ($seat === $solo ? 16 : -8);
            if ($rating != $expected) {
                throw new RuntimeException('Falsche Rollenverteilung.');
            }
        }
    }
}
echo "OK: Sieg und Niederlage auf allen drei Sitzen\n";
$ratings = [1200, 900, 1100];
if (SkatElo::calculate($ratings, 0, true)[0] >= 1216
    || SkatElo::calculate($ratings, 1, true)[1] <= 916) {
    throw new RuntimeException('Erwartungswert fehlerhaft.');
}
for ($i = 0; $i < 1000; $i++) {
    $ratings = SkatElo::calculate($ratings, $i % 3, $i % 7 < 4);
    if (abs(array_sum($ratings) - 3200) > 0.00001) {
        throw new RuntimeException('Elo-Summe verändert.');
    }
}
echo "OK: Erwartungswert und konstante Summe über 1000 Partien\n";
