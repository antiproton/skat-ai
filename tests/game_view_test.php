<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    20.12.2026
 * Letzte Bearbeitung:  01.01.2027
 * Version:             0.9.9.133
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../game_view.php';
require_once __DIR__ . '/../engine/bot.php';

function checkView(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

// Festes Blatt, immer die erste erlaubte Karte. Auch ein Sitz ohne Stich muss erscheinen.
$deck = SkatCards::createDeck();
$deal = ['hands' => array_chunk(array_slice($deck, 0, 30), 10), 'skat' => array_slice($deck, 30)];
$players = ['Bot 1', 'Bot 2', 'Bot 3'];
foreach (['de', 'en'] as $lang) {
    foreach (['H', 'grand', 'null'] as $seat => $mode) {
        $auction = [
            'declarer' => $seat, 'bid' => 144, 'hand' => true,
            'announcement' => $mode === 'grand' ? 'schneider' : 'none',
        ];
        $game = SkatBot::playAuction(
            ['dealer' => 2, 'deal' => $deal, 'auction' => $auction, 'mode' => $mode],
            static fn(SkatGame $game): string => $game->legalCards()[0]['id']
        );
        $state = $game['frames'][30];
        $score = $game['auction']['settlement'];
        $contract = skatContractLabel(['mode' => $mode] + $auction, $lang);
        ob_start();
        skatResultSummary($players, $state, $contract, $seat, $auction['bid'], $score);
        $html = ob_get_clean();
        checkView(str_contains($html, $contract) && str_contains($html, $players[$seat] . ' ★'), 'Spielart oder Alleinspieler');
        checkView(str_contains($html, 'class="result-score">' . sprintf('%+d', $score['score']) . '<'), 'Spielpunkte');
        checkView(str_contains($html, $lang === 'de' ? 'Stichprotokoll' : 'Trick log'), 'Sprache');
        checkView(substr_count($html, '<svg ') === 2 && substr_count($html, '<tr>') === 15, 'Skat und Stichprotokoll');
        checkView(str_contains($html, tr('Spitzen')) === ($mode !== 'null'), 'Null ohne Spitzen');
        checkView(str_contains($html, tr('Ansage erfüllt')) === ($mode === 'grand'), 'Zusatzansage');
        checkView(str_contains($html, tr('Abrechnungswert')) === ($score['chargedValue'] !== $score['gameValue']), 'Überreizung');
        $tricks = array_count_values(array_column($state['history'], 'winner'));
        foreach ($players as $p => $name) {
            $total = $state['points'][$p] + ($seat === $p ? SkatCards::countPoints($deal['skat']) : 0);
            $row = [$name . ($seat === $p ? ' ★' : ''), $tricks[$p] ?? 0, $state['points'][$p], $total];
            checkView(str_contains(preg_replace('/>\s+</', '><', $html), '<td>' . implode('</td><td>', $row) . '</td>'), 'Spielerzeile ' . $p);
        }
    }
    ob_start();
    skatResultSummary($players, null, '', null, 0, null);
    $passed = ob_get_clean();
    checkView(str_contains($passed, tr('Keine Spielpunkte.')) && !str_contains($passed, '<table'), 'Eingepasst');
    ob_start();
    skatResultSummary($players, $state, 'Null', null, null, null);
    $manual = ob_get_clean();
    checkView(!str_contains($manual, '★') && !str_contains($manual, 'result-score')
        && str_contains($manual, 'result-skat'), 'Simulation ohne Alleinspieler');
    echo "OK: Spielabrechnung, Skat, Stichprotokoll und Einpassen ($lang)\n";
}

// Die Startseite bietet vier Wege an und schützt einen bereits belegten Platz.
require_once __DIR__ . '/../training/access.php';
require_once __DIR__ . '/../online/offer.php';
$config = SKAT_CONFIG;
foreach (['de', 'en'] as $lang) {
    $pendingOffer = null;
    $_SESSION = ['online_csrf' => 'test'];
    ob_start();
    require __DIR__ . '/../home.php';
    $html = ob_get_clean();
    checkView(substr_count($html, 'class="presence-count"') === 1 && str_contains($html, 'data-active')
        && str_contains($html, 'class="waiting-open"') && str_contains($html, 'data-waiting'), 'Live-Anzeige');
    checkView(str_contains($html, 'href="online.php?bots=1&amp;lang=' . $lang . '"'), 'Zuschauertisch');
    checkView(str_contains($html, 'href="index.php?play=bot"') && str_contains($html, 'href="index.php?play=human"'), 'Lokale Tische');
    checkView(substr_count($html, 'class="mode offer-open"') === 3 && str_contains($html, 'data-humans="2"')
        && preg_match('/class="mode offer-open"\s+data-humans="1"/', $html)
        && str_contains($html, 'data-humans="3"'), 'Online-Varianten');
    checkView(str_contains($html, $lang === 'de' ? 'Spielmodus wählen' : 'Choose a game mode'), 'Sprache der Startseite');
    $_SESSION['online_table'] = 'test';
    ob_start();
    require __DIR__ . '/../home.php';
    $html = ob_get_clean();
    checkView(!str_contains($html, 'class="waiting-open"') && str_contains($html, 'data-waiting'), 'Eigener Tisch');
    checkView(!str_contains($html, 'class="mode offer-open"') && str_contains($html, 'href="online.php?lang=' . $lang . '"'), 'Tisch fortsetzen');
    checkView(!str_contains($html, 'online/watch.js'), 'Laufenden Tisch nur auf Wunsch öffnen');
    $_SESSION['online_waiting'] = 'test';
    foreach ([true, false] as $host) {
        $pendingOffer = ['id' => 'test', 'revision' => 2, 'host' => $host, 'names' => ['Anna', 'Ben'], 'humans' => 3];
        ob_start();
        require __DIR__ . '/../home.php';
        $html = ob_get_clean();
        checkView(substr_count($html, 'online/watch.js') === 1 && str_contains($html, 'data-table="test"'), 'Automatischer Wechsel zum eigenen Tisch');
        checkView(str_contains($html, 'id="pendingOffer"') && str_contains($html, '2/3'), 'Warten auf der Startseite');
        checkView(str_contains($html, $host ? 'value="withdraw"' : 'value="leave"'), 'Passende Aktion am offenen Tisch');
    }
}
