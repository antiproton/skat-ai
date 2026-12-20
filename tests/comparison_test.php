<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    19.12.2026
 * Letzte Bearbeitung:  20.12.2026
 * Version:             0.9.9.10
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../engine/training.php';

function checkPair(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

checkPair(SkatTraining::DEFAULT_GAMES === 20000, 'Voreinstellung in Partien');
checkPair(SkatTraining::SIZES === [100, 1000, 10000, 20000, 50000], 'Seriengrößen');
foreach ([false, true] as $compare) {
    $default = SkatTraining::start(SkatTraining::DEFAULT_GAMES, 'test', $compare);
    checkPair($default['target'] === 20000 && ($default['comparison'] !== null) === $compare,
        'Voreinstellung in beiden Trainingsmodi');
    $maximum = SkatTraining::start(50000, 'test', $compare);
    checkPair($maximum['target'] === 50000, 'Maximale Serienlänge');
    foreach ([50001, 100000, 100001, 1000000] as $tooMany) {
        try {
            SkatTraining::start($tooMany, 'test', $compare);
            throw new RuntimeException('Obergrenze überschritten');
        } catch (InvalidArgumentException $expected) {
        }
    }
}

$deck = array_column(SkatCards::createDeck(), null, 'id');
$trick = [
    ['player' => 0, 'card' => $deck['HA']],
    ['player' => 1, 'card' => $deck['H8']],
];
$legal = [$deck['H7'], $deck['H10']];
checkPair(SkatTactics::choose($legal, $trick, 'grand', 2, 1) === 'H10', 'Partner schmieren');
checkPair(SkatTactics::choose($legal, $trick, 'grand', 2, 0) === 'H7', 'Augen sparen');
checkPair(SkatTactics::choose([$deck['H7'], $deck['HA']], [$trick[1]], 'null', 2, 2) === 'H7', 'Null');

$stats = SkatComparison::start();
for ($i = 0; $i < 100; $i++) {
    SkatComparison::record($stats, $i % 3, $i < 40, $i < 30, $i >= 20 && $i < 90);
}
checkPair($stats['onlyA'] === 20 && $stats['onlyB'] === 60 && $stats['both'] === 10
    && $stats['neither'] === 10 && $stats['soloWins'] === [30, 20]
    && $stats['defenceWins'] === [0, 50] && $stats['differencePP'] == 40
    && $stats['interval95PP'] === null, 'Paarzählung');
SkatComparison::finish($stats);
checkPair(abs($stats['interval95PP'][0] - 12.83797) < 0.001
    && abs($stats['interval95PP'][1] - 67.16203) < 0.001, '95-%-Intervall');

mt_srand(19122026);
$checked = 0;
for ($i = 0; $i < 18; $i++) {
    $prepared = SkatBot::prepareAuction($i % 3, SkatCards::deal());
    if ($prepared['mode'] === null) {
        continue;
    }
    $seat = intdiv($i, 3) % 3;
    [$a, $b] = SkatComparison::pair($prepared, $seat);
    if ($seat !== $prepared['auction']['declarer'] || $prepared['auction']['announcement'] !== 'none'
        || !in_array($prepared['mode'], SkatCards::SUITS, true)) {
        checkPair($a === $b, 'Nur das Alleinspiel in Farbspielen ohne Zusatzansage darf sich ändern');
    }
    unset($a['auction']['settlement'], $b['auction']['settlement']);
    checkPair($a['frames'][0] === $b['frames'][0] && $a['auction'] === $b['auction']
        && $a['mode'] === $b['mode'] && count($a['frames']) === 31 && count($b['frames']) === 31,
        'Verteilung, Reizung, Ansage und Spieldauer');
    foreach ($a['frames'] as $turn => $frame) {
        if ($frame !== $b['frames'][$turn]) {
            checkPair($a['frames'][$turn - 1]['turn'] === $seat, 'Erste Abweichung außerhalb des Testplatzes');
            break;
        }
    }
    $checked++;
}
checkPair($checked > 0, 'Keine Vergleichspaare');

$s = SkatTraining::start(1000, 'test', true);
do {
    $s = SkatTraining::advance($s);
    $c = $s['comparison'];
    checkPair($c['pairs'] * 2 === $s['played'] && array_sum($c['seats']) === $c['pairs']
        && max($c['seats']) - min($c['seats']) <= 1, 'Rotation und vollständige Paare');
    checkPair(($c['interval95PP'] === null) === ($s['played'] < 1000), 'Zeitpunkt der Auswertung');
} while ($s['played'] < 1000);
checkPair($c['strategies'] === ['tactics-v3', 'tactics-v4']
    && $c['defenceWins'][0] === $c['defenceWins'][1], 'Taktik 4 im Strategievergleich');
checkPair($c['pairs'] === 500 && array_sum($s['contracts']) === 1000
    && $c['soloWins'][0] + $c['defenceWins'][0] === $c['onlyA'] + $c['both']
    && $c['soloWins'][1] + $c['defenceWins'][1] === $c['onlyB'] + $c['both'], 'Siegquoten');
echo "OK: Taktik, Obergrenze, Ausgangslage, Sitzwechsel, Paarstatistik und Intervall.\n";
