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
// Separater CLI-Test mit verbindungslokalen Tabellen, ohne Änderungen am Archiv.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/games.php';

try {
    $db = SkatDatabase::connect();
    // Erst nach erfolgreichem Anlegen ALLER Schatten-Tabellen Daten schreiben.
    $db->query("CREATE TEMPORARY TABLE players (
        id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
        code VARCHAR(64) NOT NULL UNIQUE,
        display_name VARCHAR(100) NOT NULL,
        kind ENUM('human','bot') NOT NULL,
        strategy_id SMALLINT UNSIGNED NULL
    ) ENGINE=InnoDB");
    $db->query("CREATE TEMPORARY TABLE bot_ratings (
        player_id BIGINT UNSIGNED PRIMARY KEY,
        elo DECIMAL(10,4) NOT NULL DEFAULT 1000,
        games_played INT UNSIGNED NOT NULL DEFAULT 0,
        wins INT UNSIGNED NOT NULL DEFAULT 0,
        losses INT UNSIGNED NOT NULL DEFAULT 0,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    $db->query("CREATE TEMPORARY TABLE games (
        id CHAR(24) CHARACTER SET ascii PRIMARY KEY,
        program_version VARCHAR(32) NOT NULL,
        mode VARCHAR(16) NULL,
        declarer TINYINT UNSIGNED NULL,
        bid SMALLINT UNSIGNED NOT NULL,
        score INT NULL,
        protocol_json LONGTEXT NOT NULL CHECK (JSON_VALID(protocol_json)),
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX games_created (created_at)
    ) ENGINE=InnoDB");
    $db->query("CREATE TEMPORARY TABLE elo_history (
        game_id CHAR(24) CHARACTER SET ascii NOT NULL,
        player_id BIGINT UNSIGNED NOT NULL,
        rating_before DECIMAL(10,4) NOT NULL,
        rating_after DECIMAL(10,4) NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (game_id, player_id)
    ) ENGINE=InnoDB");
    $db->query("INSERT INTO players (id,code,display_name,kind) VALUES
        (7,'bot-1','Bot 1','bot'),(3,'bot-2','Bot 2','bot'),(9,'bot-3','Bot 3','bot')");
    $db->query('INSERT INTO bot_ratings (player_id) VALUES (7),(3),(9)');
    $record = [str_repeat('a', 24), '0.9.9.0', 'bot', 1, 18, -36, '{}'];
    $first = skatWriteGame($record, true, $db);
    $second = skatWriteGame($record, true, $db);
    if ($first !== $second || $first['after'] !== [1008.0, 984.0, 1008.0]) {
        throw new RuntimeException('Wiederholung fehlerhaft.');
    }
    $rows = $db->query('SELECT player_id, elo, games_played, wins, losses FROM bot_ratings ORDER BY player_id')->fetchAll();
    if (count($rows) !== 3) {
        throw new RuntimeException('Bot-Anzahl fehlerhaft.');
    }
    foreach ($rows as $row) {
        $lost = (int) $row['player_id'] === 3;
        if ((int) $row['games_played'] !== 1 || (int) $row['wins'] !== (int) !$lost
            || (int) $row['losses'] !== (int) $lost || (float) $row['elo'] !== ($lost ? 984.0 : 1008.0)) {
            throw new RuntimeException('Statistik fehlerhaft.');
        }
    }
    // Einen fehlenden Bot simulieren und die Rücknahme des Partie-INSERT prüfen.
    $db->query('DELETE FROM bot_ratings WHERE player_id = 9');
    $record[0] = str_repeat('b', 24);
    $failed = false;
    try {
        skatWriteGame($record, true, $db);
    } catch (RuntimeException $error) {
        $failed = $error->getMessage() === 'Bot-Wertungen unvollständig.';
    }
    $counts = $db->query('SELECT (SELECT COUNT(*) FROM games) AS games_total,
        (SELECT COUNT(*) FROM elo_history) AS history_total')->fetch();
    if (!$failed || (int) $counts['games_total'] !== 1 || (int) $counts['history_total'] !== 3) {
        throw new RuntimeException('Rollback fehlerhaft.');
    }
    echo "OK: Elo, Statistik, Historie, Dublettenschutz und Rollback\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Elo-Test fehlgeschlagen. Konfiguration, Schema, TEMPORARY TABLES und Abfragebudget prüfen.\n");
    exit(1);
}
