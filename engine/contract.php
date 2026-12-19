<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    19.12.2026
 * Letzte Bearbeitung:  19.12.2026
 * Version:             0.9.9.3
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/rules.php';

final class SkatContract
{
    public static function announcements(string $mode, bool $hand): array
    {
        if (!in_array($mode, SkatRules::GAMES, true)) {
            return [];
        }
        if ($mode === 'null') {
            return ['none', 'ouvert'];
        }
        return $hand ? ['none', 'schneider', 'schwarz', 'ouvert'] : ['none'];
    }

    public static function nullValue(bool $hand, string $announcement): int
    {
        return $announcement === 'ouvert' ? ($hand ? 59 : 46) : ($hand ? 35 : 23);
    }

    // Handstatus kommt allein aus der Sitzung. Die alten einfachen Moduswerte bleiben gültig.
    public static function choices(bool $hand, int $bid): array
    {
        $choices = [];
        foreach (SkatRules::GAMES as $mode) {
            foreach (self::announcements($mode, $hand) as $announcement) {
                $id = $mode . ($announcement === 'none' ? '' : ':' . $announcement);
                $fixed = $mode === 'null' ? self::nullValue($hand, $announcement) : null;
                $choices[$id] = [
                    'mode' => $mode,
                    'hand' => $hand,
                    'announcement' => $announcement,
                    'fixed' => $fixed,
                    'allowed' => $fixed === null || $bid <= $fixed,
                ];
            }
        }
        return $choices;
    }
}
