<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    17.12.2026
 * Letzte Bearbeitung:  25.12.2026
 * Version:             0.9.9.15
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/files.php';

// Ein Lesezugriff je neuer Partie; auch Fehler werden für diese Partie gespeichert.
function skatRatingSnapshot(string $gameId, string $mode): array
{
    $key = 'skat_rating_snapshot_' . $mode;
    if (($_SESSION[$key]['game'] ?? null) === $gameId) {
        return $_SESSION[$key]['ratings'];
    }
    $ratings = [null, null, null];
    try {
        $ratings = array_map(static fn($elo): int => (int) round($elo), (new SkatFiles())->stats()['elo']);
    } catch (Throwable $e) {
        // Spielbetrieb bleibt auch ohne Wertungen verfügbar; keine Zugangsdaten ausgeben.
    }
    $_SESSION[$key] = ['game' => $gameId, 'ratings' => $ratings];
    return $ratings;
}

function skatRatingLabel(?int $rating): string
{
    return 'Elo ' . ($rating === null ? '–' : (string) $rating);
}
