<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    19.12.2026
 * Letzte Bearbeitung:  19.12.2026
 * Version:             0.9.9.9
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);

require_once __DIR__ . '/comparison.php';
require_once __DIR__ . '/elo.php';

final class SkatTraining
{
    public const DEFAULT_GAMES = 20000;
    public const SIZES = [100, 1000, 10000, self::DEFAULT_GAMES, 50000];
    public const BATCH = 50;

    public static function start(int $target, string $version, bool $compare = false): array
    {
        if (!in_array($target, self::SIZES, true)) {
            throw new InvalidArgumentException('Ungültige Serienlänge.');
        }
        $stats = ['solo' => 0, 'soloWins' => 0, 'defenceWins' => 0, 'score' => 0];
        return [
            'version' => $version,
            'comparison' => $compare ? SkatComparison::start() : null,
            'startedUtc' => gmdate('c'),
            'target' => $target,
            'played' => 0,
            'passed' => 0,
            'seconds' => 0.0,
            'elo' => [1000, 1000, 1000],
            'bots' => array_fill(0, 3, $stats),
            'contracts' => array_fill_keys(SkatRules::GAMES, 0),
        ];
    }

    // Auch nach Einpassen wechselt der Geber. Nur gewertete Spiele zählen zum Ziel.
    public static function advance(array $series, ?callable $simulate = null): array
    {
        if ($series['played'] >= $series['target']) {
            return $series;
        }
        $simulate ??= [SkatBot::class, 'auctionGame'];
        $start = hrtime(true);
        for ($i = 0; $i < self::BATCH && $series['played'] < $series['target']; $i++) {
            $dealer = ($series['played'] + $series['passed'] + 2) % 3;
            if ($series['comparison'] !== null) {
                self::compare($series);
            } else {
                $result = $simulate($dealer);
                if ($result['auction']['declarer'] === null) {
                    $series['passed']++;
                } else {
                    self::score($series, $result);
                }
            }
            // Kurze Anfragen halten die Sitzung auch auf langsameren Hosts bedienbar.
            if (hrtime(true) - $start >= 500000000) {
                break;
            }
        }
        $series['seconds'] += (hrtime(true) - $start) / 1e9;
        return $series;
    }

    private static function compare(array &$series): void
    {
        $stats = &$series['comparison'];
        $n = $stats['pairs'];
        // In neun Paaren kommt jede Kombination von Testplatz und Geber einmal vor.
        $seat = $n % 3;
        $dealer = ($seat + intdiv($n, 3) + 2) % 3;
        $prepared = SkatBot::prepareAuction($dealer, SkatCards::deal());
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
