<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    19.12.2026
 * Letzte Bearbeitung:  19.12.2026
 * Version:             0.9.9.8
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../engine/comparison.php';
require_once __DIR__ . '/../engine/bot_protocol.php';

function checkTactic(bool $ok, string $test): void
{
    if (!$ok) {
        throw new RuntimeException($test);
    }
}

$deck = array_column(SkatCards::createDeck(), null, 'id');
$cards = static fn(array $ids): array => array_map(static fn(string $id): array => $deck[$id], $ids);
$plays = static function (array $ids, int $first = 0) use ($cards): array {
    $trick = [];
    foreach ($cards($ids) as $i => $card) {
        $trick[] = ['player' => ($first + $i) % 3, 'card' => $card];
    }
    return $trick;
};
$pick = static function (
    array $allowed, array $trick, int $solo, string $mode = 'grand', array $history = []
) use ($cards, $plays): string {
    return SkatTacticsV2::choose($cards($allowed), $plays($trick), $mode, count($trick), $solo, $history);
};

checkTactic($pick(['H7', 'H10'], ['HA', 'H8'], 1) === 'H10', 'Sicherer Partnerstich');
checkTactic($pick(['H7', 'H10'], ['HA', 'H8'], 0) === 'H7', 'Keine Augen verschenken');
checkTactic($pick(['H7', 'H10'], ['HA'], 2) === 'H7', 'Alleinspieler noch in Hinterhand');
checkTactic($pick(['D7', 'CJ'], ['H7', 'H9'], 2) === 'D7', 'Trumpf für bessere Stiche sparen');
checkTactic($pick(['D7', 'CJ'], ['HA', 'H9'], 2) === 'CJ', 'Ass stechen');
checkTactic($pick(['H7', 'S7', 'CJ'], [], 0) === 'CJ', 'Mit Kreuz-Bube Trumpf ziehen');
checkTactic($pick(['D7', 'DA'], ['H7', 'H9'], 2, 'D', [
    ['winner' => 2, 'points' => 26], ['winner' => 2, 'points' => 24],
]) === 'DA', '61 Augen mit Trumpf-Ass');
checkTactic($pick(['D7', 'CJ'], ['HK', 'H9'], 2, 'grand', [
    ['winner' => 1, 'points' => 28], ['winner' => 0, 'points' => 28],
]) === 'CJ', '60 Augen der Gegenpartei verhindern');

$void = [['plays' => $plays(['H7', 'C9', 'HK'], 1)]];
checkTactic($pick(['C7', 'H9'], [], 1, 'grand', $void) === 'H9', 'Partner kann Herz stechen');
checkTactic($pick(['C7', 'H9'], [], 1) === 'C7', 'Keine Erinnerung nach Rücknahme');
$trumps = [['plays' => $plays(['SJ', 'HJ', 'DJ'])]];
checkTactic($pick(['CJ', 'HA'], [], 0, 'grand', $trumps) === 'HA', 'Keine fremden Buben mehr');
checkTactic($pick(['C7', 'H10'], [], 0, 'grand', [
    ['plays' => $plays(['HA', 'H7', 'H8'])],
]) === 'H10', 'Zehn nach gefallenem Ass');
checkTactic($pick(['H7', 'HJ', 'HK'], ['HQ'], 1, 'null') === 'HJ', 'Null-Bube unter Dame');
checkTactic($pick(['H7', 'HK'], ['HQ'], 2, 'null') === 'H7', 'Null vor dem Alleinspieler');
checkTactic($pick(['H7', 'D8'], [], 2, 'null', [
    ['plays' => $plays(['HJ', 'H9', 'CA'])],
]) === 'D8', 'Null vermeidet die Fehlfarbe des Alleinspielers');

// Taktik 3 ändert ausschließlich das Gegenspiel in Farbspielen.
$defend = static function (
    array $allowed, array $trick, int $solo, string $mode = 'S', array $history = []
) use ($cards, $plays): string {
    return SkatTacticsV3::choose($cards($allowed), $plays($trick), $mode, count($trick), $solo, $history);
};
checkTactic($pick(['C7', 'HA'], [], 1, 'S') === 'C7', 'Unveränderte Referenz');
checkTactic($defend(['C7', 'HA'], [], 1) === 'HA', 'Ass früh ausspielen');
checkTactic($defend(['C7', 'HK', 'H10'], [], 1) === 'HK', 'Zehn unter dem Ass schonen');
$aceGone = [['plays' => $plays(['HA', 'H7', 'H8'])]];
checkTactic($defend(['C7', 'H10'], [], 1, 'S', $aceGone) === 'H10', 'Stehende Zehn ausspielen');
checkTactic($defend(['C7', 'H10'], [], 1) === 'C7', 'Rücknahme macht die Zehn wieder riskant');
$voidSolo = [['plays' => $plays(['H8', 'H9', 'D9'])]];
checkTactic($defend(['HA', 'H7', 'CK'], [], 2, 'S', $voidSolo) === 'H7', 'Trumpf billig fordern');
checkTactic($defend(['H7', 'HA'], ['H8'], 2) === 'HA', 'Kleines Anspiel des Partners übernehmen');
checkTactic($defend(['H7', 'HA'], ['HQ'], 2, 'S', $voidSolo) === 'H7', 'Bekannte Fehlfarbe beachten');
checkTactic($defend(['H7', 'H10'], ['H8'], 2) === 'H7', 'Zehn in Mittelhand schonen');
checkTactic($defend(['H7', 'H10'], ['HA'], 2) === 'H7', 'Vor dem Alleinspieler nicht schmieren');
checkTactic($defend(['H7', 'H10'], ['HA', 'H8'], 1) === 'H10', 'Partnerstich in Hinterhand');
checkTactic($defend(['D7', 'DA', 'CJ'], ['HA', 'H8'], 0, 'D') === 'D7', 'Klein genug stechen');
checkTactic($defend(['D7', 'DA', 'CJ'], ['HA', 'H8'], 0, 'D', [
    ['winner' => 1, 'points' => 20], ['winner' => 2, 'points' => 18],
]) === 'DA', '60 Augen haben Vorrang');
checkTactic($defend(['D7', 'DA', 'CJ'], ['HA', 'D10'], 1, 'D') === 'DA', 'Kleinster Überstich');
checkTactic($defend(['C7', 'H10'], ['D8', 'CJ'], 1) === 'C7', 'Bei verlorenem Stich Augen sparen');
checkTactic($defend(['H7', 'HA'], ['H8'], 2, 'null') === 'H7', 'Null unverändert');
checkTactic($defend(['H7', 'HA'], ['H8'], 1) === $pick(['H7', 'HA'], ['H8'], 1, 'S'), 'Alleinspiel unverändert');
checkTactic($defend(['C7', 'HA'], [], 1, 'grand') === 'C7', 'Grand unverändert');

