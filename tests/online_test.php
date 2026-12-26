<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  26.12.2026
 * Version:             0.9.9.27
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
        $r = OnlineRound::start($i % 3, $humans);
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
        }
    }
}
onlineCheck(OnlineTables::warningSeconds(119) === 0);
onlineCheck(OnlineTables::warningSeconds(120) === 180);
onlineCheck(OnlineTables::warningSeconds(299) === 1);
onlineCheck(OnlineTables::warningSeconds(300) === 0);
echo "OK: Online-Spiel mit zwei und drei Menschen, Zugrechte, Einpassen und nächste Runde.\n";
