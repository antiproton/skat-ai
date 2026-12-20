<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    19.12.2026
 * Letzte Bearbeitung:  20.12.2026
 * Version:             0.9.9.12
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

// Taktik 4 schont die Trumpfvollen beim Ausspiel und sticht damit in Nebenfarben.
$declare = static function (
    array $allowed, array $trick, array $history = [], string $mode = 'S'
) use ($cards, $plays): string {
    $solo = count($trick);
    return SkatTacticsV4::choose($cards($allowed), $plays($trick), $mode, $solo, $solo, $history);
};
checkTactic($defend(['SA', 'D7'], [], 0) === 'SA', 'Taktik 3 bleibt als Referenz erhalten');
checkTactic($declare(['SA', 'D7'], []) === 'D7', 'Letztes Trumpf-Ass unter fremden Buben halten');
checkTactic($declare(['S10', 'SA', 'D7'], []) === 'D7', 'Zwei Trumpfvolle halten');
checkTactic($declare(['SK', 'S8', 'HA'], []) === 'S8', 'Billig Trumpf ziehen');
checkTactic($declare(['CJ', 'S8', 'HA'], []) === 'CJ', 'Mit dem höchsten Buben ziehen');
checkTactic($declare(['CJ', 'S8', 'HA'], [], [
    ['plays' => $plays(['SJ', 'D7', 'C7'])],
]) === 'HA', 'Kein Trumpfzug, wenn beide Gegenspieler trumpffrei sind');
checkTactic($declare(['S7', 'SA'], ['HA']) === 'SA', 'Erste Farbrunde in Mittelhand');
$secondLead = [['plays' => $plays(['HK', 'H8', 'H7']), 'winner' => 0, 'points' => 4]];
checkTactic($declare(['S7', 'SA'], ['HA'], $secondLead) === 'S7', 'Überstich beim Nachspiel beachten');
checkTactic($declare(['S7', 'SA'], ['HA'], [
    ['plays' => $plays(['CJ', 'S8', 'C7']), 'winner' => 0, 'points' => 2], ...$secondLead,
]) === 'SA', 'Trumpffreie Hinterhand kann nicht überstechen');
checkTactic($declare(['S7', 'S10'], ['HA', 'H9']) === 'S10', 'Trumpf-Zehn heimbringen');
checkTactic($declare(['S7', 'SA'], ['HA', 'CJ']) === 'S7', 'Keine Vollen an den Kreuz-Buben abgeben');
checkTactic($declare(['S7', 'SA'], ['HA', 'H9'], [
    ['winner' => 2, 'points' => 26], ['winner' => 2, 'points' => 24],
]) === 'S7', 'Kleinster Trumpf genügt für 61 Augen');
checkTactic($declare(['S7', 'SA'], ['HA', 'H9'], [
    ['winner' => 2, 'points' => 26], ['winner' => 2, 'points' => 23],
]) === 'SA', 'Sieg mit Trumpf-Ass sichern');
checkTactic($declare(['S7', 'SA'], ['CJ']) === 'S7', 'Trumpf bedienen');
checkTactic($declare(['S7', 'SA'], ['HA'], $secondLead, 'D') === 'S7', 'Spielart beachten');

// Taktik 5 behält hohe Karten, wenn mit kleinen Karten Druck möglich ist.
$team = static function (
    array $allowed, array $trick, int $solo, array $history = [], string $mode = 'S'
) use ($cards, $plays): string {
    return SkatTacticsV5::choose($cards($allowed), $plays($trick), $mode, count($trick), $solo, $history);
};
checkTactic($team(['C7', 'HA'], [], 1) === 'C7', 'Ass vor möglichem Abstich schützen');
checkTactic($team(['C8', 'H7'], [], 1) === 'H7', 'Kein gespeicherter Farbfehler nach Rücknahme');
$partnerVoid = [['plays' => $plays(['C7', 'C9', 'H8']), 'winner' => 1, 'points' => 0]];
checkTactic($team(['C8', 'H7'], [], 1, $partnerVoid) === 'C8', 'Partner in Hinterhand kann stechen');
checkTactic($team(['H7', 'C8'], [], 1, [
    ['plays' => $plays(['H9', 'H8', 'HQ']), 'winner' => 2, 'points' => 3],
]) === 'C8', 'Ungespielte Farbe bevorzugen');
checkTactic($team(['C7', 'H9', 'HQ', 'HK', 'H10'], [], 2) === 'H9', 'Lange Farbe klein anspielen');
checkTactic($team(['C7', 'H9', 'HQ', 'HK', 'HJ'], [], 2) === 'C7', 'Bube zählt als Trumpf');
checkTactic($team(['H7', 'H10'], ['HA'], 2) === 'H7', 'Nicht blind in Mittelhand schmieren');
$noTrump = [['plays' => $plays(['CJ', 'S7', 'C8']), 'winner' => 0, 'points' => 2]];
checkTactic($team(['H7', 'H10'], ['HA'], 2, $noTrump) === 'H10', 'Sicherer Partnerstich in Mittelhand');
checkTactic($team(['H7', 'H10'], ['HK'], 2, $noTrump) === 'H7', 'Fehlendes Ass beachten');
checkTactic($team(['DA', 'C10'], ['HA', 'H7'], 1) === 'C10', 'Gefährdete Zehn vor Ass schmieren');
checkTactic($team(['CJ', 'D7'], ['HA', 'H8'], 1) === 'D7', 'Starken Trumpf nicht auf Partnerstich legen');
checkTactic($team(['CJ', 'D7'], ['HQ', 'H8'], 0) === 'D7', 'Billigen Stich nicht stechen');
checkTactic($team(['CJ', 'D7'], ['HA', 'H8'], 0) === 'CJ', 'Volle stechen');
checkTactic($team(['CJ', 'D7'], ['HQ', 'H8'], 0, [
    ['winner' => 2, 'points' => 27], ['winner' => 1, 'points' => 28],
]) === 'CJ', '60 Augen mit kleinem Stich sichern');
checkTactic($team(['CJ', 'D7'], ['HQ', 'H8'], 0, [
    ['winner' => 0, 'points' => 29], ['winner' => 0, 'points' => 29],
]) === 'CJ', '61 sichtbare Augen des Alleinspielers verhindern');
checkTactic($team(['CJ', 'D7'], ['HA', 'H8'], 1, [
    ['plays' => $plays(['CA', 'C10', 'CK']), 'winner' => 0, 'points' => 25],
    ['plays' => $plays(['DA', 'D10', 'D9']), 'winner' => 0, 'points' => 21],
    ['plays' => $plays(['DJ', 'S7', 'S8']), 'winner' => 0, 'points' => 2],
]) === 'CJ', 'Partnerstich mit Trumpf zum Sieg ergänzen');
checkTactic($team(['S7', 'SA'], ['HA'], 1) === 'SA', 'Taktik 4 als Alleinspieler beibehalten');

