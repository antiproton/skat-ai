<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.6.2
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

declare(strict_types=1);

require_once __DIR__ . '/game_value.php';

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

            if ($eligible && $strength > $best['strength']) {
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
                $estimate = SkatGameValue::calculate($hand, $mode);
                $best = ['mode' => $mode, 'limit' => $minimum, 'strength' => $strength,
                    'estimatedValue' => $estimate['value']];
            }
        }

        // Null nur bei fehlender geeigneter Farb- oder Grandoption.
        if ($best['mode'] === null) {
            $risk = array_sum(array_map(static fn(array $card): int => SkatRules::strength($card, 'null'), $hand));
            if ($risk <= 22 && !in_array('A', array_column($hand, 'rank'), true)) {
                return ['mode' => 'null', 'limit' => 23, 'strength' => 23 - $risk, 'estimatedValue' => 23];
            }
        }
        if ($best['mode'] !== null && $best['strength'] >= 34) {
            $best['hand'] = true;
            $best['limit'] += $bases[$best['mode']];
        }
        return $best;
    }
}
