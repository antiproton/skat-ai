<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  19.12.2026
 * Version:             0.9.9.3
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

declare(strict_types=1);

require_once __DIR__ . '/settlement.php';

final class SkatBidding
{
    // Konservative Startheuristik ohne Kenntnis fremder Karten.
    public static function evaluate(array $hand): array
    {
        if (count($hand) !== 10) {
            throw new InvalidArgumentException('Zehn Handkarten erforderlich');
        }

        $best = ['mode' => null, 'limit' => 0, 'strength' => 0];
        $bases = ['C' => 12, 'S' => 11, 'H' => 10, 'D' => 9, 'grand' => 24];

        foreach ($bases as $mode => $base) {
            $trumps = 0;
            $aces = 0;
            $jacks = 0;

            foreach ($hand as $card) {
                if (SkatRules::isTrump($card, $mode)) {
                    $trumps++;
                }
                if ($card['rank'] === 'A') {
                    $aces++;
                }
                if ($card['rank'] === 'J') {
                    $jacks++;
                }
            }

            $strength = 3 * $trumps + 2 * $aces + $jacks;
            $eligible = $mode === 'grand'
                ? $jacks >= 3 && $aces >= 3
                : ($trumps >= 5 || ($trumps >= 4 && $aces >= 2)) && $strength >= 16;

            if (!$eligible) {
                continue;
            }
            $announcement = self::strongHand($hand, $mode, $trumps, $jacks, $aces);
            $playHand = $announcement !== 'none' || $strength >= 34;
            // Ein starker Grand soll nicht von einer bloß langen Farbe verdrängt werden.
            if ($strength > $best['strength'] || ($mode === 'grand' && $announcement !== 'none')) {
                // Unbekannter Skat: niedrigsten möglichen Grundspielwert bestimmen.
                $known = array_column($hand, 'id');
                $unknown = array_values(array_filter(SkatCards::createDeck(),
                    static fn(array $card): bool => !in_array($card['id'], $known, true)));
                $minimum = PHP_INT_MAX;
                for ($i = 0; $i < count($unknown) - 1; $i++) {
                    for ($j = $i + 1; $j < count($unknown); $j++) {
                        $value = SkatGameValue::calculate(array_merge($hand, [$unknown[$i], $unknown[$j]]), $mode);
                        $minimum = min($minimum, $value['value']);
                    }
                }
                $estimate = SkatSettlement::details($hand, $mode, $playHand, $announcement);
                // Unbekannte Spitzen im Skat bleiben im Minimum berücksichtigt.
                $minimum += $estimate['value'] - SkatGameValue::calculate($hand, $mode)['value'];
                $best = ['mode' => $mode, 'limit' => $minimum, 'strength' => $strength,
                    'hand' => $playHand, 'announcement' => $announcement,
                    'estimatedValue' => $estimate['value']];
            }
        }

        // Null nur bei fehlender geeigneter Farb- oder Grandoption.
        if ($best['mode'] === null) {
            $risk = array_sum(array_map(static fn(array $card): int => SkatRules::strength($card, 'null'), $hand));
            if ($risk <= 22 && !in_array('A', array_column($hand, 'rank'), true)) {
                $gaps = self::nullGaps($hand);
                $playHand = $gaps <= 1;
                $announcement = $gaps === 0 ? 'ouvert' : 'none';
                $limit = SkatContract::nullValue($playHand, $announcement);
                return ['mode' => 'null', 'limit' => $limit, 'strength' => 23 - $risk,
                    'estimatedValue' => $limit, 'hand' => $playHand, 'announcement' => $announcement];
            }
        }
        return $best;
    }

    // Nach dem Drücken kann ein vorher unsicheres Nullspiel offen spielbar sein.
    public static function announcement(array $rating, array $remaining): string
    {
        if ($rating['mode'] === 'null' && self::nullGaps($remaining) === 0) {
            return 'ouvert';
        }
        return $rating['announcement'] ?? 'none';
    }

    // Kleine lückenlose Reihen je Farbe sind für Null besonders günstig.
    private static function nullGaps(array $cards): int
    {
        $gaps = 0;
        foreach (SkatCards::SUITS as $suit) {
            $ranks = [];
            foreach ($cards as $card) {
                if ($card['suit'] === $suit) {
                    $ranks[] = SkatRules::strength($card, 'null');
                }
            }
            if ($ranks) {
                $gaps += max($ranks) + 1 - count($ranks);
            }
        }
        return $gaps;
    }

    private static function strongHand(array $hand, string $mode, int $trumps, int $jacks, int $aces): string
    {
        if ($jacks !== 4) {
            return 'none';
        }
        $ids = array_column($hand, 'id');
        $tops = 0;
        foreach (SkatCards::SUITS as $suit) {
            if ($suit === $mode) {
                continue;
            }
            foreach (['A', '10', 'K', 'Q', '9', '8', '7'] as $rank) {
                if (!in_array($suit . $rank, $ids, true)) {
                    break;
                }
                $tops++;
            }
        }
        // Nur eigene Karten berücksichtigen. Keine Einsicht in den Skat.
        if ($mode === 'grand' || $trumps >= 8) {
            if ($trumps + $tops === 10) {
                return 'ouvert';
            }
            if ($trumps + $tops === 9 && ($mode === 'grand' || $trumps === 9)) {
                return 'schwarz';
            }
        }
        return ($mode === 'grand' && $aces >= 3) || $trumps >= 7 ? 'schneider' : 'none';
    }
}
