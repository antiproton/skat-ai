<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  01.01.2027
 * Version:             0.9.9.140
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../online/tables.php';
require_once __DIR__ . '/../game_view.php';

function onlineCheck(bool $ok): void
{
    if (!$ok) {
        throw new RuntimeException('Online-Test fehlgeschlagen.');
    }
}

// Alle Plätze zeigen während der Pause den Stich und danach nur neue Karten.
function checkOnlineTrick(array $r, int $humans, int $expectedCards, int $resultMs = 0): void
{
    $names = ['Anna', 'Ben', $humans === 3 ? 'Clara' : 'Bot'];
    $table = compact('names', 'humans');
    $lang = 'de';
    $t = static fn(string $de, string $en): string => $de;
    $escape = static fn(string $name): string => htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    for ($seat = 0; $seat < $humans; $seat++) {
        ob_start();
        require __DIR__ . '/../online/view.php';
        $html = ob_get_clean();
        onlineCheck(preg_match('~<template id="recallCards">(.*?)</template>~s', $html, $recall) === 1);
        // Auch beim Alleinspieler zeigt die Seitenleiste ausschließlich den letzten Stich.
        onlineCheck(substr_count($recall[1], '<svg') === 3);
        onlineCheck(!str_contains($recall[1], 'Gedrückter Skat'));
        foreach ($r['deal']['skat'] as $hidden) {
            onlineCheck(!str_contains($recall[1], 'aria-label="' . $hidden['id'] . '"'));
        }
        foreach ($last['plays'] as $played) {
            onlineCheck(str_contains($recall[1], 'aria-label="' . $played['card']['id'] . '"'));
        }
        $leader = $r['phase'] === 'play' && !$state['trick'] ? OnlineRound::turn($r) : null;
        onlineCheck(substr_count($html, 'class="seat-lead"') === (int) ($leader !== null));
        if ($leader !== null) {
            $message = $leader === $seat ? 'Du spielst aus' : $names[$leader] . ' spielt aus';
            onlineCheck(preg_match('~<div class="active lead">(.*?)</div>~s', $html, $active) === 1);
            onlineCheck(str_contains($active[1], '<strong>' . $names[$leader]));
            onlineCheck(str_contains($active[1], '<span class="seat-lead" role="status">' . $message . '</span>'));
            onlineCheck(substr_count($html, $message) === 1);
        }
        // Alle sehen dieselbe Ansage. Stern und Reizwert bleiben beim Alleinspieler.
        $winner = $names[$r['auction']['winner']];
        $announcement = $winner . ' spielt: <strong>' . skatContractLabel($r['contract'], $lang) . '</strong>';
        onlineCheck(substr_count($html, 'class="contract"') === 1);
        onlineCheck(preg_match('/<div class="contract">(.*?)<\/div>/s', $html, $panel) === 1);
        onlineCheck(str_contains($panel[1], $announcement));
        onlineCheck(substr_count($html, 'class="previous-trick"') === 1);
        onlineCheck(str_contains($panel[1], '<small class="previous-trick">Letzter Stich · ' . $names[$last['winner']] . ' +' . $last['points']));
        onlineCheck(strpos($html, 'class="contract"') > strpos($html, 'class="rivals"'));
        $profile = substr($html, 0, strpos($html, 'Reizwert ' . $r['auction']['bid']));
        $profile = substr($profile, strrpos($profile, 'class="seat-info"'));
        onlineCheck(str_contains($profile, $winner) && str_contains($profile, '★'));
        // Sitzreihenfolge und verdeckte Restkarten nach jedem Stich prüfen.
        preg_match_all('/<div class="rival-hand"[^>]*>(.*?)<\/div>/s', $html, $fans);
        onlineCheck(count($fans[1]) === 2);
        foreach ($fans[1] as $index => $fan) {
            $other = ($seat + $index + 1) % 3;
            $open = $r['contract']['announcement'] === 'ouvert' && $other === $r['auction']['winner'];
            $remaining = $open ? 0 : count($state['hands'][$other]);
            onlineCheck(substr_count($fan, '#back"') === $remaining && substr_count($fan, '<svg') === $remaining);
        }
        onlineCheck(preg_match('~<div class="trick"[^>]*>((?:\s*<div>.*?</div>)*\s*)</div>~s', $html, $trick) === 1);
        onlineCheck(substr_count($trick[1], '<svg') === $expectedCards);
    }
}

