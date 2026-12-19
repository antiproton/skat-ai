<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    19.12.2026
 * Letzte Bearbeitung:  19.12.2026
 * Version:             0.9.9.3
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../engine/bot.php';
require_once __DIR__ . '/../engine/bot_protocol.php';
require_once __DIR__ . '/../language.php';

function checkContract(bool $ok, string $test): void
{
    if (!$ok) {
        throw new RuntimeException($test);
    }
}

$deck = array_column(SkatCards::createDeck(), null, 'id');
$cards = array_map(static fn($id) => $deck[$id],
    ['CJ','CA','C10','CK','CQ','C9','C8','C7','SA','HA','DA','S7']);
foreach ([false, true] as $hand) {
    $choices = SkatContract::choices($hand, 18);
    checkContract(count($choices) === ($hand ? 22 : 7), 'Anzahl der Spielansagen');
    $labels = [];
    foreach ($choices as $choice) {
        $mode = $choice['mode'];
        $name = $choice['announcement'];
        $labels[] = skatContractLabel($choice, 'de');
        $null = $mode === 'null';
        $result = SkatSettlement::calculate($cards, $mode, 18, $null ? 0 : 120, $null ? 0 : 10, $hand, $name);
        checkContract($result['won'] && $result['announcement'] === $name, 'Spielziel');
        if (!$null) {
            $base = ['C'=>12, 'S'=>11, 'H'=>10, 'D'=>9, 'grand'=>24][$mode];
            $factor = 4 + (int)$hand + ['none'=>0, 'schneider'=>1, 'schwarz'=>2, 'ouvert'=>3][$name];
            checkContract($result['score'] === $base * $factor && $result['details']['factor'] === $factor, 'Faktor');
        }
    }
    checkContract(count(array_unique($labels)) === count($choices), 'Eindeutige Bezeichnungen');
}
echo "OK: 7 Ansagen nach Aufnahme und 22 Handansagen\n";

foreach ([[false, 'null', 23], [false, 'null:ouvert', 46], [true, 'null', 35], [true, 'null:ouvert', 59]] as [$hand, $id, $bid]) {
    checkContract(SkatContract::choices($hand, $bid)[$id]['allowed'], 'Null am Grenzwert');
    checkContract(!SkatContract::choices($hand, $bid + 1)[$id]['allowed'], 'Zu niedriger Nullwert');
}
foreach ([['C', false, 'ouvert'], ['grand', false, 'schneider'], ['D', false, 'schwarz'],
    ['null', true, 'schwarz'], ['null', false, 'schneider'], ['H', true, 'falsch'], ['X', true, 'none']] as [$mode, $hand, $name]) {
    try {
        SkatSettlement::calculate($cards, $mode, 18, 90, 8, $hand, $name);
        throw new RuntimeException('Falsche Ansage akzeptiert');
    } catch (InvalidArgumentException $expected) {
        // Erwartete Ablehnung.
    }
}
foreach ([
    ['schneider', 89, 8, 60, -120],
    ['schneider', 90, 8, 60, 60],
    ['schneider', 120, 10, 60, 72],
    ['schwarz', 120, 9, 84, -168],
    ['ouvert', 120, 9, 96, -192],
    ['ouvert', 120, 10, 99, -216],
] as [$name, $eyes, $tricks, $bid, $expected]) {
    $result = SkatSettlement::calculate($cards, 'C', $bid, $eyes, $tricks, true, $name);
    checkContract($result['score'] === $expected && $result['overbid'] === ($bid === 99), 'Gewinnstufe und Überreizung');
}
echo "OK: Reizgrenzen, ungültige Kombinationen, Nullaugenstich und Überreizung\n";

// Eine feste Verteilung bis zum Protokoll durchspielen.
$ids = ['CJ','SJ','HJ','DJ','CA','C10','SA','S10','HA','DA'];
$rest = array_values(array_diff_key($deck, array_flip($ids)));
$deal = [
    'hands' => [array_map(static fn($id) => $deck[$id], $ids), array_slice($rest, 0, 10), array_slice($rest, 10, 10)],
    'skat' => array_slice($rest, 20),
];
$result = SkatBot::auctionGame(2, $deal);
$protocol = skatBotProtocol(['mode'=>'auto', 'result'=>$result], str_repeat('b', 24), '0.9.9.3');
checkContract($protocol['contract'] === ['mode'=>'grand', 'hand'=>true, 'announcement'=>'ouvert']
    && $protocol['settlement']['score'] === 264 && $protocol['wonTricks'][0] === 10
    && $protocol['auction']['gameValue']['factor'] === 11, 'Grand ouvert');
echo "OK: Grand ouvert mit vier Spitzen, zehn Stiche und 264 Punkte im Protokoll\n";

// Die Entscheidung über Null ouvert nach Aufnahme fällt erst nach dem Drücken.
$ids = ['C7','C8','CK','S7','S8','S9','H7','H8','D7','D8'];
$skat = ['C9','DA'];
$rest = array_values(array_diff_key($deck, array_flip(array_merge($ids, $skat))));
$deal = [
    'hands' => [array_map(static fn($id) => $deck[$id], $ids), array_slice($rest, 0, 10), array_slice($rest, 10)],
    'skat' => array_map(static fn($id) => $deck[$id], $skat),
];
$rating = SkatBidding::evaluate($deal['hands'][0]);
$pressed = SkatDiscard::apply($deal, 0, 'null');
checkContract(!$rating['hand'] && $rating['limit'] === 23
    && SkatBidding::announcement($rating, $pressed['hands'][0]) === 'ouvert', 'Null nach dem Drücken');
$frames = SkatBot::simulate('null', 2, $pressed, 0, 'ouvert');
checkContract(!in_array(0, array_column($frames[30]['history'], 'winner'), true), 'Null ouvert ohne Stich');
echo "OK: Null ouvert nach Aufnahme und Drücken\n";
