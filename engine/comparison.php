<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    19.12.2026
 * Letzte Bearbeitung:  19.12.2026
 * Version:             0.9.9.5
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);

require_once __DIR__ . '/bot.php';

// Strategie B sieht nur erlaubte Karten, den laufenden Stich und die Rollen.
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
    public static function start(): array
    {
        return [
            'strategies' => ['standard', 'tactics-v1'],
            'pairs' => 0,
            'seats' => [0, 0, 0],
            'solo' => 0,
            'soloWins' => [0, 0],
            'defenceWins' => [0, 0],
            'onlyA' => 0,
            'onlyB' => 0,
            'both' => 0,
            'neither' => 0,
            'differencePP' => null,
            'interval95PP' => null,
        ];
    }

    public static function pair(array $prepared, int $seat): array
    {
        $mode = $prepared['mode'];
        $solo = $prepared['auction']['declarer'];
        $announcement = $prepared['auction']['announcement'];
        // Gemeinsame Zufallszahlen je Stich und Sitz. 2520 ist durch 1 bis 10 teilbar.
        $draws = [];
        for ($i = 0; $i < 30; $i++) {
            $draws[] = mt_rand(0, 2519);
        }
        $results = [];
        foreach ([false, true] as $tactical) {
            $select = static function (SkatGame $game) use ($seat, $solo, $mode, $announcement, $draws, $tactical): string {
                $player = $game->turn();
                $state = $game->state();
                if ($tactical && $player === $seat) {
                    return SkatTactics::choose($game->legalCards(), $state['trick'], $mode, $player, $solo);
                }
                if ($announcement !== 'none') {
                    return SkatBot::playCard($game, $mode, $solo, $announcement);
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
        $n = ++$stats['pairs'];
        $stats['seats'][$seat]++;
        $stats['solo'] += (int) $isSolo;
        $role = $isSolo ? 'soloWins' : 'defenceWins';
        $stats[$role][0] += (int) $a;
        $stats[$role][1] += (int) $b;
        $stats[$a ? ($b ? 'both' : 'onlyA') : ($b ? 'onlyB' : 'neither')]++;
        $delta = 100 * ($stats['onlyB'] - $stats['onlyA']) / $n;
        $stats['differencePP'] = $delta;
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
