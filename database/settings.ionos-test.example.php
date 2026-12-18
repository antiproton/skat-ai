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
// Als settings.ionos-test.php außerhalb aller Webfreigaben ablegen.
// Ausschließlich die Zugangsdaten der separaten Testdatenbank verwenden.
return [
    'host' => '',
    'port' => 3306,
    'database' => '',
    'username' => '',
    'password' => '',
    'max_queries_per_run' => 20,
    'enable_game_writes' => false,
    'enable_ionos_tests' => false,
];