// Andere verdeckte Hände und anderer Skat bei gleicher eigener Hand und gleichem Stich.
$hiddenGames = static function (array $fixed) use ($deck, $cards): Generator {
    $rest = array_values(array_diff_key($deck, array_flip($fixed)));
    foreach ([$rest, array_reverse($rest)] as $hidden) {
        $deal = [
            'hands' => [$cards($fixed), array_slice($hidden, 0, 10), array_slice($hidden, 10, 10)],
            'skat' => array_slice($hidden, 20),
        ];
        yield new SkatGame('S', 2, $deal);
    }
};
$fixed = ['CJ', 'CA', 'C10', 'S9', 'HA', 'H10', 'H8', 'D7', 'DK', 'S7'];
foreach ($hiddenGames($fixed) as $game) {
    checkTactic(SkatBot::playCard($game, 'S', 0, 'none') === 'CJ', 'Verdeckte Karten ignorieren');
    checkTactic(SkatBot::playCard($game, 'S', 1, 'none') === 'D7', 'Verdeckte Karten im Gegenspiel');
    checkTactic(SkatBot::playCard($game, 'S', 1, 'none', SkatTacticsV4::ID) === 'CA', 'Taktik 4 im Gegenspiel');
    checkTactic(SkatBot::playCard($game, 'S', 1, 'none', SkatTacticsV2::ID) === 'D7', 'Laufende Partie');
    checkTactic(SkatBot::playCard($game, 'S', 1, 'none', SkatTacticsV3::ID) === 'CA', 'Taktik 3 im Gegenspiel');
}

// Gleiche Ausgangslage mit einer echten Wahl zwischen alter und neuer Taktik.
$fixed = ['SA', 'S10', 'S8', 'SK', 'C7', 'C9', 'HK', 'H8', 'D9', 'D7'];
foreach ($hiddenGames($fixed) as $game) {
    checkTactic(SkatBot::playCard($game, 'S', 0, 'none', SkatTacticsV3::ID) === 'SK', 'Alte Partie mit Taktik 3');
    checkTactic(SkatBot::playCard($game, 'S', 0, 'none') === 'S8', 'Taktik 4 unabhängig von verdeckten Karten');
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
$version = (require __DIR__ . '/../config.php')['version'];
$protocol = skatBotProtocol($saved, str_repeat('a', 24), $version);
checkTactic($protocol['botPlayStrategy'] === 'tactics-v5', 'Neue Bot-Partie');
foreach (['tactics-v2', 'tactics-v3', 'tactics-v4'] as $strategy) {
    $saved['result']['botPlayStrategy'] = $strategy;
    $previous = skatBotProtocol($saved, str_repeat('c', 24), $version);
    checkTactic($previous['botPlayStrategy'] === $strategy, 'Gespeicherte Strategie ' . $strategy);
}
unset($saved['result']['botPlayStrategy']);
$saved['program_version'] = '0.9.9.6';
$old = skatBotProtocol($saved, str_repeat('b', 24), $version);
checkTactic($old['botPlayStrategy'] === 'random-legal', 'Altprotokoll');
checkTactic(SkatComparison::start()['strategies'] === ['tactics-v3', 'tactics-v4']
    && SkatComparison::start(SkatTacticsV2::ID)['strategies'] === ['tactics-v2', 'tactics-v4']
    && SkatComparison::start(SkatComparison::V1)['strategies'] === ['tactics-v1', 'tactics-v4']
    && SkatComparison::start(SkatComparison::STANDARD)['strategies'] === ['standard-0.9.9.6', 'tactics-v4'],
    'Referenzen');
echo "OK: Ausspiel, Rollen, Gedächtnis, Null, Endspiel, sechs Spielarten und Protokolle.\n";
