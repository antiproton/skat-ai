<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  20.12.2026
 * Version:             0.9.9.13
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/game.php';

final class SkatDiscard
{
    public const PREVIOUS = '0.9.9.12';
    public const CURRENT = '0.9.9.13';

    public static function apply(array $deal, int $player, string $mode, bool $previous = false): array
    {
        new SkatGame($mode, 2, $deal);
        if ($player < 0 || $player > 2) {
            throw new InvalidArgumentException('Ungültiger Alleinspieler oder Spieltyp');
        }
        $cards = array_merge($deal['hands'][$player], $deal['skat']);
        [$i, $j] = self::choosePair($cards, $mode, $previous);
        $deal['skat'] = [$cards[$i], $cards[$j]];
        unset($cards[$i], $cards[$j]);
        $deal['hands'][$player] = array_values($cards);
        return $deal;
    }

    // Nur die zwölf eigenen Karten sind für die Entscheidung sichtbar.
    private static function choosePair(array $cards, string $mode, bool $previous): array
    {
        $suits = [];
        $side = [];
        $strength = [];
        foreach ($cards as $i => $card) {
            $suit = SkatRules::effectiveSuit($card, $mode);
            $suits[$i] = $suit;
            $strength[$i] = SkatRules::strength($card, $mode);
            if ($suit !== 'trump') {
                $side[$suit][$card['rank']] = true;
            }
        }

        $best = null;
        $pair = [];
        for ($i = 0; $i < 11; $i++) {
            for ($j = $i + 1; $j < 12; $j++) {
                if ($mode === 'null') {
                    $score = [$strength[$i] + $strength[$j]];
                } else {
                    $eyes = $cards[$i]['value'] + $cards[$j]['value'];
                    $trumps = (int) ($suits[$i] === 'trump') + (int) ($suits[$j] === 'trump');
                    $left = $side;
                    unset($left[$suits[$i]][$cards[$i]['rank']], $left[$suits[$j]][$cards[$j]['rank']]);
                    if ($previous || $mode === 'grand') {
                        // Die bisherige Bewertung mit demselben Vorrang bei Gleichstand.
                        $aces = (int) ($suits[$i] !== 'trump' && $cards[$i]['rank'] === 'A')
                            + (int) ($suits[$j] !== 'trump' && $cards[$j]['rank'] === 'A');
                        $empty = count($left) - count(array_filter($left));
                        $score = [$eyes - 40 * $trumps - 20 * $aces + 8 * $empty];
                    } else {
                        // Zuerst Trumpfzahl, dann Trumpfstärke erhalten. Bei gleicher
                        // Blattbewertung die meisten Augen in den Skat legen.
                        $lost = ($suits[$i] === 'trump' ? $strength[$i] : 0)
                            + ($suits[$j] === 'trump' ? $strength[$j] : 0);
                        $value = $eyes;
                        foreach ($left as $ranks) {
                            $value += self::sideValue($ranks);
                        }
                        $score = [-$trumps, -$lost, $value, $eyes];
                    }
                }
                if ($best === null || $score > $best) {
                    $best = $score;
                    $pair = [$i, $j];
                }
            }
        }
        return $pair;
    }

    // Bewertungsgewichte für die verbleibende Nebenfarbe, keine Spielpunkte.
    private static function sideValue(array $ranks): int
    {
        $length = count($ranks);
        if ($length === 0) {
            return 2;
        }
        // Eine einzelne kleine Karte lässt sich billig abgeben. Ein Ass
        // schützt weitere Karten derselben Farbe, besonders die Zehn.
        $value = $length === 1 ? 6 : 0;
        if (isset($ranks['A'])) {
            $value += 8 * (1 + min(3, $length));
        }
        if ($length >= 2 && isset($ranks['10'])) {
            $value += isset($ranks['A']) ? 10 : 6;
        }
        return $value;
    }
}
