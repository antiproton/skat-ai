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
require_once __DIR__ . '/../engine/elo.php';
require_once __DIR__ . '/connection.php';

// Nur innerhalb der gemeinsamen Transaktion nach erfolgreichem Partie-INSERT aufrufen.
function skatUpdateElo(SkatDatabase $db, string $gameId, int $solo, bool $won): array
{
    $rows = $db->query(
        "SELECT r.player_id, p.code, r.elo
         FROM bot_ratings r JOIN players p ON p.id = r.player_id
         WHERE p.kind = 'bot' AND p.code IN ('bot-1','bot-2','bot-3')
         ORDER BY p.code FOR UPDATE"
    )->fetchAll();
    if (array_column($rows, 'code') !== ['bot-1', 'bot-2', 'bot-3']) {
        throw new RuntimeException('Bot-Wertungen unvollständig.');
    }
    $before = array_map('floatval', array_column($rows, 'elo'));
    $after = SkatElo::calculate($before, $solo, $won);
    $history = [];
    foreach ($rows as $seat => $row) {
        array_push($history, $gameId, $row['player_id'], $before[$seat], $after[$seat]);
    }
    $db->query(
        'INSERT INTO elo_history (game_id,player_id,rating_before,rating_after)
         VALUES (?,?,?,?), (?,?,?,?), (?,?,?,?)',
        $history
    );
    // Sieg und Niederlage aus dem Ergebnis ermitteln, auch bei gerundeter Änderung von null.
    $updated = $db->query(
        'UPDATE bot_ratings r JOIN elo_history h ON h.player_id = r.player_id
         SET r.elo = h.rating_after, r.games_played = r.games_played + 1,
             r.wins = r.wins + IF(r.player_id = ?, ?, ?),
             r.losses = r.losses + IF(r.player_id = ?, ?, ?)
         WHERE h.game_id = ?',
        [$rows[$solo]['player_id'], (int) $won, (int) !$won,
         $rows[$solo]['player_id'], (int) !$won, (int) $won, $gameId]
    );
    if ($updated->rowCount() !== 3) {
        throw new RuntimeException('Unvollständige Elo-Aktualisierung.');
    }
    return ['before' => $before, 'after' => $after];
}
