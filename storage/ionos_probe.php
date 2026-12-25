<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    18.12.2026
 * Letzte Bearbeitung:  25.12.2026
 * Version:             0.9.9.15
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/files.php';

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
    $steps = [];
    $stage = 'php';
    $error = null;
    try {
        if (PHP_VERSION_ID < 80028) {
            throw new RuntimeException();
        }
        $steps['php'] = PHP_VERSION;
        $stage = 'files';
        $files = new SkatFiles($action === 'elo');
        $steps['files'] = 'data/';
        if ($action === 'read') {
            $stage = 'bots';
            $steps['bots'] = implode(' · ', $files->stats()['elo']);
        } elseif ($action === 'elo') {
            $stage = 'elo';
            try {
                $id = bin2hex(random_bytes(12));
                $record = [$id, 'test', 'bot', 0, 18, 18, json_encode(['gameId' => $id], JSON_THROW_ON_ERROR)];
                $first = $files->save($record, true);
                $second = $files->save($record, true);
                $stats = $files->stats();
                if ($first != $second || $stats['games'] !== 1 || $stats['elo'] != [1016, 992, 992]
                    || $stats['wins'] !== [1, 0, 0] || $stats['losses'] !== [0, 1, 1]) {
                    throw new RuntimeException();
                }
            } finally {
                $files->removeTestData();
            }
            $steps['elo'] = '';
        } else {
            throw new InvalidArgumentException();
        }
    } catch (Throwable $exception) {
        $error = $stage;
    }
    return [
        'steps' => $steps,
        'error' => $error,
        'ms' => round((hrtime(true) - $start) / 1000000, 1),
    ];
}
