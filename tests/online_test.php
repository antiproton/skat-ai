<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  27.12.2026
 * Version:             0.9.9.50
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../online/tables.php';

function onlineCheck(bool $ok): void
{
    if (!$ok) {
        throw new RuntimeException('Online-Test fehlgeschlagen.');
    }
}

function onlineReject(array $r, int $seat, string $action, array $post = []): void
{
    try {
        OnlineRound::act($r, $seat, $action, $post);
    } catch (InvalidArgumentException $expected) {
        return;
    }
    throw new RuntimeException('Ungültige Aktion angenommen.');
}

$r = OnlineRound::start(2, 3);
onlineReject($r, 0, 'resignSeries');
onlineReject($r, 0, 'bid');
onlineReject($r, 1, 'play');
foreach ([1, 2, 0] as $seat) {
    OnlineRound::act($r, $seat, 'pass', []);
}
onlineCheck($r['phase'] === 'end' && $r['auction']['winner'] === null);
onlineReject($r, 0, 'ready');
onlineCheck(OnlineRound::advance($r, 100.0) && $r['nextAt'] === 104.0);
onlineCheck(!OnlineRound::advance($r, 103.99));
onlineCheck(OnlineRound::advance($r, 104.0));
onlineCheck($r['auction']['dealer'] === 0 && $r['phase'] === 'auction');

foreach ([2, 3] as $humans) {
    for ($i = 0; $i < 36; $i++) {
        if (in_array($i, [0, 3, 9], true)) {
            $length = [0 => 3, 3 => 6, 9 => 12][$i];
            $scores = [0, 0, 0];
            $r = OnlineRound::start(2, $humans);
            $r['series'] = ['number' => 1, 'limit' => $length, 'scores' => $scores];
        } elseif ($i >= 21) {
            $r = OnlineRound::start($i % 3, $humans);
        }
        if (isset($r['series'])) {
            onlineCheck($r['auction']['dealer'] === ($i + 2) % 3);
            onlineCheck($r['series']['scores'] === $scores);
        }
        for ($step = 0; $step < 180 && $r['phase'] !== 'end'; $step++) {
            $seat = OnlineRound::turn($r);
            onlineCheck($seat !== null && $seat < $humans);
            $post = [];
            switch ($r['phase']) {
                case 'auction':
                    $actions = HumanAuction::actions($r['auction']);
                    $action = $seat === $i % $humans && $i % 5 !== 0 ? $actions[0] : 'pass';
                    break;
                case 'choice':
                    $action = $i % 2 === 0 ? 'hand' : 'pickup';
                    break;
                case 'discard':
                    $action = 'discard';
                    $cards = array_column($r['deal']['hands'][$seat], 'id');
                    onlineReject($r, $seat, $action, ['cards' => [$cards[0], $cards[0]]]);
                    $post['cards'] = array_slice($cards, 0, 2);
                    break;
                case 'declare':
                    $action = 'declare';
                    onlineReject($r, $seat, $action, ['mode' => 'invalid']);
                    $allowed = array_keys(array_filter(
                        SkatContract::choices($r['contract']['hand'], $r['auction']['bid']),
                        static fn($c) => $c['allowed']
                    ));
                    $post['mode'] = $allowed[$i % count($allowed)];
                    break;
                default:
                    $action = 'play';
                    onlineReject($r, $seat, $action, ['card' => 'invalid']);
                    $post['card'] = OnlineRound::game($r)->legalCards();
                    $post['card'] = array_values($post['card'])[0]['id'];
            }
            $before = count($r['moves']);
            $start = microtime(true);
            OnlineRound::act($r, $seat, $action, $post);
            $moves = count($r['moves']);
            if ($r['phase'] === 'play' && intdiv($moves, 3) > intdiv($before, 3)) {
                onlineCheck($moves % 3 === 0 && OnlineRound::turn($r) === null);
                $until = $r['trickUntil'];
                onlineCheck($until >= $start + 3 && $until <= microtime(true) + 3);
                onlineCheck(!OnlineRound::advance($r, $until - 0.001));
                $game = OnlineRound::game($r);
                $card = array_values($game->legalCards())[0]['id'];
                onlineReject($r, $game->turn(), 'play', ['card' => $card]);
                onlineCheck(OnlineRound::advance($r, $until));
                onlineCheck(!OnlineRound::advance($r, $until));
                onlineCheck(count($r['moves']) === $moves + (int) ($game->turn() === $r['bot']));
            }
        }
        onlineCheck($r['phase'] === 'end');
        if ($r['auction']['winner'] !== null) {
            $state = OnlineRound::game($r)->state();
            onlineCheck(count($r['moves']) === 30 && count($state['history']) === 10
                && array_sum($state['points']) + SkatCards::countPoints($state['skat']) === 120);
            if (isset($r['series'])) {
                $scores[$r['auction']['winner']] += OnlineRound::settlement($r, $state)['score'];
            }
        }
        if (isset($r['series'])) {
            onlineCheck($r['series']['scores'] === $scores);
            $number = $r['series']['number'];
            if (in_array($i, [2, 8, 20], true)) {
                onlineCheck($number === $length && !OnlineRound::advance($r, 200.0) && !isset($r['nextAt']));
                onlineReject($r, 0, 'ready');
                onlineReject($r, 0, 'resignSeries');
            } else {
                $r['resultAt'] = 103.0;
                onlineCheck(OnlineRound::advance($r, 100.0) && $r['nextAt'] === 107.0);
                onlineCheck(!OnlineRound::advance($r, 106.999));
                onlineCheck(OnlineRound::advance($r, 107.0));
                onlineCheck(!OnlineRound::advance($r, 107.0) && !isset($r['nextAt']));
                onlineCheck($r['series']['number'] === $number + 1);
            }
        }
    }
}
// Alte Einzelaufgaben dürfen weder das Reizen noch ein laufendes Spiel beenden.
foreach ([2, 3] as $humans) {
    $r = OnlineRound::start(2, $humans);
    $r['series'] = ['number' => 2, 'limit' => 3, 'scores' => [24, -36, 0]];
    onlineReject($r, OnlineRound::turn($r), 'resignGame');
    onlineReject($r, 0, 'resignSeries');
}
$r = OnlineRound::start(2, 3);
foreach ([[1, 'bid'], [0, 'hold'], [1, 'pass'], [2, 'pass'], [0, 'hand'], [0, 'declare']] as [$seat, $action]) {
    OnlineRound::act($r, $seat, $action, ['mode' => 'null']);
    onlineReject($r, OnlineRound::turn($r), 'resignGame');
}
onlineCheck(OnlineTables::warningSeconds(119) === 0);
onlineCheck(OnlineTables::warningSeconds(120) === 180);
onlineCheck(OnlineTables::warningSeconds(299) === 1);
onlineCheck(OnlineTables::warningSeconds(300) === 0);
echo "OK: Online-Spiel mit zwei und drei Menschen, Zugrechte, Einpassen und nächste Runde.\n";
