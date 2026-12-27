<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    19.12.2026
 * Letzte Bearbeitung:  27.12.2026
 * Version:             0.9.9.52
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

require_once __DIR__ . '/comparison.php';
require_once __DIR__ . '/elo.php';

final class SkatTraining
{
    public const DEFAULT_GAMES = SKAT_CONFIG['training']['default_games'];
    public const SIZES = SKAT_CONFIG['training']['games'];
    public const BATCH = SKAT_CONFIG['training']['batch'];
    public const MODES = ['series', 'compare', 'bidding', 'defence', 'discard'];

    public static function start(int $target, string $version, bool $compare = false): array
    {
        return self::startMode($target, $version, $compare ? 'compare' : 'series');
    }

    public static function startMode(int $target, string $version, string $mode): array
    {
        if (!in_array($mode, self::MODES, true)) {
            throw new InvalidArgumentException('Ungültiger Trainingsmodus.');
        }
        if (!in_array($target, self::SIZES, true)) {
            throw new InvalidArgumentException('Ungültige Serienlänge.');
        }
        $series = [
            'version' => $version,
            'comparison' => $mode === 'compare' ? SkatComparison::start() : null,
            'startedUtc' => gmdate('c'),
            'target' => $target,
            'played' => 0,
            'passed' => 0,
            'seconds' => 0.0,
        ];
        if ($mode === 'discard') {
            return $series + ['discard' => SkatDiscardComparison::start()];
        }
        if ($mode === 'defence') {
            return $series + ['defence' => SkatDefenceComparison::start()];
        }
        if ($mode === 'bidding') {
            return $series + ['bidding' => SkatBiddingComparison::start()];
        }
        $stats = ['solo' => 0, 'soloWins' => 0, 'defenceWins' => 0, 'score' => 0];
        return $series + [
            'elo' => [1000, 1000, 1000],
            'bots' => array_fill(0, 3, $stats),
            'contracts' => array_fill_keys(SkatRules::GAMES, 0),
        ];
    }

    // Im Reizvergleich zählt jede Reizung, sonst nur gewertete Spiele.
    public static function advance(array $series, ?callable $simulate = null): array
    {
        if ($series['played'] >= $series['target']) {
            return $series;
        }
        $simulate ??= [SkatBot::class, 'auctionGame'];
        $start = hrtime(true);
        for ($i = 0; $i < self::BATCH && $series['played'] < $series['target']; $i++) {
            if (isset($series['defence']) || isset($series['discard'])) {
                self::compareSuitGames($series);
            } elseif (isset($series['bidding'])) {
                self::compareBidding($series);
            } elseif ($series['comparison'] !== null) {
                self::compare($series);
            } else {
                $dealer = ($series['played'] + $series['passed'] + 2) % 3;
                $result = $simulate($dealer);
                if ($result['auction']['declarer'] === null) {
                    $series['passed']++;
                } else {
                    self::score($series, $result);
                }
            }
            // Kurze Anfragen halten die Sitzung auch auf langsameren Hosts bedienbar.
            if (hrtime(true) - $start >= SKAT_CONFIG['training']['budget_ms'] * 1000000) {
                break;
            }
        }
        $series['seconds'] += (hrtime(true) - $start) / 1e9;
        return $series;
    }

    // In neun Paaren kommt jede Kombination von Testplatz und Geber einmal vor.
    private static function positions(int $n): array
    {
        $seat = $n % 3;
        return [$seat, ($seat + intdiv($n, 3) + 2) % 3];
    }

    private static function compareBidding(array &$series): void
    {
        $stats = &$series['bidding'];
        [$seat, $dealer] = self::positions($stats['pairs']);
        $results = SkatBiddingComparison::pair($dealer, SkatCards::deal(), $seat);
        SkatBiddingComparison::record($stats, $seat, $results);
        $series['passed'] = array_sum($stats['passed']);
        $series['played'] += 2;
    }

    private static function compareSuitGames(array &$series): void
    {
        $discard = isset($series['discard']);
        $comparison = $discard ? SkatDiscardComparison::class : SkatDefenceComparison::class;
        $stats = &$series[$discard ? 'discard' : 'defence'];
        $dealer = ($stats['pairs'] + 2) % 3;
        // Für den bisherigen Gegenspielvergleich bleibt auch das Drücken unverändert.
        $prepared = SkatBot::prepareAuction($dealer, SkatCards::deal(), previousDiscard: !$discard);
        if ($prepared['mode'] === null) {
            $series['passed']++;
            return;
        }
        if (!$comparison::accepts($prepared)) {
            $stats['skipped']++;
            return;
        }
        $comparison::record($stats, $comparison::pair($prepared));
        $series['played'] += 2;
        if ($series['played'] === $series['target']) {
            SkatComparison::finish($stats);
        }
    }

    private static function compare(array &$series): void
    {
        $stats = &$series['comparison'];
        [$seat, $dealer] = self::positions($stats['pairs']);
        $prepared = SkatBot::prepareAuction($dealer, SkatCards::deal(), previousDiscard: true);
        $solo = $prepared['auction']['declarer'];
        if ($solo === null) {
            $series['passed']++;
            return;
        }
        [$a, $b] = SkatComparison::pair($prepared, $seat);
        $isSolo = $seat === $solo;
        SkatComparison::record($stats, $seat, $isSolo,
            $a['auction']['settlement']['won'] === $isSolo,
            $b['auction']['settlement']['won'] === $isSolo);
        self::score($series, $a);
        self::score($series, $b);
        if ($series['played'] === $series['target']) {
            SkatComparison::finish($stats);
        }
    }

    private static function score(array &$series, array $result): void
    {
        $auction = $result['auction'];
        $solo = $auction['declarer'];
        $settlement = $auction['settlement'];
        $won = $settlement['won'];
        $series['elo'] = SkatElo::calculate($series['elo'], $solo, $won);
        $series['played']++;
        $series['contracts'][$result['mode']]++;
        $series['bots'][$solo]['solo']++;
        $series['bots'][$solo]['score'] += $settlement['score'];
        if ($won) {
            $series['bots'][$solo]['soloWins']++;
        } else {
            foreach ([0, 1, 2] as $seat) {
                if ($seat !== $solo) {
                    $series['bots'][$seat]['defenceWins']++;
                }
            }
        }
    }
}
