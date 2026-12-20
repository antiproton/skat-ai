<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    19.12.2026
 * Letzte Bearbeitung:  20.12.2026
 * Version:             0.9.9.13
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);

require_once __DIR__ . '/bot.php';

// Unveränderte Vergleichstaktik aus 0.9.9.6 für die optionale Referenzmessung.
final class SkatTactics
{
    public static function choose(array $legal, array $trick, string $mode, int $seat, int $solo): string
    {
        $cards = array_column($trick, 'card');
        $best = -INF;
        $pick = null;
        foreach ($legal as $card) {
            $strength = SkatRules::strength($card, $mode) + (SkatRules::isTrump($card, $mode) ? 30 : 0);
            if (!$cards) {
                // Bei Null klein ausspielen, sonst als Alleinspieler Trumpf ziehen.
                $value = match (true) {
                    $mode === 'null' => -$strength,
                    $seat === $solo => $strength,
                    default => $card['rank'] === 'A' ? 100 : -$strength,
                };
            } else {
                if (count($cards) === 2) {
                    $index = SkatRules::trickWinner([...$cards, $card], $mode);
                } else {
                    $lead = SkatRules::effectiveSuit($cards[0], $mode);
                    $suit = SkatRules::effectiveSuit($card, $mode);
                    $takes = $suit === $lead
                        ? SkatRules::strength($card, $mode) > SkatRules::strength($cards[0], $mode)
                        : $suit === 'trump';
                    $index = (int) $takes;
                }
                $winner = $trick[$index]['player'] ?? $seat;
                $ourTrick = ($winner === $solo) === ($seat === $solo);
                if ($mode === 'null') {
                    // Wenn möglich hoch abwerfen, ohne den Stich zu übernehmen.
                    $value = ($ourTrick ? 0 : 100) + $strength;
                } elseif ($ourTrick && count($cards) === 2) {
                    // Im gesicherten Stich möglichst viele Augen unterbringen.
                    $value = 1000 + 50 * $card['value'] - $strength;
                } else {
                    $value = $ourTrick ? 100 - $strength : -50 * $card['value'] - $strength;
                }
            }
            if ($value > $best) {
                $best = $value;
                $pick = $card['id'];
            }
        }
        return $pick;
    }
}

final class SkatComparison
{
    public const STANDARD = 'standard-0.9.9.6';
    public const V1 = 'tactics-v1';

    public static function start(string $reference = SkatTacticsV3::ID): array
    {
        return [
            'strategies' => [$reference, SkatTacticsV4::ID],
            'seats' => [0, 0, 0],
            'solo' => 0,
            'soloWins' => [0, 0],
            'defenceWins' => [0, 0],
        ] + self::outcomes();
    }

    public static function outcomes(): array
    {
        return [
            'pairs' => 0,
            'onlyA' => 0,
            'onlyB' => 0,
            'both' => 0,
            'neither' => 0,
            'differencePP' => null,
            'interval95PP' => null,
        ];
    }

    public static function pair(
        array $prepared, int $seat, string $reference = SkatTacticsV3::ID
    ): array {
        $mode = $prepared['mode'];
        $solo = $prepared['auction']['declarer'];
        $announcement = $prepared['auction']['announcement'];
        // Nur die Zufallsreferenz benötigt gemeinsame Ziehungen je Stich und Sitz.
        $draws = [];
        if ($reference === self::STANDARD) {
            for ($i = 0; $i < 30; $i++) {
                $draws[] = mt_rand(0, 2519);
            }
        }
        $results = [];
        foreach ([false, true] as $candidate) {
            $select = static function (SkatGame $game) use (
                $seat, $solo, $mode, $announcement, $draws, $candidate, $reference
            ): string {
                $player = $game->turn();
                // Zusatzansagen sind in beiden Spielen identisch. Nur B am Testplatz wechselt.
                if ($announcement !== 'none' || ($candidate && $player === $seat)) {
                    return SkatBot::playCard($game, $mode, $solo, $announcement, SkatTacticsV4::ID);
                }
                if ($reference !== self::V1 && $reference !== self::STANDARD) {
                    return SkatBot::playCard($game, $mode, $solo, $announcement, $reference);
                }
                $state = $game->state();
                if ($reference === self::V1) {
                    return SkatTactics::choose($game->legalCards(), $state['trick'], $mode, $player, $solo);
                }
                $legal = $game->legalCards();
                $draw = $draws[3 * count($state['history']) + $player];
                return $legal[$draw % count($legal)]['id'];
            };
            $results[] = SkatBot::playAuction($prepared, $select);
        }
        return $results;
    }