// Andere verdeckte Hände und anderer Skat bei gleicher eigener Hand und gleichem Stich.
$fixed = ['CJ', 'CA', 'C10', 'S9', 'HA', 'H10', 'H8', 'D7', 'DK', 'S7'];
$rest = array_values(array_diff_key($deck, array_flip($fixed)));
foreach ([$rest, array_reverse($rest)] as $hidden) {
    $deal = [
        'hands' => [$cards($fixed), array_slice($hidden, 0, 10), array_slice($hidden, 10, 10)],
        'skat' => array_slice($hidden, 20),
    ];
    $game = new SkatGame('S', 2, $deal);
    checkTactic(SkatBot::playCard($game, 'S', 0, 'none') === 'CJ', 'Verdeckte Karten ignorieren');
    checkTactic(SkatBot::playCard($game, 'S', 1, 'none') === 'CA', 'Verdeckte Karten im Gegenspiel');
    checkTactic(SkatBot::playCard($game, 'S', 1, 'none', SkatTacticsV2::ID) === 'D7', 'Laufende Partie');
}

mt_srand(9707);
foreach (SkatRules::GAMES as $mode) {
    $deal = SkatCards::deal();
    foreach ([0, 1, 2] as $solo) {
        $first = SkatBot::simulate($mode, 2, $deal, $solo);
        $second = SkatBot::simulate($mode, 2, $deal, $solo);
        checkTactic($first === $second && $first[30]['finished'], 'Reproduzierbare Partie ' . $mode);
    }
}
// Seltene Ansagen unabhängig vom Reizverhalten auf vollständige, legale Spiele prüfen.
$runs = in_array('--quick', $argv, true) ? 10 : 1000;
foreach (['grand', 'null'] as $mode) {
    for ($i = 0; $i < $runs; $i++) {
        $solo = intdiv($i, 3) % 3;
        $deal = SkatCards::deal();
        $frames = SkatBot::simulate($mode, $i % 3, $deal, $solo);
        $reference = SkatBot::simulate(
            $mode, $i % 3, $deal, $solo, 'none',
            static fn(SkatGame $game): string => SkatBot::playCard($game, $mode, $solo, 'none', SkatTacticsV2::ID)
        );
        checkTactic($frames === $reference, 'Unveränderte Partie ' . $mode);
        $final = $frames[30];
        checkTactic($final['finished'] && count($final['history']) === 10
            && array_sum($final['points']) + SkatCards::countPoints($final['skat']) === 120, $mode);
    }
    echo "OK: $runs vollständige Partien mit festgelegter Spielart $mode.\n";
}

mt_srand(9707);
$result = SkatBot::auctionGame();
checkTactic(($result['auction']['announcement'] ?? '') === 'none', 'Spiel ohne Zusatzansage');
$saved = ['mode' => 'auto', 'result' => $result];
$protocol = skatBotProtocol($saved, str_repeat('a', 24), '0.9.9.8');
checkTactic($protocol['botPlayStrategy'] === 'tactics-v3', 'Neue Bot-Partie');
$saved['result']['botPlayStrategy'] = 'tactics-v2';
$previous = skatBotProtocol($saved, str_repeat('c', 24), '0.9.9.8');
checkTactic($previous['botPlayStrategy'] === 'tactics-v2', 'Gespeicherte Taktik 2');
unset($saved['result']['botPlayStrategy']);
$saved['program_version'] = '0.9.9.6';
$old = skatBotProtocol($saved, str_repeat('b', 24), '0.9.9.8');
checkTactic($old['botPlayStrategy'] === 'random-legal', 'Altprotokoll');
checkTactic(SkatComparison::start()['strategies'] === ['tactics-v2', 'tactics-v3']
    && SkatComparison::start(SkatComparison::V1)['strategies'] === ['tactics-v1', 'tactics-v3']
    && SkatComparison::start(SkatComparison::STANDARD)['strategies'] === ['standard-0.9.9.6', 'tactics-v3'],
    'Referenzen');
echo "OK: Ausspiel, Rollen, Gedächtnis, Null, Endspiel, sechs Spielarten und Protokolle.\n";
