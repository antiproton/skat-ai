<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  20.12.2026
 * Version:             0.9.9.11
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../engine/bidding.php';
require_once __DIR__ . '/../engine/auction.php';

$deck = array_column(SkatCards::createDeck(), null, 'id');
$cases = [
    [['C7','C8','C9','S7','S8','S9','H7','H8','D7','D8'], 'null', 59, true, 'ouvert'],
    [['CJ','SJ','HJ','DJ','CA','C10','CK','CQ','C9','C8'], 'C', 204, true, 'ouvert'],
    [['CJ','SJ','HJ','DJ','CA','C10','SA','S10','HA','DA'], 'grand', 264, true, 'ouvert'],
    [['CJ','SJ','HJ','DJ','CA','C10','SA','S10','HA','D7'], 'grand', 240, true, 'schwarz'],
    [['CJ','SJ','HJ','DJ','CA','C7','SA','S7','HA','D7'], 'grand', 192, true, 'schneider'],
    [['C7','C8','C10','S7','S8','S9','H7','H8','D7','D8'], 'null', 35, true, 'none'],
    [['C7','C8','CK','S7','S8','S9','H7','H8','D7','D8'], 'null', 23, false, 'none'],
];

foreach ($cases as $index => [$ids, $mode, $limit, $playHand, $announcement]) {
    $hand = array_map(static fn(string $id): array => $deck[$id], $ids);
    $result = SkatBidding::evaluate($hand);
    if ($result['mode'] !== $mode || $result['limit'] !== $limit) {
        throw new RuntimeException('Handbewertung fehlgeschlagen: ' . ($index + 1));
    }
    if (($result['hand'] ?? false) !== $playHand || $result['announcement'] !== $announcement) {
        throw new RuntimeException('Handspielauswahl fehlerhaft.');
    }
    if ($result !== SkatBidding::evaluate(array_reverse($hand))) {
        throw new RuntimeException('Bewertung hängt von Kartenreihenfolge ab.');
    }
    echo 'OK: Handbewertung ' . ($index + 1) . PHP_EOL;
}

try {
    SkatBidding::evaluate([]);
    throw new RuntimeException('Ungültige Hand akzeptiert.');
} catch (InvalidArgumentException $e) {
    echo 'OK: Ungültige Hand abgelehnt' . PHP_EOL;
}

$moderate = array_map(static fn(string $id): array => $deck[$id],
    ['CJ','HJ','C7','C8','C9','SA','S7','H8','D7','D8']);
$rating = SkatBidding::evaluate($moderate);
if ($rating['mode'] !== 'C' || $rating['limit'] < 18) {
    throw new RuntimeException('Spielbare mittlere Hand wurde abgelehnt.');
}
echo "OK: Mittlere Hand akzeptiert\n";

// Bei unveränderten Karten darf nur die Wahl der Reizstrategie den Ausschlag geben.
$choices = [
    [['D9','C8','DK','H7','HK','DJ','D10','SK','H10','HQ'], 'H', 20, null, 0],
    [['DA','C9','C8','CQ','CJ','HQ','SJ','S8','HK','S7'], 'C', 36, 'C', 20],
    [['C7','CJ','CA','SK','S10','S8','SJ','H7','CQ','HA'], 'C', 36, 'S', 33],
    [['DQ','C10','CA','SA','C8','S9','CJ','SQ','DK','D7'], 'C', 24, 'D', 18],
];
foreach ($choices as [$ids, $oldMode, $oldLimit, $mode, $limit]) {
    $hand = array_map(static fn(string $id): array => $deck[$id], $ids);
    $old = SkatBidding::evaluate($hand, true);
    $new = SkatBidding::evaluate($hand);
    if ($old['mode'] !== $oldMode || $old['limit'] !== $oldLimit
        || $new['mode'] !== $mode || $new['limit'] !== $limit
        || $new !== SkatBidding::evaluate(array_reverse($hand))) {
        throw new RuntimeException('Farbwahl, Passen oder Reizgrenze falsch.');
    }
}
echo "OK: Passen, begrenztes Reizen und alternative Trumpffarben\n";

// Die direkte Berechnung gegen alle 231 möglichen Skatpaare prüfen.
mt_srand(111220);
for ($i = 0; $i < (in_array('--quick', $argv, true) ? 8 : 80); $i++) {
    $hand = SkatCards::deal()['hands'][0];
    $unknown = array_values(array_diff_key($deck, array_flip(array_column($hand, 'id'))));
    foreach ([true, false] as $previous) {
        $rating = SkatBidding::evaluate($hand, $previous);
        $mode = $rating['mode'];
        if ($mode === null || $mode === 'null') {
            continue;
        }
        $minimum = PHP_INT_MAX;
        foreach ($unknown as $j => $first) {
            foreach (array_slice($unknown, $j + 1) as $second) {
                $details = SkatSettlement::details(
                    [...$hand, $first, $second], $mode, $rating['hand'], $rating['announcement']
                );
                $minimum = min($minimum, $details['value']);
            }
        }
        if ($rating['limit'] > $minimum || ($previous && $rating['limit'] !== $minimum)) {
            throw new RuntimeException('Unbekannter Skat bei der Reizgrenze falsch berücksichtigt.');
        }
    }
}
echo "OK: Reizgrenzen mit unbekanntem Skat\n";
$passed = SkatAuction::run([0, 0, 0]);
if ($passed['declarer'] !== null || count($passed['log']) !== 3) {
    throw new RuntimeException('Einpassen nicht korrekt protokolliert.');
}
echo "OK: Drei Passmeldungen\n";

$runs = in_array('--quick', $argv ?? [], true) ? 10 : 100;
$played = 0;
for ($i = 0; $i < $runs; $i++) {
    $deal = SkatCards::deal();
    $limits = array_map(static fn(array $hand): int => SkatBidding::evaluate($hand)['limit'], $deal['hands']);
    $result = SkatAuction::run($limits, $i % 3);
    if ($result['declarer'] !== null) $played++;
    if ($result['declarer'] === null ? $result['bid'] !== 0 : $result['bid'] > $limits[$result['declarer']]) {
        throw new RuntimeException('Reizlimit verletzt.');
    }
}
echo "OK: $runs automatische Reizdurchläufe\n";

echo "Spiel zustande gekommen: $played / $runs\n";