    public static function record(array &$stats, int $seat, bool $isSolo, bool $a, bool $b): void
    {
        $stats['seats'][$seat]++;
        $stats['solo'] += (int) $isSolo;
        $role = $isSolo ? 'soloWins' : 'defenceWins';
        $stats[$role][0] += (int) $a;
        $stats[$role][1] += (int) $b;
        self::recordOutcome($stats, $a, $b);
    }

    public static function recordOutcome(array &$stats, bool $a, bool $b): void
    {
        $n = ++$stats['pairs'];
        $stats[$a ? ($b ? 'both' : 'onlyA') : ($b ? 'onlyB' : 'neither')]++;
        $delta = 100 * ($stats['onlyB'] - $stats['onlyA']) / $n;
        $stats['differencePP'] = $delta;
    }

    // Bestehende Vergleiche behalten Taktik 4 auch bei einem neuen Standardbot.
    public static function play(
        array $prepared, string $defence = SkatTacticsV4::ID, string $declarer = SkatTacticsV4::ID
    ): array {
        $solo = $prepared['auction']['declarer'];
        if ($solo === null) {
            return SkatBot::playAuction($prepared);
        }
        $mode = $prepared['mode'];
        $announcement = $prepared['auction']['announcement'];
        return SkatBot::playAuction($prepared, static fn(SkatGame $game): string => SkatBot::playCard(
            $game, $mode, $solo, $announcement, $game->turn() === $solo ? $declarer : $defence
        ));
    }

    // Hoeffding für die Differenz pro unabhängiger Gebung (-1, 0, +1).
    // Das Intervall gilt für die vorab festgelegte Serienlänge.
    public static function finish(array &$stats): void
    {
        $radius = 100 * sqrt(2 * log(40) / $stats['pairs']);
        $delta = $stats['differencePP'];
        $stats['interval95PP'] = [max(-100, $delta - $radius), min(100, $delta + $radius)];
    }
}

// Beim Reizen können sich Alleinspieler, Spielart und sogar das Zustandekommen
// der Partie ändern. Beide Seiten zählen daher jede Gebung genau einmal.
final class SkatBiddingComparison
{
    public static function start(): array
    {
        return [
            'strategies' => [SkatBidding::PREVIOUS, SkatBidding::CURRENT],
            'playStrategy' => SkatTacticsV4::ID,
            'pairs' => 0,
            'seats' => [0, 0, 0],
            'solo' => [0, 0],
            'soloWins' => [0, 0],
            'defenceWins' => [0, 0],
            'passed' => [0, 0],
            'overbids' => [0, 0],
            'score' => [0, 0],
            'pointsPerDeal' => [null, null],
            'difference' => null,
            'higherA' => 0,
            'higherB' => 0,
        ];
    }

    public static function pair(int $dealer, array $deal, int $seat): array
    {
        $ratings = array_map(static fn(array $hand): array => SkatBidding::evaluate($hand, true), $deal['hands']);
        $a = SkatBot::prepareRatedAuction($dealer, $deal, $ratings, previousDiscard: true);
        $ratings[$seat] = SkatBidding::evaluate($deal['hands'][$seat]);
        $b = SkatBot::prepareRatedAuction($dealer, $deal, $ratings, previousDiscard: true);
        return [SkatComparison::play($a), SkatComparison::play($b)];
    }

    public static function record(array &$stats, int $seat, array $results): void
    {
        $n = ++$stats['pairs'];
        $stats['seats'][$seat]++;
        $points = [0, 0];
        foreach ($results as $i => $result) {
            $auction = $result['auction'];
            if ($auction['declarer'] === null) {
                $stats['passed'][$i]++;
            } elseif ($auction['declarer'] === $seat) {
                $settlement = $auction['settlement'];
                $stats['solo'][$i]++;
                $stats['soloWins'][$i] += (int) $settlement['won'];
                $stats['overbids'][$i] += (int) $settlement['overbid'];
                $points[$i] = $settlement['score'];
                $stats['score'][$i] += $points[$i];
            } else {
                $stats['defenceWins'][$i] += (int) !$auction['settlement']['won'];
            }
            $stats['pointsPerDeal'][$i] = $stats['score'][$i] / $n;
        }
        $stats['higherA'] += (int) ($points[0] > $points[1]);
        $stats['higherB'] += (int) ($points[1] > $points[0]);
        $stats['difference'] = ($stats['score'][1] - $stats['score'][0]) / $n;
    }
}

