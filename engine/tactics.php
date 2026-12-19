<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    19.12.2026
 * Letzte Bearbeitung:  19.12.2026
 * Version:             0.9.9.7
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);

require_once __DIR__ . '/rules.php';

// Die Strategie erhält nur eigene erlaubte Karten und öffentliche Stiche.
final class SkatTacticsV2
{
    public const ID = 'tactics-v2';

    public static function choose(
        array $legal, array $trick, string $mode, int $seat, int $solo, array $history
    ): string {
        if (!$legal) {
            throw new LogicException('Keine zulässige Karte');
        }
        if (count($legal) === 1) {
            return $legal[0]['id'];
        }

        $cards = array_column($trick, 'card');
        if (!$cards) {
            // Beim Ausspiel ist die ganze Hand erlaubt.
            [$outstanding, $void] = self::memory($legal, $history, $mode);
        }
        $last = count($cards) === 2;
        $canDuck = false;
        $needed = PHP_INT_MAX;
        if ($cards && $seat === $solo && $mode !== 'null') {
            [$canDuck, $needed] = self::targets($legal, $cards, $history, $mode, $solo);
        }

        $best = -INF;
        $pick = null;
        foreach ($legal as $card) {
            $suit = SkatRules::effectiveSuit($card, $mode);
            $rank = SkatRules::strength($card, $mode);
            if (!$cards) {
                $value = self::lead($card, $suit, $rank, $mode, $seat, $solo, $outstanding, $void);
            } else {
                $index = $last
                    ? SkatRules::trickWinner([...$cards, $card], $mode)
                    : (int) SkatRules::beats($card, $cards[0], $mode);
                $winner = $trick[$index]['player'] ?? $seat;
                $ourTrick = ($winner === $solo) === ($seat === $solo);
                $cost = $rank + ($suit === 'trump' ? 30 : 0);

                if ($mode === 'null') {
                    // Hoch abwerfen, ohne den Stich zu übernehmen. Vor dem
                    // Alleinspieler klein bleiben, damit er den Stich nehmen muss.
                    $value = !$last && ($seat + 1) % 3 === $solo
                        ? -$rank
                        : ($ourTrick ? 0 : 100) + $rank;
                } elseif (!$ourTrick) {
                    $value = -50 * $card['value'] - $cost;
                } elseif ($last && $card['value'] >= $needed) {
                    // Wenn möglich mit diesem Stich 61 sichtbare Augen sichern.
                    $value = 2000 - $cost;
                } elseif ($canDuck && $suit === 'trump') {
                    // Bei wenigen Augen lieber eine Lusche abwerfen als stechen.
                    $value = -100 - $cost;
                } elseif ($last && $seat !== $solo) {
                    // Nur in Hinterhand ist der Partnerstich sicher.
                    $value = 1000 + 50 * $card['value'] - $cost;
                } else {
                    $value = 100 - $cost;
                }
            }
            if ($value > $best) {
                $best = $value;
                $pick = $card['id'];
            }
        }
        return $pick;
    }

    private static function targets(array $legal, array $cards, array $history, string $mode, int $solo): array
    {
        $points = SkatCards::countPoints($cards);
        $ours = 0;
        $theirs = 0;
        foreach ($history as $round) {
            if ($round['winner'] === $solo) {
                $ours += $round['points'];
            } else {
                $theirs += $round['points'];
            }
        }
        // Keinen entscheidenden Stich verschenken. Der Skat bleibt unbekannt.
        $needed = 61 - $ours - $points;
        $atRisk = $theirs + $points + (count($cards) === 1 ? 11 : 0);
        if ($points < 5 && $atRisk < 60 && !SkatRules::isTrump($cards[0], $mode)) {
            foreach ($legal as $card) {
                if ($card['value'] === 0 && !SkatRules::isTrump($card, $mode)) {
                    return [true, $needed];
                }
            }
        }
        return [false, $needed];
    }

    private static function lead(
        array $card, string $suit, int $rank, string $mode, int $seat, int $solo, array $outstanding, array $void
    ): int {
        if ($mode === 'null') {
            return ($seat !== $solo && isset($void[$solo][$suit]) ? -100 : 0) - $rank;
        }

        $trump = $suit === 'trump';
        $master = $rank > ($outstanding[$suit] ?? -1);
        $points = $card['value'];
        $trumpsLeft = isset($outstanding['trump']);
        if ($seat !== $solo) {
            $partner = 3 - $seat - $solo;
            $canCut = $trumpsLeft && !isset($void[$solo]['trump']);
            if ($master && !$canCut) {
                return 200 + $points;
            }
            // Kleine Farbe vorspielen. Dem Partner eine Gelegenheit zum Stechen geben.
            $risk = $canCut && isset($void[$solo][$suit]);
            $help = !$risk && $trumpsLeft && isset($void[$partner][$suit]) && !isset($void[$partner]['trump']);
            return ($help ? 10 : 0) - ($risk && $points > 0 ? 150 : 0) - ($trump ? 100 : 0) - $rank;
        }

        $risk = false;
        $draw = false;
        foreach ([0, 1, 2] as $opponent) {
            if ($trumpsLeft && $opponent !== $solo && !isset($void[$opponent]['trump'])) {
                $draw = true;
                $risk = $risk || isset($void[$opponent][$suit]);
            }
        }
        if ($trump && $draw) {
            // Trumpf ziehen, dabei Ass und Zehn unter fremden Buben schonen.
            return $master ? 500 + $rank : ($points < 10 ? 350 + $rank : 40 + $rank);
        }
        if ($master && !$risk) {
            return 200 + 5 * $points + $rank;
        }
        return ($risk ? -120 : 0) - 5 * $points - $rank;
    }

    // Aus dem aktuellen Verlauf neu ableiten, auch nach Zurück und Vor.
    private static function memory(array $hand, array $history, string $mode): array
    {
        // Nur das unveränderliche Blatt je Spielart zwischenspeichern.
        static $decks = [];
        if (!isset($decks[$mode])) {
            foreach (SkatCards::createDeck() as $card) {
                $suit = SkatRules::effectiveSuit($card, $mode);
                $decks[$mode][$suit][$card['id']] = SkatRules::strength($card, $mode);
            }
        }
        $remaining = $decks[$mode];
        foreach ($hand as $card) {
            unset($remaining[SkatRules::effectiveSuit($card, $mode)][$card['id']]);
        }
        $void = [];
        foreach ($history as $round) {
            $lead = SkatRules::effectiveSuit($round['plays'][0]['card'], $mode);
            foreach ($round['plays'] as $play) {
                $card = $play['card'];
                $suit = SkatRules::effectiveSuit($card, $mode);
                unset($remaining[$suit][$card['id']]);
                if ($suit !== $lead) {
                    $void[$play['player']][$lead] = true;
                }
            }
        }
        $outstanding = [];
        foreach ($remaining as $suit => $ranks) {
            if ($ranks) {
                $outstanding[$suit] = max($ranks);
            }
        }
        return [$outstanding, $void];
    }
}
