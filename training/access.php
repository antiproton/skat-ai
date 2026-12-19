<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    19.12.2026
 * Letzte Bearbeitung:  19.12.2026
 * Version:             0.9.9.4
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);

require_once __DIR__ . '/../database/ionos_probe.php';

function skatTrainingAllowed(array $server): bool
{
    if (basename(dirname(__DIR__)) === 'skat-ai-test') {
        try {
            return skatTestAccess($server) && SkatDatabase::testPageEnabled();
        } catch (Throwable $error) {
            return false;
        }
    }

    return PHP_OS_FAMILY === 'Windows'
        && in_array($server['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}
