<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    17.12.2026
 * Letzte Bearbeitung:  18.12.2026
 * Version:             0.9.8.2
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
// Als settings.local.php außerhalb der Webfreigabe speichern.
// Pfad über SKAT_DB_CONFIG setzen oder lokale Standarddatei verwenden.
return [
    'host' => '127.0.0.1',
    'port' => 3307,
    'database' => 'skat_ai',
    'username' => 'skat_ai',
    'password' => '',
    'max_queries_per_run' => 20,
    // Optional: Standard ist nur Windows/Loopback. IONOS erst nach Limitprüfung.
    // 'enable_game_writes' => true,
];
