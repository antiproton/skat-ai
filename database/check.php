<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    17.12.2026
 * Letzte Bearbeitung:  17.12.2026
 * Version:             0.9.8.0
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
// Nur bewusst über die Kommandozeile ausführen.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/connection.php';

try {
    $db = SkatDatabase::connect();
    $server = $db->query('SELECT VERSION() AS version')->fetch();
    $rows = $db->query(
        'SELECT p.code,p.display_name,r.elo,r.games_played,r.wins,r.losses
         FROM players p JOIN bot_ratings r ON r.player_id=p.id
         WHERE p.code IN (?,?,?) ORDER BY p.code',
        ['bot-1','bot-2','bot-3']
    )->fetchAll();
    if (array_column($rows,'code') !== ['bot-1','bot-2','bot-3']) {
        throw new RuntimeException('Die drei Bot-Datensätze fehlen.');
    }
    echo json_encode([
        'ok'=>true,
        'server'=>$server['version'],
        'bots'=>$rows,
        'logical_queries'=>$db->used(),
        'query_budget'=>$db->limit(),
    ], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR), PHP_EOL;
} catch (Throwable $e) {
    // Keine DSN-, Passwort- oder SQL-Fehlerdetails veröffentlichen.
    fwrite(STDERR, 'Datenbanktest fehlgeschlagen: '.get_class($e).PHP_EOL);
    exit(1);
}
