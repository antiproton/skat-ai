<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.4.0
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

declare(strict_types=1);

require_once __DIR__ . '/rules.php';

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
                : $trumps >= 5 && $strength >= 22;

            if ($eligible && $strength > $best['strength']) {
                // Nur Mindestspielwert reizen; keine garantierte Gewinnprognose.
                $best = ['mode' => $mode, 'limit' => 2 * $base, 'strength' => $strength];
            }
        }

        return $best;
    }
}
