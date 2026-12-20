<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  20.12.2026
 * Version:             0.9.9.11
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

declare(strict_types=1);

require_once __DIR__ . '/settlement.php';

final class SkatBidding
{
    public const PREVIOUS = '0.9.9.10';
    public const CURRENT = '0.9.9.11';

    // Die Referenz bildet das Reizen bis einschließlich 0.9.9.10 ab.
    public static function evaluate(array $hand, bool $previous = false): array
    {
        if (count($hand) !== 10) {
            throw new InvalidArgumentException('Zehn Handkarten erforderlich');
        }
        $ranks = array_count_values(array_column($hand, 'rank'));
        $aces = $ranks['A'] ?? 0;
        $jacks = $ranks['J'] ?? 0;
        $suits = array_fill_keys(SkatCards::SUITS, []);
        $jackBonus = 0;
        foreach ($hand as $card) {
            if ($card['rank'] === 'J') {
                $jackBonus += self::JACK_BONUS[$card['suit']];
            } else {
                $suits[$card['suit']][$card['rank']] = true;
            }
        }

        $best = ['mode' => null, 'limit' => 0, 'strength' => 0];
        $candidate = null;
        $quality = 0;
        foreach (['C', 'S', 'H', 'D', 'grand'] as $mode) {
            $trumps = $jacks + count($suits[$mode] ?? []);
            $strength = 3 * $trumps + 2 * $aces + $jacks;
            $eligible = $mode === 'grand'
                ? $jacks >= 3 && $aces >= 3
                : ($trumps >= 5 || ($trumps >= 4 && $aces >= 2)) && $strength >= 16;
            if (!$eligible) {
                continue;
            }

            $announcement = self::strongHand($hand, $mode, $trumps, $jacks, $aces);
            $playHand = $announcement !== 'none' || $strength >= 34;
            $estimate = SkatSettlement::details($hand, $mode, $playHand, $announcement);
            // Mit Kreuz-Bube können Spitzen nur hinzukommen. Ohne ihn kann der
            // unbekannte Skat die Zahl der Spitzen bis auf eine verkürzen.
            $minimum = $estimate['value'];
            if (!$estimate['with']) {
                $minimum -= ($estimate['matadors'] - 1) * $estimate['base'];
            }
            $rating = [
                'mode' => $mode,
                'limit' => $minimum,
                'strength' => $strength,
                'hand' => $playHand,
                'announcement' => $announcement,
                'estimatedValue' => $estimate['value'],
            ];
            if ($strength > $best['strength'] || ($mode === 'grand' && $announcement !== 'none')) {
                $best = $rating;
            }
            if (!$previous && $mode !== 'grand' && !$playHand) {
                $value = self::suitQuality($suits, $mode, $trumps, $jackBonus);
                if ($value > $quality) {
                    $candidate = $rating;
                    $quality = $value;
                }
            }
        }
        // Die bisherige Auswahl für Handspiele, Grand und Null bleibt erhalten.
        if ($candidate !== null && $best['mode'] !== 'grand' && !$best['hand']) {
            if ($quality < self::MINIMUM) {
                return ['mode' => null, 'limit' => 0, 'strength' => 0];
            }
            if ($quality < self::FULL_BID) {
                $candidate['limit'] = min($candidate['limit'], self::LOW_LIMIT);
            }
            return $candidate;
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

    // Gewichte für die Blattauswahl, unabhängig von den Spielwerten der Abrechnung.
    private const JACK_BONUS = ['C' => 8, 'S' => 6, 'H' => 4, 'D' => 3];
    private const MINIMUM = 74;
    private const FULL_BID = 80;
    private const LOW_LIMIT = 20;

    private static function suitQuality(array $suits, string $mode, int $trumps, int $jackBonus): int
    {
        $value = 9 * $trumps + $jackBonus;
        foreach ($suits as $suit => $cards) {
            if ($suit === $mode) {
                $value += 8 * (int) isset($cards['A']) + 7 * (int) isset($cards['10']);
                continue;
            }
            // Nebenasse bringen Stiche, kurze Farben erleichtern das Freispielen.
            $value += isset($cards['A']) ? 16 : (isset($cards['10']) ? 6 : 0);
            $value += match (count($cards)) {
                0 => 6,
                1 => 3,
                default => 0,
            };
        }
        return $value;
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
