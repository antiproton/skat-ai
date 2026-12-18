<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    18.12.2026
 * Letzte Bearbeitung:  18.12.2026
 * Version:             0.9.9.0
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);

// Projektinterne Team-Elo: ein Ergebnis pro Spiel, unabhängig vom Spielwert.
final class SkatElo
{
    public static function eligible(string $mode, array $protocol): bool
    {
        return $mode === 'bot'
            && ($protocol['status'] ?? '') === 'finished'
            && version_compare($protocol['simulationVersion'] ?? '0', '0.9.9.0', '>=')
            && isset($protocol['auction']['declarer'], $protocol['settlement']['score']);
    }

    public static function calculate(array $before, int $solo, bool $won): array
    {
        if (array_keys($before) !== [0, 1, 2] || $solo < 0 || $solo > 2) {
            throw new InvalidArgumentException('Drei Sitzplätze mit Alleinspieler erforderlich.');
        }
        $team = (array_sum($before) - $before[$solo]) / 2;
        $expected = 1 / (1 + 10 ** (($team - $before[$solo]) / 400));
        // Erst den halben Transfer runden, damit die Summe bei DECIMAL(10,4) erhalten bleibt.
        $half = round(16 * ((int) $won - $expected), 4);
        $after = [];
        foreach ($before as $seat => $rating) {
            $after[] = round($rating + ($seat === $solo ? 2 * $half : -$half), 4);
        }
        return $after;
    }
}
