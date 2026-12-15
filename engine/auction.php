<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.5.13
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

declare(strict_types=1);

final class SkatAuction
{
    // Zulässige Reizwerte bis zum maximalen Spielwert.
    public static function values(): array
    {
        $values = [23, 35, 46, 59];

        foreach ([9, 10, 11, 12, 24] as $base) {
            for ($factor = 2; $factor <= ($base === 24 ? 11 : 18); $factor++) {
                $values[] = $base * $factor;
            }
        }

        $values = array_values(array_unique($values));
        sort($values, SORT_NUMERIC);

        return $values;
    }

    // Mittelhand reizt Vorhand, danach Hinterhand den verbliebenen Spieler.
    // Die Limits werden von einer separaten Bot-Strategie vorgegeben.
    public static function run(array $limits, int $dealer = 2): array
    {
        if (array_keys($limits) !== [0, 1, 2] || $dealer < 0 || $dealer > 2) {
            throw new InvalidArgumentException('Ungültige Reizparameter');
        }

        foreach ($limits as $limit) {
            if (!is_int($limit) || $limit < 0) {
                throw new InvalidArgumentException('Ungültiges Reizlimit');
            }
        }

        $holder = ($dealer + 1) % 3;
        $bid = 0;
        $log = [];

        foreach ([($dealer + 2) % 3, $dealer] as $challenger) {
            foreach (self::values() as $value) {
                if ($value <= $bid) {
                    continue;
                }

                if ($limits[$challenger] < $value) {
                    $log[] = ['player' => $challenger, 'action' => 'pass', 'value' => $value];
                    break;
                }

                $log[] = ['player' => $challenger, 'action' => 'bid', 'value' => $value];
                $bid = $value;

                if ($limits[$holder] < $value) {
                    $log[] = ['player' => $holder, 'action' => 'pass', 'value' => $value];
                    $holder = $challenger;
                    break;
                }

                $log[] = ['player' => $holder, 'action' => 'hold', 'value' => $value];
            }
        }

        if ($bid === 0 && $limits[$holder] < 18) {
            $log[] = ['player' => $holder, 'action' => 'pass', 'value' => 18];
            return ['declarer' => null, 'bid' => 0, 'log' => $log];
        }

        if ($bid === 0) {
            $log[] = ['player' => $holder, 'action' => 'hold', 'value' => 18];
        }

        return ['declarer' => $holder, 'bid' => max(18, $bid), 'log' => $log];
    }
}
