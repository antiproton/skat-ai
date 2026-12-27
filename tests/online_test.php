<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  27.12.2026
 * Version:             0.9.9.43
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
foreach ([2, 0, 1] as $seat) {
    OnlineRound::act($r, $seat, 'ready', []);
}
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
            OnlineRound::act($r, $seat, $action, $post);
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
                onlineCheck($number === $length);
                onlineReject($r, 0, 'ready');
                onlineReject($r, 0, 'resignSeries');
            } else {
                for ($player = 0; $player < $humans; $player++) {
                    onlineCheck($r['series']['number'] === $number);
                    OnlineRound::act($r, $player, 'ready', []);
                }
                onlineCheck($r['series']['number'] === $number + 1);
            }
        }
    }
}
foreach ([2, 3] as $humans) {
    $r = OnlineRound::start(2, $humans);
    $r['series'] = ['number' => 2, 'limit' => 3, 'scores' => [24, -36, 0]];
    onlineReject($r, $humans, 'resignSeries');
    OnlineRound::act($r, 0, 'resignSeries', []);
    onlineCheck($r['phase'] === 'end' && $r['seriesResignedBy'] === 0 && $r['series']['scores'] === [24, -36, 0]);
    onlineReject($r, 1, 'ready');
    onlineReject($r, 1, 'resignSeries');
    onlineReject($r, 1, 'resignGame');
}
// Auch außerhalb des eigenen Zuges und vor der Spielansage ohne Punkte beenden.
foreach ([2, 3] as $humans) {
    $r = OnlineRound::start(2, $humans);
    $r['series'] = ['number' => 2, 'limit' => 3, 'scores' => [24, -36, 0]];
    onlineReject($r, $humans, 'resignGame');
    OnlineRound::act($r, 0, 'resignGame', []);
    onlineCheck($r['phase'] === 'end' && $r['gameResignedBy'] === 0);
    onlineReject($r, 1, 'resignGame');
    for ($i = 0; $i < $humans; $i++) {
        OnlineRound::act($r, $i, 'ready', []);
    }
    onlineCheck(!isset($r['gameResignedBy']) && $r['series']['number'] === 3);
    OnlineRound::act($r, 1, 'resignGame', []);
    onlineCheck($r['series']['scores'] === [24, -36, 0]);
    onlineReject($r, 0, 'ready');
    onlineReject($r, 0, 'resignSeries');
}
$r = OnlineRound::start(2, 3);
$r['series'] = ['number' => 1, 'limit' => 3, 'scores' => [0, 0, 0]];
foreach ([[1, 'bid'], [0, 'hold'], [1, 'pass'], [2, 'pass'], [0, 'hand'], [0, 'declare']] as [$seat, $action]) {
    OnlineRound::act($r, $seat, $action, ['mode' => 'null']);
    $copy = $r;
    OnlineRound::act($copy, 2, 'resignGame', []);
    onlineCheck($copy['phase'] === 'end' && $copy['series']['scores'] === [0, 0, 0]);
}
OnlineRound::act($r, 0, 'play', ['card' => array_values(OnlineRound::game($r)->legalCards())[0]['id']]);
OnlineRound::act($r, 2, 'resignGame', []);
onlineCheck($r['phase'] === 'end' && $r['series']['scores'] === [0, 0, 0]);
OnlineRound::act($r, 1, 'resignSeries', []);
onlineReject($r, 0, 'ready');
onlineCheck(OnlineTables::warningSeconds(119) === 0);
onlineCheck(OnlineTables::warningSeconds(120) === 180);
onlineCheck(OnlineTables::warningSeconds(299) === 1);
onlineCheck(OnlineTables::warningSeconds(300) === 0);
echo "OK: Online-Spiel mit zwei und drei Menschen, Zugrechte, Einpassen und nächste Runde.\n";