// Alle menschlichen Plätze sehen denselben kompakten Stand, auch am reinen Menschentisch.
function checkOnlineStandings(array $r, int $humans): void
{
    $names = ['Anna', 'Ben', $humans === 3 ? 'Clara' : 'Bot'];
    $series = $r['series'];
    $progress = $series['number'] . ' / ' . $series['limit'];
    $isFinal = $series['number'] === $series['limit'];
    $resultMs = 0;
    $leaveButton = static function (bool $resign) use ($isFinal): void {
        onlineCheck($isFinal && !$resign);
    };
    foreach (['de', 'en'] as $lang) {
        $t = static fn(string $de, string $en): string => $lang === 'de' ? $de : $en;
        for ($seat = 0; $seat < $humans; $seat++) {
            ob_start();
            require __DIR__ . '/../online/view.php';
            $html = ob_get_clean();
            onlineCheck(str_contains($html, 'class="next-round"') === !$isFinal);
            onlineCheck(!str_contains($html, '<details') && !str_contains($html, 'result-data'));
            if (!$isFinal) {
                onlineCheck(str_contains($html, $t('Nächstes Spiel in', 'Next game in')));
                onlineCheck(substr_count($html, 'data-start-ms=') === 1);
                onlineCheck(!str_contains($html, '<table') && !str_contains($html, $progress));
                onlineCheck(substr_count($html, 'class="round-outcome"') === 1 && !str_contains($html, '<button'));
                $entry = $series['games'][$series['number']];
                if ($entry['solo'] === null) {
                    onlineCheck(str_contains($html, $t('Eingepasst · 0 Punkte', 'All passed · 0 points')));
                } else {
                    $outcome = $entry['result'];
                    onlineCheck(str_contains($html, $names[$entry['solo']] . ' · ' . skatContractLabel($entry['contract'], $lang)));
                    onlineCheck(str_contains($html, $outcome['won'] ? $t('gewonnen', 'won') : $t('verloren', 'lost')));
                    onlineCheck(str_contains($html, sprintf('%+d', $outcome['score']) . $t(' Punkte', ' points')));
                    onlineCheck(str_contains($html, $entry['contract']['mode'] === 'null'
                        ? $t('Stiche', 'Tricks') . ' · ' . (array_count_values(array_column($entry['history'], 'winner'))[$entry['solo']] ?? 0)
                        : $outcome['eyes'] . ' : ' . $outcome['opponentEyes']));
                }
                continue;
            }
            onlineCheck(str_contains($html, $t('Endstand', 'Final scores')));
            foreach ($series['scores'] as $index => $points) {
                onlineCheck(str_contains($html, "<td>{$names[$index]}</td><td>{$points}</td>"));
            }
            onlineCheck(!str_contains($html, 'round-outcome') && !str_contains($html, $progress));
            onlineCheck(str_contains($html, 'value="rematch"') === !isset($r['rematch'][$seat]));
        }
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

function restFixture(): array
{
    $r = OnlineRound::start(2, 3);
    $r['auction'] = array_replace($r['auction'], ['winner' => 0, 'bid' => 18, 'done' => true]);
    $r['phase'] = 'play';
    $r['contract'] = ['mode' => 'grand', 'announcement' => 'none', 'hand' => false];
    $r['series'] = ['number' => 1, 'limit' => 3, 'scores' => [0, 0, 0]];
    return $r;
}

function checkRevealedHand(array $r): void
{
    $lang = 'de';
    $t = static fn(string $de, string $en): string => $de;
    $escape = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $names = ['Anna', 'Ben', 'Clara'];
    $table = ['humans' => 3, 'names' => $names];
    $series = $r['series'];
    $resultMs = 0;
    foreach ([0, 2] as $seat) {
        ob_start();
        require __DIR__ . '/../online/view.php';
        $html = ob_get_clean();
        foreach ($state['hands'] as $owner => $cards) {
            foreach ($cards as $card) {
                $visible = str_contains($html, 'aria-label="' . $card['id'] . '"');
                onlineCheck($visible === ($owner === $seat || $owner === 1));
            }
        }
        foreach ($state['skat'] as $card) {
            onlineCheck(!str_contains($html, 'aria-label="' . $card['id'] . '"'));
        }
    }
}

function checkRestActions(): void
{
    $r = restFixture();
    onlineReject(OnlineRound::start(2, 3), 0, 'botStep');
    onlineReject(OnlineRound::start(1, 1), 0, 'botStep');
    onlineReject(OnlineRound::start(2, 3), 0, 'giftRest');
    onlineReject(OnlineRound::start(2, 3), 0, 'revealHand');
    foreach ([1, 2] as $humans) {
        $bot = $r;
        $bot['bot'] = $humans;
        $bot['auction']['winner'] = 1;
        OnlineRound::act($bot, 0, 'giftRest', []);
        $entry = $bot['series']['games'][1];
        onlineCheck($entry['result']['eyes'] === 120 && $entry['result']['schwarz']);
        onlineCheck($entry['gift']['tricks'] === 10 && !$entry['history']);
    }
    $null = $r;
    $null['contract']['mode'] = 'null';
    OnlineRound::act($null, 0, 'giftRest', []);
    onlineCheck($null['series']['games'][1]['result']['won']);
    OnlineRound::act($r, 1, 'revealHand', []);
    onlineReject($r, 1, 'revealHand');
    for ($i = 0; $i < 5; $i++) {
        $game = OnlineRound::game($r);
        OnlineRound::act($r, $game->turn(), 'play', ['card' => $game->legalCards()[0]['id']]);
    }
    $state = OnlineRound::game($r)->state();
    checkRevealedHand($r);
    $before = $r;
    OnlineRound::act($r, 1, 'giftRest', []);
    onlineCheck(OnlineRound::turn($r) === null && !OnlineRound::advance($r, microtime(true)));
    onlineReject($r, 0, 'acceptRest');
    onlineReject($r, 1, 'acceptRest');
    onlineReject($r, 2, 'cancelRest');
    onlineReject($r, $state['turn'], 'play', ['card' => OnlineRound::game($r)->legalCards()[0]['id']]);
    OnlineRound::act($r, 2, 'rejectRest', []);
    onlineCheck($r === $before);
    OnlineRound::act($r, 1, 'giftRest', []);
    OnlineRound::act($r, 1, 'cancelRest', []);
    onlineCheck($r === $before);
    OnlineRound::act($r, 1, 'giftRest', []);
    OnlineRound::act($r, 2, 'acceptRest', []);
    onlineReject($r, 2, 'acceptRest');
    onlineReject($r, 0, 'giftRest');
    $entry = $r['series']['games'][1];
    onlineCheck($entry['gift']['tricks'] === 9 && count($entry['history']) === 1);
    onlineCheck($entry['result']['eyes'] === 120 - $state['points'][1] - $state['points'][2]);
    onlineCheck($r['series']['scores'][0] === $entry['result']['score']);
    OnlineRound::act($before, 0, 'giftRest', []);
    onlineCheck($before['series']['games'][1]['result']['eyes'] === $state['points'][0] + SkatCards::countPoints($state['skat']));
    OnlineRound::advance($r, 100.0);
    OnlineRound::advance($r, $r['nextAt']);
    onlineCheck(!isset($r['gift']) && !isset($r['revealed']) && $r['series']['number'] === 2);
}
checkRestActions();

$online = SKAT_CONFIG['online'];
$r = OnlineRound::start(2, 3);
onlineReject($r, 0, 'resignSeries');
onlineReject($r, 0, 'bid');
onlineReject($r, 1, 'play');
foreach ([1, 2, 0] as $seat) {
    OnlineRound::act($r, $seat, 'pass', []);
}
onlineCheck($r['phase'] === 'end' && $r['auction']['winner'] === null);
onlineReject($r, 0, 'ready');
$next = 100.0 + $online['standings_s'];
onlineCheck(OnlineRound::advance($r, 100.0) && $r['nextAt'] === $next);
onlineCheck(!OnlineRound::advance($r, $next - 0.01));
onlineCheck(OnlineRound::advance($r, $next));
onlineCheck($r['auction']['dealer'] === 0 && $r['phase'] === 'auction');

foreach ([1, 2, 3] as $humans) {
    for ($i = 0; $i < 60; $i++) {
        if (in_array($i, [0, 3, 9, 21], true)) {
            $length = [0 => 3, 3 => 6, 9 => 12, 21 => 36][$i];
            $scores = [0, 0, 0];
            $r = OnlineRound::start(2, $humans);
            $r['series'] = ['number' => 1, 'limit' => $length, 'scores' => $scores];
        } elseif ($i >= 57) {
            $r = OnlineRound::start($i % 3, $humans);
        }
        if (isset($r['series'])) {
            onlineCheck($r['auction']['dealer'] === ($i + 2) % 3);
            onlineCheck($r['series']['scores'] === $scores);
        }
        for ($step = 0; $step < 180 && $r['phase'] !== 'end'; $step++) {
            $seat = OnlineRound::turn($r);
            onlineCheck($seat !== null);
            $post = [];
            if ($seat >= $humans) {
                onlineCheck($humans === 1);
                $seat = 0;
                $action = 'botStep';
            } else switch ($r['phase']) {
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
            if ($humans === 1) onlineCheck($moves - $before <= 1);
            if ($r['phase'] === 'play' && intdiv($moves, 3) > intdiv($before, 3)) {
                $game = OnlineRound::game($r);
                $botLeads = $game->turn() >= $humans;
                onlineCheck($moves % 3 === 0 && OnlineRound::turn($r) === ($botLeads ? null : $game->turn()));
                checkOnlineTrick($r, $humans, 3);
                $until = $r[$botLeads ? 'trickUntil' : 'displayUntil'];
                onlineCheck($until >= $start + $online['trick_s'] && $until <= microtime(true) + $online['trick_s']);
                onlineCheck(!OnlineRound::advance($r, $until - 0.001));
                $card = array_values($game->legalCards())[0]['id'];
                if ($botLeads) {
                    onlineReject($r, $game->turn(), 'play', ['card' => $card]);
                    onlineCheck(OnlineRound::advance($r, $until));
                    onlineCheck(!OnlineRound::advance($r, $until));
                    $played = count($r['moves']) - $moves;
                    onlineCheck($humans === 1 ? $played === 0 : $played === 1);
                    checkOnlineTrick($r, $humans, $played);
                } else {
                    $expired = $r;
                    $expired['displayUntil'] = microtime(true) - 1;
                    onlineCheck(!OnlineRound::advance($expired, $until));
                    checkOnlineTrick($expired, $humans, 0);
                    $early = $r;
                    OnlineRound::act($early, $game->turn(), 'play', ['card' => $card]);
                    onlineCheck(!isset($early['displayUntil']) || count($early['moves']) === $moves + 3);
                    checkOnlineTrick($early, $humans, count($early['moves']) - $moves, $early['phase'] === 'end' ? 1000 : 0);
                }
            }
        }
        onlineCheck($r['phase'] === 'end');
        if ($r['auction']['winner'] !== null) {
            checkOnlineTrick($r, $humans, 3, 1000);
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
            onlineCheck(count($r['series']['games']) === $number);
            $record = $r['series']['games'][$number];
            $legacy = $r;
            unset($legacy['series']['games'][$number]);
            onlineCheck(OnlineRound::advance($legacy, 100.0));
            onlineCheck($legacy['series'] === $r['series']);
            onlineCheck($record['scores'] === $scores && $record['solo'] === $r['auction']['winner']);
            onlineCheck($record['log'] === $r['auction']['log']);
            if ($record['solo'] !== null) {
                onlineCheck($record['result'] === OnlineRound::settlement($r, $state));
                onlineCheck(count($record['history']) === 10 && $record['skat'] === $state['skat']);
            } else {
                onlineCheck(!isset($record['skat']) && !isset($record['result']));
            }
            if (in_array($i, [2, 8, 20, 56], true)) {
                onlineCheck($number === $length && !OnlineRound::advance($r, 200.0) && !isset($r['nextAt']));
                checkOnlineStandings($r, $humans);
                $again = $r;
                $nextLength = $length === 36 ? 3 : 36;
                onlineReject($again, 0, 'rematch', ['nextGames' => '37']);
                onlineReject($again, $humans, 'rematch');
                for ($player = 0; $player < $humans; $player++) {
                    if ($player > 0) {
                        onlineReject($again, $player, 'rematch', ['nextGames' => (string) $length]);
                    }
                    OnlineRound::act($again, $player, 'rematch', ['nextGames' => (string) $nextLength]);
                    onlineReject($again, $player, 'rematch');
                    if ($player + 1 < $humans) {
                        onlineCheck($again['series'] === $r['series'] && $again['phase'] === 'end');
                        checkOnlineStandings($again, $humans);
                    }
                }
                onlineCheck($again['phase'] === 'auction' && !isset($again['rematch']));
                onlineCheck(empty($again['series']['games']));
                onlineCheck($again['series']['number'] === 1 && $again['series']['limit'] === $nextLength);
                onlineCheck($again['series']['scores'] === [0, 0, 0] && $again['bot'] === $r['bot']);
                onlineCheck($again['series']['previous'] === [$r['series']]);
                onlineCheck(OnlineRound::totals($again['series']) === $scores);
                onlineReject($r, 0, 'ready');
                onlineReject($r, 0, 'resignSeries');
            } else {
                $r['resultAt'] = 100.0 + $online['last_trick_s'];
                $next = $r['resultAt'] + $online['standings_s'];
                onlineCheck(OnlineRound::advance($r, 100.0) && $r['nextAt'] === $next);
                checkOnlineStandings($r, $humans);
                onlineReject($r, 0, 'rematch');
                onlineCheck(!OnlineRound::advance($r, $next - 0.001));
                onlineCheck(OnlineRound::advance($r, $next));
                onlineCheck(!OnlineRound::advance($r, $next) && !isset($r['nextAt']));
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
onlineCheck(OnlineTables::warningSeconds($online['warn_s'] - 1) === 0);
onlineCheck(OnlineTables::warningSeconds($online['warn_s']) === $online['close_s'] - $online['warn_s']);
onlineCheck(OnlineTables::warningSeconds($online['close_s'] - 1) === 1);
onlineCheck(OnlineTables::warningSeconds($online['close_s']) === 0);
echo "OK: Online-Spiel mit einem, zwei oder drei Menschen, Zugrechte, Einpassen, Rundenwechsel und Ergebnis an jedem Platz.\n";

// Eigener Testordner ohne Zugriff auf laufende Online-Partien.
$roomDir = sys_get_temp_dir() . '/skat-offers-' . bin2hex(random_bytes(8));
if (!mkdir($roomDir, 0700)) {
    throw new RuntimeException('Testordner fehlt.');
}
try {
    $update = new ReflectionMethod(OnlineTables::class, 'update');
    if (PHP_VERSION_ID < 80100) $update->setAccessible(true);
    $offer = static function (string $name, int $humans, int $games) use ($roomDir, $update): array {
        $_SESSION = [];
        return $update->invoke(null, $roomDir, [
            'action' => 'create', 'name' => $name, 'humans' => (string) $humans, 'games' => (string) $games,
        ])['table'];
    };
    $solo = $offer('Ralf', 1, 36);
    onlineCheck(isset($solo['startAt']) && $solo['games'] === 36 && $solo['humans'] === 1);
    onlineCheck($offer('Ralf', 1, 36)['id'] !== $solo['id']);
    $a = $offer('Anna', 2, 3);
    $b = $offer('Ben', 3, 3);
    $c = $offer('Clara', 2, 6);
    onlineCheck(count(array_unique([$a['id'], $b['id'], $c['id']])) === 3);
    try {
        $offer('ANNA', 2, 3);
        onlineCheck(false);
    } catch (InvalidArgumentException $e) {
        onlineCheck($e->getMessage() === 'duplicate');
    }
    $pair = $offer('David', 2, 3);
    onlineCheck($pair['id'] === $a['id'] && isset($pair['startAt']) && $pair['names'] === ['Anna', 'David']);
    onlineCheck($offer('Eva', 2, 3)['id'] !== $a['id']);
    $two = $offer('Finn', 3, 3);
    onlineCheck($two['id'] === $b['id'] && !isset($two['startAt']));
    $three = $offer('Gina', 3, 3);
    onlineCheck($three['id'] === $b['id'] && isset($three['startAt']) && count($three['keys']) === 3);
    $c['seen'][0] = time() - SKAT_CONFIG['online']['hide_offer_s'];
    file_put_contents($roomDir . '/' . $c['id'] . '.json', json_encode($c, JSON_THROW_ON_ERROR));
    onlineCheck($offer('Hans', 2, 6)['id'] !== $c['id']);
    echo "OK: Automatische Tischwahl und direkter Start gegen zwei Bots\n";
} finally {
    foreach (glob($roomDir . '/*.json') as $file) unlink($file);
    rmdir($roomDir);
}
