<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    19.12.2026
 * Letzte Bearbeitung:  20.12.2026
 * Version:             0.9.9.13
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../engine/training.php';

// Der Testplatz wechselt wie im Webtraining. Eigener Seed für die Abschlussmessung.
$reference = SkatTacticsV3::ID;
$games = SkatTraining::DEFAULT_GAMES;
$mode = null;
foreach (array_slice($argv, 1) as $option) {
    if (in_array($option, ['--bidding', '--defence', '--discard'], true)) {
        if ($mode !== null) {
            throw new InvalidArgumentException('Bitte genau einen Vergleich auswählen.');
        }
        $mode = substr($option, 2);
        continue;
    }
    if (str_starts_with($option, '--games=')) {
        $size = substr($option, strlen('--games='));
        if (!in_array($size, array_map('strval', SkatTraining::SIZES), true)) {
            throw new InvalidArgumentException('Erlaubte Spielzahlen sind ' . implode(', ', SkatTraining::SIZES));
        }
        $games = (int) $size;
        continue;
    }
    $reference = match ($option) {
        '--v2' => SkatTacticsV2::ID,
        '--v1' => SkatComparison::V1,
        '--standard' => SkatComparison::STANDARD,
        default => throw new InvalidArgumentException('Erlaubt sind --discard, --defence, --bidding, --v2, --v1, --standard oder --games=Anzahl'),
    };
}
if ($mode !== null) {
    if ($reference !== SkatTacticsV3::ID) {
        throw new InvalidArgumentException('Dieser Vergleich hat eine feste Referenz.');
    }
    $seed = match ($mode) {
        'discard' => 13201226,
        'defence' => 12201226,
        'bidding' => 11201226,
    };
    mt_srand($seed);
    $series = SkatTraining::startMode($games, (require __DIR__ . '/../config.php')['version'], $mode);
    while ($series['played'] < $games) {
        $series = SkatTraining::advance($series);
    }
    echo json_encode(['seed' => $seed, 'php' => PHP_VERSION] + $series, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), PHP_EOL;
    exit;
}
// Dieselbe Verteilung wird genau einmal pro Strategie gespielt.
$targetPairs = intdiv($games, 2);
$seed = 10201226;
mt_srand($seed);
$stats = SkatComparison::start($reference);
$score = [0, 0];
$overbid = [0, 0];
$passed = 0;
$contracts = array_fill_keys(SkatRules::GAMES, 0);
$start = hrtime(true);
while ($stats['pairs'] < $targetPairs) {
    $n = $stats['pairs'];
    $seat = $n % 3;
    $dealer = ($seat + intdiv($n, 3) + 2) % 3;
    $prepared = SkatBot::prepareAuction($dealer, SkatCards::deal(), previousDiscard: true);
    $solo = $prepared['auction']['declarer'];
    if ($solo === null) {
        $passed++;
        continue;
    }
    $contracts[$prepared['mode']]++;
    $isSolo = $seat === $solo;
    $wins = [];
    foreach (SkatComparison::pair($prepared, $seat, $reference) as $i => $result) {
        $settlement = $result['auction']['settlement'];
        $wins[] = $settlement['won'] === $isSolo;
        if ($isSolo) {
            $score[$i] += $settlement['score'];
            $overbid[$i] += (int) $settlement['overbid'];
        }
    }
    SkatComparison::record($stats, $seat, $isSolo, $wins[0], $wins[1]);
}
$seconds = (hrtime(true) - $start) / 1e9;
SkatComparison::finish($stats);
echo json_encode([
    'version' => (require __DIR__ . '/../config.php')['version'],
    'seed' => $seed,
    'games' => $games,
    'php' => PHP_VERSION,
    'passed' => $passed,
    'contracts' => $contracts,
    'comparison' => $stats,
    'meanSoloScore' => array_map(static fn(int $sum): float => $sum / $stats['solo'], $score),
    'soloOverbids' => $overbid,
    'seconds' => $seconds,
    'msPerGame' => 1000 * $seconds / (2 * $stats['pairs']),
], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), PHP_EOL;
