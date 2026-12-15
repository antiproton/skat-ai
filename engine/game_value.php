<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.5.1
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/rules.php';

final class SkatGameValue
{
    public static function calculate(array $cards, string $mode, bool $hand = false, bool $schneider = false, bool $schwarz = false): array
    {
        $bases = ['C' => 12, 'S' => 11, 'H' => 10, 'D' => 9, 'grand' => 24];
        if (!isset($bases[$mode])) {
            throw new InvalidArgumentException('Nur Farbspiel und Grand');
        }
        $order = ['CJ', 'SJ', 'HJ', 'DJ'];
        if ($mode !== 'grand') {
            foreach (['A', '10', 'K', 'Q', '9', '8', '7'] as $rank) {
                $order[] = $mode . $rank;
            }
        }
        $ids = array_column($cards, 'id');
        $with = in_array('CJ', $ids, true);
        $count = 0;
        foreach ($order as $id) {
            if (in_array($id, $ids, true) !== $with) {
                break;
            }
            $count++;
        }
        $factor = $count + 1 + (int)$hand + (int)($schneider || $schwarz) + (int)$schwarz;
        return ['with' => $with, 'matadors' => $count, 'base' => $bases[$mode],
            'factor' => $factor, 'value' => $factor * $bases[$mode]];
    }
}
