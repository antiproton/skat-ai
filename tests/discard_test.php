<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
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
require_once __DIR__ . '/../engine/discard.php';

function checkDiscard(bool $ok, string $test): void
{
    if (!$ok) {
        throw new RuntimeException($test);
    }
}

mt_srand(1313);

foreach (['C', 'S', 'H', 'D', 'grand', 'null'] as $mode) {
    for ($i = 0; $i < 100; $i++) {
        $deal = SkatCards::deal();
        $player = $i % 3;
        $result = SkatDiscard::apply($deal, $player, $mode);
        new SkatGame($mode, 2, $result);
        if (in_array($mode, SkatCards::SUITS, true)) {
            $isTrump = static fn(array $card): bool => SkatRules::isTrump($card, $mode);
            $before = count(array_filter(array_merge($deal['hands'][$player], $deal['skat']), $isTrump));
            $after = count(array_filter($result['hands'][$player], $isTrump));
            checkDiscard($after === min(10, $before), 'Trumpfzahl erhalten');
        } else {
            checkDiscard($result === SkatDiscard::apply($deal, $player, $mode, true), 'Grand und Null unverändert');
        }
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

$deck = array_column(SkatCards::createDeck(), null, 'id');
$makeDeal = static function (array $ids) use ($deck): array {
    $own = array_map(static fn(string $id): array => $deck[$id], $ids);
    $rest = array_values(array_diff_key($deck, array_flip($ids)));
    return [
        'hands' => [array_slice($own, 0, 10), array_slice($rest, 0, 10), array_slice($rest, 10)],
        'skat' => array_slice($own, 10),
    ];
};
$press = static fn(array $deal, bool $old = false): array =>
    array_column(SkatDiscard::apply($deal, 0, 'S', $old)['skat'], 'id');

// Die eindeutig beste Wahl muss an allen 66 Positionen gefunden werden.
$keep = ['S7', 'S8', 'S9', 'SA', 'CJ', 'SJ', 'HA', 'H10', 'C7', 'D8'];
for ($i = 0; $i < 11; $i++) {
    for ($j = $i + 1; $j < 12; $j++) {
        $ids = $keep;
        array_splice($ids, $i, 0, ['D10']);
        array_splice($ids, $j, 0, ['CK']);
        $deal = $makeDeal($ids);
        checkDiscard($press($deal) === ['D10', 'CK'], 'Paar übersehen oder Ass-Zehn aufgelöst');
        [$deal['hands'][1], $deal['hands'][2]] = [$deal['hands'][2], $deal['hands'][1]];
        checkDiscard($press($deal) === ['D10', 'CK'], 'Verdeckte Gegnerkarten beeinflussen das Drücken');
    }
}
checkDiscard($press($deal, true) === ['H10', 'D10'], 'Frühere Drückstrategie als Referenz');
checkDiscard($press($makeDeal(['S7', 'S8', 'S9', 'SA', 'CJ', 'SJ', 'HA', 'H10', 'D10', 'CK', 'C7', 'C8']))
    === ['D10', 'CK'], 'Karo freimachen und die geschützte Zehn behalten');
checkDiscard($press($makeDeal(['S7', 'S8', 'S9', 'SA', 'CJ', 'SJ', 'HJ', 'DJ', 'SQ', 'SK', 'S10', 'CA']))
    === ['S7', 'CA'], 'Bei elf Trümpfen nur den schwächsten abgeben');
checkDiscard($press($makeDeal(['S7', 'S8', 'S9', 'SA', 'CJ', 'SJ', 'HJ', 'DJ', 'SQ', 'SK', 'HA', 'DA']))
    === ['HA', 'DA'], 'Zehn Trümpfe erhalten');
echo "OK: Alle 66 Paarpositionen, Nebenfarben, Trumpfstärke und verdeckte Karten.\n";

require_once __DIR__ . '/../engine/bot.php';
require_once __DIR__ . '/../engine/bot_protocol.php';

$version = (require __DIR__ . '/../config.php')['version'];
$result = SkatBot::auctionGame(2, $deal);
checkDiscard($result['mode'] !== null && !$result['auction']['hand'], 'Bot-Partie mit Skataufnahme');
$saved = ['mode' => 'auto', 'result' => $result];
$protocol = skatBotProtocol($saved, str_repeat('a', 24), $version);
checkDiscard($protocol['botDiscardVersion'] === SkatDiscard::CURRENT
    && $protocol['originalDeal'] === $deal && $protocol['dealAtPlayStart'] === SkatDiscard::apply(
        $deal, $result['auction']['declarer'], $result['mode']
    ), 'Drückstrategie im Protokoll');
unset($saved['result']['botDiscardVersion']);
$old = skatBotProtocol($saved, str_repeat('b', 24), $version);
checkDiscard($old['botDiscardVersion'] === null, 'Keine neue Kennung für alte Partien');
echo "OK: Drückstrategie, Ausgangskarten und altes Protokoll.\n";
