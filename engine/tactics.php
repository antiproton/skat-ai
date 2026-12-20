<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    19.12.2026
 * Letzte Bearbeitung:  20.12.2026
 * Version:             0.9.9.10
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
            [$outstanding, $void] = SkatTrickMemory::read($legal, $history, $mode);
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
}

// Aus dem aktuellen Verlauf neu ableiten, auch nach Zurück und Vor.
final class SkatTrickMemory
{
    // $known enthält nur eigene Karten und ggf. das aktuelle Ausspiel.
    public static function read(array $known, array $history, string $mode): array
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
        foreach ($known as $card) {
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

// Nur das Gegenspiel in Farbspielen ändert sich gegenüber Taktik 2.
final class SkatTacticsV3
{
    public const ID = 'tactics-v3';

    public static function choose(
        array $legal, array $trick, string $mode, int $seat, int $solo, array $history
    ): string {
        if ($seat !== $solo && in_array($mode, SkatCards::SUITS, true) && count($legal) > 1) {
            $pick = match (count($trick)) {
                0 => self::lead($legal, $mode, $solo, $history),
                1 => $trick[0]['player'] !== $solo
                    ? self::support($legal, $trick[0]['card'], $mode, $solo, $history) : null,
                2 => self::finish($legal, $trick, $mode, $solo, $history),
            };
            if ($pick !== null) {
                return $pick;
            }
        }
        return SkatTacticsV2::choose($legal, $trick, $mode, $seat, $solo, $history);
    }

    private static function lead(array $legal, string $mode, int $solo, array $history): ?string
    {
        [$outstanding, $void] = SkatTrickMemory::read($legal, $history, $mode);
        $canCut = isset($outstanding['trump']) && !isset($void[$solo]['trump']);
        $pick = null;
        $best = -INF;
        foreach ($legal as $card) {
            $suit = SkatRules::effectiveSuit($card, $mode);
            $rank = SkatRules::strength($card, $mode);
            $points = $card['value'];
            $master = $rank > ($outstanding[$suit] ?? -1);
            if ($master && !$canCut) {
                $value = 200 + $points;
            } elseif ($suit === 'trump') {
                continue;
            } elseif ($canCut && isset($void[$solo][$suit])) {
                // In der Fehlfarbe des Alleinspielers billig einen Trumpf fordern.
                if ($points >= 10) {
                    continue;
                }
                $value = 70 - $points;
            } elseif ($master) {
                // Eine stehende Zehn wie ein Ass behandeln.
                $value = 100 + $points;
            } elseif ($points < 10) {
                // Druck mit König oder Dame, die ungeschützte Zehn schonen.
                $value = 50 + $rank;
            } else {
                continue;
            }
            if ($value > $best) {
                $best = $value;
                $pick = $card['id'];
            }
        }
        return $pick;
    }

    private static function support(
        array $legal, array $lead, string $mode, int $solo, array $history
    ): ?string {
        $suit = SkatRules::effectiveSuit($lead, $mode);
        if ($suit === 'trump' || SkatRules::effectiveSuit($legal[0], $mode) !== $suit) {
            return null;
        }
        // Beim Bedienen kennen wir alle eigenen Karten der angespielten Farbe.
        [$outstanding, $void] = SkatTrickMemory::read([...$legal, $lead], $history, $mode);
        if (isset($void[$solo][$suit], $outstanding['trump']) && !isset($void[$solo]['trump'])) {
            return null;
        }
        $best = SkatRules::strength($lead, $mode);
        $pick = null;
        foreach ($legal as $card) {
            $rank = SkatRules::strength($card, $mode);
            if ($card['rank'] === '10' && $rank < ($outstanding[$suit] ?? -1)) {
                continue;
            }
            if ($rank > $best) {
                $best = $rank;
                $pick = $card['id'];
            }
        }
        return $pick;
    }

    private static function finish(
        array $legal, array $trick, string $mode, int $solo, array $history
    ): ?string {
        $cards = array_column($trick, 'card');
        $high = (int) SkatRules::beats($cards[1], $cards[0], $mode);
        if ($trick[$high]['player'] !== $solo) {
            // Der Partner hält den Stich. Wie bisher möglichst viele Augen beilegen.
            return null;
        }
        $needed = 60 - SkatCards::countPoints($cards);
        foreach ($history as $round) {
            if ($round['winner'] !== $solo) {
                $needed -= $round['points'];
            }
        }
        $pick = null;
        $best = PHP_INT_MAX;
        foreach ($legal as $card) {
            if (!SkatRules::isTrump($card, $mode) || !SkatRules::beats($card, $cards[$high], $mode)) {
                continue;
            }
            // Kleinsten ausreichenden Trumpf wählen, 60 Augen haben Vorrang.
            $cost = SkatRules::strength($card, $mode) + ($card['value'] < $needed ? 30 : 0);
            if ($cost < $best) {
                $best = $cost;
                $pick = $card['id'];
            }
        }
        return $pick;
    }
}

// Taktik 4 ändert nur das Alleinspiel in Farbspielen ohne Zusatzansage.
final class SkatTacticsV4
{
    public const ID = 'tactics-v4';

    public static function choose(
        array $legal, array $trick, string $mode, int $seat, int $solo, array $history
    ): string {
        if ($seat === $solo && in_array($mode, SkatCards::SUITS, true) && count($legal) > 1) {
            $pick = !$trick
                ? self::lead($legal, $mode, $solo, $history)
                : self::ruff($legal, $trick, $mode, $solo, $history);
            if ($pick !== null) {
                return $pick;
            }
        }
        return SkatTacticsV3::choose($legal, $trick, $mode, $seat, $solo, $history);
    }

    private static function lead(array $legal, string $mode, int $solo, array $history): ?string
    {
        [$outstanding, $void] = SkatTrickMemory::read($legal, $history, $mode);
        $draw = false;
        $risk = [];
        foreach ([0, 1, 2] as $opponent) {
            if ($opponent !== $solo && isset($outstanding['trump']) && !isset($void[$opponent]['trump'])) {
                $draw = true;
                $risk += $void[$opponent] ?? [];
            }
        }
        if (!$draw) {
            return null;
        }
        $trumps = 0;
        foreach ($legal as $card) {
            $trumps += (int) SkatRules::isTrump($card, $mode);
        }
        $pick = null;
        $best = -INF;
        foreach ($legal as $card) {
            $suit = SkatRules::effectiveSuit($card, $mode);
            $rank = SkatRules::strength($card, $mode);
            $points = $card['value'];
            $master = $rank > ($outstanding[$suit] ?? -1);
            if ($suit === 'trump') {
                // Von oben ziehen oder möglichst wenige Augen anbieten.
                // Den letzten schlagbaren Trumpf sowie Ass und Zehn zum Stechen sparen.
                if ($master) {
                    $value = 500 + $rank;
                } elseif ($trumps > 1 && $points < 10) {
                    $value = 350 - 10 * $points + $rank;
                } else {
                    $value = -100 - $rank;
                }
            } elseif ($master && !isset($risk[$suit])) {
                $value = 200 + 5 * $points + $rank;
            } else {
                $value = -5 * $points - $rank;
            }
            if ($value > $best) {
                $best = $value;
                $pick = $card['id'];
            }
        }
        return $pick;
    }

    private static function ruff(
        array $legal, array $trick, string $mode, int $solo, array $history
    ): ?string {
        $cards = array_column($trick, 'card');
        $suit = SkatRules::effectiveSuit($cards[0], $mode);
        if ($suit === 'trump') {
            return null;
        }
        // Nur eine erlaubte, tatsächlich stechende Trumpf-Zehn oder ein Trumpf-Ass einsetzen.
        $high = isset($cards[1]) && SkatRules::beats($cards[1], $cards[0], $mode) ? $cards[1] : $cards[0];
        $pick = null;
        foreach ($legal as $card) {
            if ($card['value'] >= 10 && SkatRules::isTrump($card, $mode)
                && SkatRules::beats($card, $high, $mode)
                && ($pick === null || $card['value'] > $pick['value'])) {
                $pick = $card;
            }
        }
        if ($pick === null) {
            return null;
        }
        if (count($cards) === 2) {
            // Für 61 sichtbare Augen wie bisher den kleinsten ausreichenden Trumpf wählen.
            $points = SkatCards::countPoints($cards) + $pick['value'];
            foreach ($history as $round) {
                if ($round['winner'] === $solo) {
                    $points += $round['points'];
                }
            }
            return $points >= 61 ? null : $pick['id'];
        }

        // Beim Nachspiel einer Farbe kann Hinterhand eher überstechen.
        foreach ($history as $round) {
            if (SkatRules::effectiveSuit($round['plays'][0]['card'], $mode) === $suit) {
                [, $void] = SkatTrickMemory::read($legal, $history, $mode);
                return isset($void[($solo + 1) % 3]['trump']) ? $pick['id'] : null;
            }
        }
        return $pick['id'];
    }
}
