<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.5.0
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/rules.php';

final class SkatDiscard
{
    public static function apply(array $deal, int $player, string $mode): array
    {
        new SkatGame($mode, 2, $deal);
        if ($player < 0 || $player > 2 || $mode === 'null') {
            throw new InvalidArgumentException('Ungültiger Alleinspieler oder Spieltyp');
        }
        $cards = array_merge($deal['hands'][$player], $deal['skat']);
        $best = -INF;
        $pair = [];
        for ($i = 0; $i < 11; $i++) {
            for ($j = $i + 1; $j < 12; $j++) {
                $discard = [$cards[$i], $cards[$j]];
                $score = 0;
                foreach ($discard as $card) {
                    $score += $card['value'];
                    if (SkatRules::isTrump($card, $mode)) {
                        $score -= 40;
                    } elseif ($card['rank'] === 'A') {
                        $score -= 20;
                    }
                }
                foreach (SkatCards::SUITS as $suit) {
                    $remaining = 0;
                    $removed = 0;
                    foreach ($cards as $k => $card) {
                        if (SkatRules::effectiveSuit($card, $mode) !== $suit) {
                            continue;
                        }
                        if ($k === $i || $k === $j) {
                            $removed++;
                        } else {
                            $remaining++;
                        }
                    }
                    if ($removed > 0 && $remaining === 0) {
                        $score += 8;
                    }
                }
                if ($score > $best) {
                    $best = $score;
                    $pair = [$i, $j];
                }
            }
        }
        $deal['skat'] = [$cards[$pair[0]], $cards[$pair[1]]];
        unset($cards[$pair[0]], $cards[$pair[1]]);
        $deal['hands'][$player] = array_values($cards);
        return $deal;
    }
}
