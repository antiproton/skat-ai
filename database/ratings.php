<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    17.12.2026
 * Letzte Bearbeitung:  17.12.2026
 * Version:             0.9.8.1
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/connection.php';

// Ein Lesezugriff je neuer Partie; auch Fehler werden für diese Partie gespeichert.
function skatRatingSnapshot(string $gameId, string $mode): array
{
    $key = 'skat_rating_snapshot_' . $mode;
    if (($_SESSION[$key]['game'] ?? null) === $gameId) {
        return $_SESSION[$key]['ratings'];
    }
    $ratings = [null, null, null];
    try {
        $db = SkatDatabase::connect();
        $rows = $db->query(
            'SELECT p.code, r.elo FROM players p JOIN bot_ratings r ON r.player_id=p.id
             WHERE p.code IN (?,?,?)',
            ['bot-1', 'bot-2', 'bot-3']
        )->fetchAll();
        foreach ($rows as $row) {
            $index = (int) substr($row['code'], 4) - 1;
            if ($index >= 0 && $index < 3 && is_numeric($row['elo'])) {
                $ratings[$index] = (int) round((float) $row['elo']);
            }
        }
    } catch (Throwable $e) {
        // Spielbetrieb bleibt auch ohne Datenbank verfügbar; keine Zugangsdaten ausgeben.
    }
    $_SESSION[$key] = ['game' => $gameId, 'ratings' => $ratings];
    return $ratings;
}

function skatRatingLabel(?int $rating): string
{
    return 'Elo ' . ($rating === null ? '–' : (string) $rating);
}
