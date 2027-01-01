<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    01.01.2027
 * Letzte Bearbeitung:  01.01.2027
 * Version:             0.9.9.133
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/round.php';
require_once __DIR__ . '/../engine/bot_protocol.php';
require_once __DIR__ . '/../storage/games.php';
require_once __DIR__ . '/../storage/ratings.php';

// Die Wiedergabe belegt keinen menschlichen Sitz und verändert keinen anderen Tisch.
final class BotSeries
{
    private static function deal(array &$table, int $dealer, array $series): void
    {
        $game = ['mode' => 'auto', 'dealer' => $dealer, 'program_version' => SKAT_CONFIG['version'],
            'result' => SkatBot::auctionGame($dealer)];
        $plan = skatBotProtocol($game, bin2hex(random_bytes(12)), SKAT_CONFIG['version']);
        $table['plan'] = $plan;
        $table['round'] = [
            'spectator' => true, 'bot' => 0, 'series' => $series,
            'ratings' => skatRatingSnapshot($plan['gameId'], 'spectator'),
            'phase' => 'auction', 'deal' => $plan['originalDeal'], 'moves' => [],
            'auction' => HumanAuction::start($dealer), 'contract' => ['hand' => false],
        ];
    }

    private static function start(string $limit, int $dealer = 2): array
    {
        if (!in_array($limit, array_map('strval', SKAT_CONFIG['online']['games']), true)) {
            throw new InvalidArgumentException();
        }
        $table = ['id' => bin2hex(random_bytes(12)), 'revision' => 1,
            'names' => ['Bot 1', 'Bot 2', 'Bot 3'], 'humans' => 0];
        self::deal($table, $dealer, ['number' => 1, 'limit' => (int) $limit, 'scores' => [0,0,0]]);
        return $table;
    }

    private static function step(array &$table): void
    {
        $r = &$table['round'];
        $a = &$r['auction'];
        $series = &$r['series'];
        $plan = $table['plan'];
        if ($r['phase'] === 'end') {
            if (($r['resultAt'] ?? 0) > microtime(true) || $series['number'] >= $series['limit']) return;
            if (($r['nextAt'] ?? 0) > microtime(true)) return;
            $series['number']++;
            self::deal($table, ($a['dealer'] + 1) % 3, $series);
            return;
        }
        if ($r['phase'] === 'auction') {
            $log = $plan['auction']['log'];
            $a['log'][] = $log[count($a['log'])];
            $next = $log[count($a['log'])] ?? null;
            if ($next) {
                $a['challenger'] = $next['player'];
                return;
            }
            $a['done'] = true;
            $a['winner'] = $plan['auction']['declarer'];
            $a['bid'] = $plan['auction']['bid'];
            if ($a['winner'] !== null) {
                $r['contract']['hand'] = $plan['contract']['hand'];
                $r['phase'] = $r['contract']['hand'] ? 'declare' : 'choice';
                return;
            }
        } elseif ($r['phase'] === 'choice') {
            $r['deal'] = $plan['dealAtPlayStart'];
            $r['phase'] = 'declare';
            return;
        } elseif ($r['phase'] === 'declare') {
            $r['contract'] = $plan['contract'];
            $r['phase'] = 'play';
            return;
        } else {
            $r['moves'][] = $plan['moves'][count($r['moves'])];
            if (count($r['moves']) < 30) return;
            $r['resultAt'] = microtime(true) + SKAT_CONFIG['online']['last_trick_s'];
        }
        $r['phase'] = 'end';
        $entry = ['dealer' => $a['dealer'], 'solo' => $a['winner'], 'bid' => $a['bid'], 'log' => $a['log']];
        if ($a['winner'] !== null) {
            $series['scores'][$a['winner']] += $plan['settlement']['score'];
            $entry += ['contract' => $plan['contract'], 'result' => $plan['settlement'],
                'points' => $plan['points'], 'skat' => $r['deal']['skat'], 'history' => $plan['tricks']];
        }
        $entry['scores'] = $series['scores'];
        $series['games'][$series['number']] = $entry;
        $r['saveStatus'] = skatSaveGame('bot', $plan['gameId'], static fn() => $plan);
        if ($series['number'] < $series['limit']) {
            $r['nextAt'] = ($r['resultAt'] ?? microtime(true)) + SKAT_CONFIG['online']['standings_s'];
        }
    }

    public static function request(?array $table, array $post): ?array
    {
        if (!$post) return $table;
        $action = $post['action'] ?? '';
        if (!$table) {
            if ($action !== 'startBots' || !is_string($post['games'] ?? null)) throw new InvalidArgumentException();
            return self::start($post['games']);
        }
        if (($post['id'] ?? '') !== $table['id']) throw new InvalidArgumentException();
        if ($action === 'leave' || $action === 'resignSeries') return null;
        if (($post['revision'] ?? '') !== (string) $table['revision']) return $table;
        if ($action === 'rematch' && is_string($post['nextGames'] ?? null)) {
            $r = $table['round'];
            if ($r['phase'] !== 'end' || $r['series']['number'] !== $r['series']['limit']
                || ($r['resultAt'] ?? 0) > microtime(true)) throw new InvalidArgumentException();
            $next = self::start($post['nextGames'], ($r['auction']['dealer'] + 1) % 3);
            $previous = $r['series']['previous'] ?? [];
            unset($r['series']['previous']);
            $previous[] = $r['series'];
            $next['round']['series']['previous'] = $previous;
            return $next;
        }
        if ($action !== 'tick') throw new InvalidArgumentException();
        self::step($table);
        $table['revision']++;
        return $table;
    }
}
