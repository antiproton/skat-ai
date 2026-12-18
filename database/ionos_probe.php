<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    18.12.2026
 * Letzte Bearbeitung:  18.12.2026
 * Version:             0.9.9.2
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/connection.php';

// Nur serverseitig gesetzte Authentifizierungsdaten berücksichtigen.
function skatTestAccess(array $server): bool
{
    $https = $server['HTTPS'] ?? '';
    if (!is_string($https) || !in_array(strtolower($https), ['on', '1'], true)) {
        return false;
    }
    // IONOS gibt den angemeldeten Benutzer nach interner Weiterleitung mit Präfix weiter.
    foreach (['REMOTE_USER', 'REDIRECT_REMOTE_USER'] as $key) {
        $user = $server[$key] ?? null;
        if (is_string($user) && trim($user) !== '') {
            return true;
        }
    }
    return false;
}

function skatTestAction(array $post, string $token): ?string
{
    if ($token === '' || !is_string($post['token'] ?? null) || !hash_equals($token, $post['token'])) {
        return null;
    }
    return in_array($post['action'] ?? null, ['read', 'elo'], true) ? $post['action'] : null;
}

function skatTestRun(string $action): array
{
    $start = hrtime(true);
    $db = null;
    $steps = [];
    $stage = 'php';
    $error = null;
    try {
        if (PHP_VERSION_ID < 80028 || !extension_loaded('pdo_mysql')) {
            throw new RuntimeException();
        }
        $steps['php'] = PHP_VERSION . ' · PDO MySQL';
        $stage = 'connect';
        $db = SkatDatabase::connect();
        $steps['connect'] = '';
        if ($action === 'read') {
            $stage = 'server';
            $server = $db->query('SELECT VERSION() AS version, JSON_VALID(?) AS json_ok', ['{}'])->fetch();
            if ((int) $server['json_ok'] !== 1) {
                throw new RuntimeException();
            }
            $steps['server'] = $server['version'];
            $stage = 'schema';
            $tables = $db->query(
                "SELECT TABLE_NAME FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND ENGINE = 'InnoDB'
                 AND TABLE_NAME IN ('strategies','players','bot_ratings','games','elo_history')"
            )->fetchAll(PDO::FETCH_COLUMN);
            if (count($tables) !== 5) {
                throw new RuntimeException();
            }
            $steps['schema'] = '5 / 5';
            $stage = 'bots';
            $bots = $db->query(
                "SELECT p.code, r.elo FROM players p JOIN bot_ratings r ON r.player_id = p.id
                 WHERE p.kind = 'bot' AND p.code IN ('bot-1','bot-2','bot-3') ORDER BY p.code"
            )->fetchAll();
            if (array_column($bots, 'code') !== ['bot-1','bot-2','bot-3']) {
                throw new RuntimeException();
            }
            $steps['bots'] = implode(' · ', array_column($bots, 'elo'));
        } elseif ($action === 'elo') {
            $stage = 'elo';
            require_once __DIR__ . '/elo_probe.php';
            skatProbeElo($db);
            $steps['elo'] = '';
        } else {
            throw new InvalidArgumentException();
        }
    } catch (Throwable $exception) {
        // Keine SQL-Texte, Pfade, Anmeldedaten oder Rohfehler im Webbericht.
        $error = $stage;
    }
    return [
        'steps' => $steps,
        'error' => $error,
        'queries' => $db ? $db->used() : 0,
        'budget' => $db ? $db->limit() : null,
        'ms' => round((hrtime(true) - $start) / 1000000, 1),
    ];
}