// Beide Gegenspieler wechseln gemeinsam. Jeder Teamerfolg zählt nur einmal.
final class SkatDefenceComparison
{
    public static function start(): array
    {
        return [
            'strategies' => [SkatTacticsV4::ID, SkatTacticsV5::ID],
            'declarerStrategy' => SkatTacticsV4::ID,
            'skipped' => 0,
            'contracts' => array_fill_keys(SkatCards::SUITS, 0),
            'wins' => [0, 0],
            'eyes' => [0, 0],
        ] + SkatComparison::outcomes();
    }

    public static function accepts(array $prepared): bool
    {
        return in_array($prepared['mode'], SkatCards::SUITS, true)
            && $prepared['auction']['announcement'] === 'none';
    }

    public static function pair(array $prepared): array
    {
        if (!self::accepts($prepared)) {
            throw new InvalidArgumentException('Nur Farbspiele ohne Zusatzansage vergleichen.');
        }
        return [
            SkatComparison::play($prepared, SkatTacticsV4::ID),
            SkatComparison::play($prepared, SkatTacticsV5::ID),
        ];
    }

    public static function record(array &$stats, array $results): void
    {
        $stats['contracts'][$results[0]['mode']]++;
        $wins = [];
        foreach ($results as $i => $result) {
            $settlement = $result['auction']['settlement'];
            $wins[$i] = !$settlement['won'];
            $stats['wins'][$i] += (int) $wins[$i];
            $stats['eyes'][$i] += $settlement['opponentEyes'];
        }
        SkatComparison::recordOutcome($stats, $wins[0], $wins[1]);
    }
}

// Die zwölf Karten, die Reizung und Taktik 5 sind für beide Durchläufe gleich.
final class SkatDiscardComparison
{
    public static function start(): array
    {
        return [
            'strategies' => [SkatDiscard::PREVIOUS, SkatDiscard::CURRENT],
            'playStrategy' => SkatTacticsV5::ID,
            'skipped' => 0,
            'contracts' => array_fill_keys(SkatCards::SUITS, 0),
            'changed' => 0,
            'wins' => [0, 0],
            'eyes' => [0, 0],
            'skatEyes' => [0, 0],
            'score' => [0, 0],
        ] + SkatComparison::outcomes();
    }

    public static function accepts(array $prepared): bool
    {
        return in_array($prepared['mode'], SkatCards::SUITS, true)
            && !$prepared['auction']['hand'] && $prepared['auction']['announcement'] === 'none';
    }

    // Aus der aktuellen Vorbereitung die frühere Variante rekonstruieren.
    // Bei Farbspielen hängt der Grundspielwert von allen zwölf Karten ab.
    public static function pair(array $prepared): array
    {
        if (!self::accepts($prepared)) {
            throw new InvalidArgumentException('Nur Farbspiele mit Skataufnahme vergleichen.');
        }
        $old = $prepared;
        $auction = $prepared['auction'];
        $old['deal'] = SkatDiscard::apply(
            $auction['originalDeal'], $auction['declarer'], $prepared['mode'], previous: true
        );
        return [
            SkatComparison::play($old, SkatTacticsV5::ID, SkatTacticsV5::ID),
            SkatComparison::play($prepared, SkatTacticsV5::ID, SkatTacticsV5::ID),
        ];
    }

    public static function record(array &$stats, array $results): void
    {
        $stats['contracts'][$results[0]['mode']]++;
        $wins = [];
        $skat = [];
        foreach ($results as $i => $result) {
            $settlement = $result['auction']['settlement'];
            $wins[$i] = $settlement['won'];
            $stats['wins'][$i] += (int) $wins[$i];
            $stats['eyes'][$i] += $settlement['eyes'];
            $stats['score'][$i] += $settlement['score'];
            $cards = $result['frames'][0]['skat'];
            $stats['skatEyes'][$i] += SkatCards::countPoints($cards);
            $skat[$i] = array_column($cards, 'id');
        }
        // Auch bei gleicher Wahl zählt das Paar. Die Reihenfolge ist unerheblich.
        $stats['changed'] += (int) (array_diff($skat[0], $skat[1]) !== []);
        SkatComparison::recordOutcome($stats, $wins[0], $wins[1]);
    }
}
