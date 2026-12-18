<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    18.12.2026
 * Letzte Bearbeitung:  18.12.2026
 * Version:             0.9.9.1
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
// Separater CLI-Test mit verbindungslokalen Tabellen, ohne Änderungen am Archiv.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/elo_probe.php';

try {
    $db = SkatDatabase::connect();
    skatProbeElo($db);
    echo "OK: Elo, Statistik, Historie, Dublettenschutz und Rollback\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Elo-Test fehlgeschlagen. Konfiguration, Schema, TEMPORARY TABLES und Abfragebudget prüfen.\n");
    exit(1);
}
