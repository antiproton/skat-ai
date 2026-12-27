<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    19.12.2026
 * Letzte Bearbeitung:  27.12.2026
 * Version:             0.9.9.52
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

checkPair(SkatTraining::DEFAULT_GAMES === SKAT_CONFIG['training']['default_games'], 'Voreinstellung in Partien');
checkPair(SkatTraining::SIZES === SKAT_CONFIG['training']['games'], 'Seriengrößen');
foreach ([false, true] as $compare) {
    $default = SkatTraining::start(SkatTraining::DEFAULT_GAMES, 'test', $compare);
    checkPair($default['target'] === SKAT_CONFIG['training']['default_games'] && ($default['comparison'] !== null) === $compare,
        'Voreinstellung in beiden Trainingsmodi');
    $maximum = SkatTraining::start(max(SkatTraining::SIZES), 'test', $compare);
    checkPair($maximum['target'] === max(SkatTraining::SIZES), 'Maximale Serienlänge');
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

$s = SkatTraining::start(SkatTraining::DEFAULT_GAMES, 'test', true);
$s['target'] = 1000;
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

// Die beiden Reizungen können sogar zu unterschiedlichen Rollen führen.
$pass = ['auction' => ['declarer' => null]];
$win = ['auction' => ['declarer' => 0, 'settlement' => ['won' => true, 'score' => 36, 'overbid' => false]]];
$loss = ['auction' => ['declarer' => 1, 'settlement' => ['won' => false, 'score' => -48, 'overbid' => true]]];
$stats = SkatBiddingComparison::start();
SkatBiddingComparison::record($stats, 0, [$pass, $win]);
SkatBiddingComparison::record($stats, 1, [$loss, $pass]);
SkatBiddingComparison::record($stats, 2, [$loss, $win]);
checkPair($stats['pairs'] === 3 && $stats['passed'] === [1, 1] && $stats['solo'] === [1, 1]
    && $stats['soloWins'] === [0, 1] && $stats['defenceWins'] === [1, 0] && $stats['overbids'] === [1, 0]
    && $stats['score'] === [-48, 36] && $stats['pointsPerDeal'] == [-16, 12]
    && $stats['difference'] == 28 && $stats['higherA'] === 0 && $stats['higherB'] === 2, 'Wertung je Gebung');

mt_srand(1120);
for ($i = 0; $i < 36; $i++) {
    $seat = $i % 3;
    $dealer = intdiv($i, 3) % 3;
    $deal = SkatCards::deal();
    $pair = SkatBiddingComparison::pair($dealer, $deal, $seat);
    foreach ($pair as $index => $result) {
        $limits = [];
        foreach ($deal['hands'] as $player => $hand) {
            $limits[] = SkatBidding::evaluate($hand, $index === 0 || $player !== $seat)['limit'];
        }
        $expected = SkatAuction::run($limits, $dealer);
        checkPair($expected['log'] === $result['auction']['log']
            && $expected['declarer'] === $result['auction']['declarer'], 'Reizung am Testplatz');
        if ($expected['declarer'] !== null) {
            checkPair($result['auction']['originalDeal'] === $deal
                && !$result['auction']['settlement']['overbid'], 'Identische Ausgangskarten und sichere Grenze');
        }
    }
}
$series = SkatTraining::startMode(SkatTraining::DEFAULT_GAMES, 'test', 'bidding');
$series['target'] = 1000;
do {
    $series = SkatTraining::advance($series);
    $stats = $series['bidding'];
    checkPair($series['played'] === 2 * $stats['pairs'] && $series['passed'] === array_sum($stats['passed'])
        && max($stats['seats']) - min($stats['seats']) <= 1, 'Vollständige Reizpaare und Sitzwechsel');
} while ($series['played'] < $series['target']);
checkPair($stats['strategies'] === ['0.9.9.10', '0.9.9.11'] && $stats['pairs'] === 500
    && $stats['difference'] === ($stats['score'][1] - $stats['score'][0]) / 500
    && SkatTraining::advance($series) === $series, 'Reizvergleich am Serienende');
echo "OK: Reizvergleich, Sitzwechsel, Einpassen und Spielpunkte pro Gebung.\n";

// Beim Gegenspielvergleich bleiben die Reizung und das Alleinspiel unverändert.
foreach ([[null, null], ['null', 'none'], ['grand', 'none'], ['C', 'schneider'], ['D', 'ouvert']] as [$mode, $extra]) {
    $prepared = ['mode' => $mode, 'auction' => ['announcement' => $extra]];
    checkPair(!SkatDefenceComparison::accepts($prepared), 'Unpassende Gebung im Gegenspielvergleich');
    try {
        SkatDefenceComparison::pair($prepared);
        throw new RuntimeException('Falsche Spielart angenommen');
    } catch (InvalidArgumentException $expected) {
    }
}
mt_srand(1209);
$changes = 0;
for ($i = 0; $i < 60; $i++) {
    $prepared = SkatBot::prepareAuction($i % 3, SkatCards::deal());
    if (!SkatDefenceComparison::accepts($prepared)) {
        continue;
    }
    $solo = $prepared['auction']['declarer'];
    $mode = $prepared['mode'];
    [$a, $b] = SkatDefenceComparison::pair($prepared);
    $reference = SkatBot::playAuction($prepared, static fn(SkatGame $game): string =>
        SkatBot::playCard($game, $mode, $solo, 'none', SkatTacticsV4::ID));
    checkPair($a === $reference && $b === SkatBot::playAuction($prepared), 'Referenz und aktuelles Bot-Team');
    unset($a['auction']['settlement'], $b['auction']['settlement']);
    checkPair($a['auction'] === $b['auction'] && $a['frames'][0] === $b['frames'][0]
        && $a['mode'] === $b['mode'] && $a['frames'][30]['finished'] && $b['frames'][30]['finished'],
        'Gleiche Ausgangslage für beide Teams');
    foreach ($a['frames'] as $turn => $frame) {
        if ($frame !== $b['frames'][$turn]) {
            checkPair($a['frames'][$turn - 1]['turn'] !== $solo, 'Erste Abweichung muss vom Gegenspiel kommen');
            $changes++;
            break;
        }
    }
}
checkPair($changes > 0, 'Kein unterschiedlicher Spielzug im Gegenspiel');

$stats = SkatDefenceComparison::start();
$result = static fn(int $eyes): array => [
    'mode' => 'D', 'auction' => ['settlement' => ['opponentEyes' => $eyes, 'won' => $eyes < 60]],
];
SkatDefenceComparison::record($stats, [$result(59), $result(60)]);
SkatDefenceComparison::record($stats, [$result(61), $result(62)]);
checkPair($stats['wins'] === [1, 2] && $stats['eyes'] === [120, 122] && $stats['onlyB'] === 1
    && $stats['both'] === 1 && $stats['differencePP'] == 50, 'Teamsiege und Augen einmal pro Partie');

$series = SkatTraining::startMode(SkatTraining::DEFAULT_GAMES, 'test', 'defence');
$series['target'] = 1000;
do {
    $series = SkatTraining::advance($series);
    $stats = $series['defence'];
    $n = $stats['pairs'];
    checkPair($series['played'] === 2 * $n && array_sum($stats['contracts']) === $n
        && $stats['onlyA'] + $stats['onlyB'] + $stats['both'] + $stats['neither'] === $n
        && $stats['wins'] === [$stats['both'] + $stats['onlyA'], $stats['both'] + $stats['onlyB']]
        && ($stats['interval95PP'] !== null) === ($series['played'] === 1000), 'Vollständige Gegenspielpaare');
} while ($series['played'] < $series['target']);
checkPair($stats['strategies'] === ['tactics-v4', 'tactics-v5'] && $stats['declarerStrategy'] === 'tactics-v4'
    && $n === 500 && $stats['skipped'] > 0 && $series['passed'] > 0 && !isset($series['elo'])
    && SkatTraining::advance($series) === $series, 'Gegenspielvergleich am Serienende');
echo "OK: Gegenspiel, Referenz, Ausschlüsse, Augen, Teamsiege und Intervall.\n";

// Beim Drückvergleich ist ausschließlich die Aufteilung der zwölf Karten variabel.
foreach ([[null, false], ['null', false], ['grand', false], ['S', true]] as [$mode, $hand]) {
    $prepared = ['mode' => $mode, 'auction' => ['hand' => $hand, 'announcement' => 'none']];
    checkPair(!SkatDiscardComparison::accepts($prepared), 'Unpassende Gebung im Drückvergleich');
    try {
        SkatDiscardComparison::pair($prepared);
        throw new RuntimeException('Falsche Gebung angenommen');
    } catch (InvalidArgumentException $expected) {
    }
}

mt_srand(1312);
$stats = SkatDiscardComparison::start();
$expected = array_fill(0, 2, ['wins' => 0, 'score' => 0, 'eyes' => 0, 'skatEyes' => 0]);
$changed = 0;
for ($i = 0; $i < 60; $i++) {
    $dealer = $i % 3;
    $deal = SkatCards::deal();
    $prepared = SkatBot::prepareAuction($dealer, $deal);
    if (!SkatDiscardComparison::accepts($prepared)) {
        continue;
    }
    $pair = SkatDiscardComparison::pair($prepared);
    SkatDiscardComparison::record($stats, $pair);
    $solo = $prepared['auction']['declarer'];
    $start = $pair[1]['frames'][0];
    $changed += (int) ($pair[0]['frames'][0]['skat'] !== $start['skat']);
    foreach ($pair as $index => $result) {
        $reference = SkatBot::prepareAuction($dealer, $deal, previousDiscard: $index === 0);
        checkPair($result === SkatBot::playAuction($reference), 'Drückstrategie oder Ausspiel vertauscht');
        $auction = $result['auction'];
        $settlement = $auction['settlement'];
        unset($auction['settlement']);
        checkPair($auction === $prepared['auction'] && $result['mode'] === $prepared['mode'],
            'Reizung, Spielwert und Ausgangskarten müssen gleich bleiben');
        $frames = $result['frames'];
        checkPair($frames[30]['finished'] && $frames[0]['turn'] === ($dealer + 1) % 3, 'Vorhand und vollständiges Spiel');
        foreach ([0, 1, 2] as $player) {
            if ($player !== $solo) {
                checkPair($frames[0]['hands'][$player] === $deal['hands'][$player], 'Hand des Gegenspielers');
            }
        }
        $pressed = SkatCards::countPoints($frames[0]['skat']);
        $eyes = $frames[30]['points'][$solo] + $pressed;
        $expected[$index]['wins'] += (int) ($eyes >= 61);
        $expected[$index]['score'] += $settlement['score'];
        $expected[$index]['eyes'] += $eyes;
        $expected[$index]['skatEyes'] += $pressed;
    }
}
foreach (array_keys($expected[0]) as $field) {
    checkPair($stats[$field] === array_column($expected, $field), 'Drückvergleich wertet ' . $field . ' falsch');
}
checkPair($stats['changed'] === $changed && $changed > 0 && $changed < $stats['pairs'],
    'Gleiche und unterschiedliche Entscheidungen zählen');

$series = SkatTraining::startMode(SkatTraining::DEFAULT_GAMES, 'test', 'discard');
$series['target'] = 1000;
do {
    $series = SkatTraining::advance($series);
    $stats = $series['discard'];
    $n = $stats['pairs'];
    checkPair($series['played'] === 2 * $n && array_sum($stats['contracts']) === $n
        && $stats['onlyA'] + $stats['onlyB'] + $stats['both'] + $stats['neither'] === $n
        && $stats['wins'] === [$stats['both'] + $stats['onlyA'], $stats['both'] + $stats['onlyB']]
        && ($stats['interval95PP'] !== null) === ($series['played'] === 1000), 'Vollständige Drückpaare');
} while ($series['played'] < $series['target']);
checkPair($stats['strategies'] === ['0.9.9.12', '0.9.9.13'] && $stats['playStrategy'] === 'tactics-v5'
    && $n === 500 && $stats['skipped'] > 0 && $series['passed'] > 0 && !isset($series['elo'])
    && SkatTraining::advance($series) === $series, 'Drückvergleich am Serienende');
echo "OK: Drückvergleich, identische Gebungen, Siege, Augen, Spielpunkte und Intervall.\n";
