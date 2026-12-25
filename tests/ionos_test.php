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
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../storage/ionos_probe.php';

$server = ['REMOTE_USER' => 'test', 'HTTPS' => 'on'];
if (!skatTestAccess($server)
    || skatTestAccess(['HTTPS' => 'off'] + $server)
    || skatTestAccess(['HTTPS' => 'on', 'HTTP_REMOTE_USER' => 'test'])
    || skatTestAccess(['REMOTE_USER' => 'test', 'HTTP_X_FORWARDED_PROTO' => 'https'])) {
    throw new RuntimeException('Zugangsprüfung fehlgeschlagen.');
}
echo "OK: HTTPS und serverseitige Anmeldung\n";
$redirect = ['HTTPS' => 'on', 'REDIRECT_REMOTE_USER' => 'test'];
if (!skatTestAccess($redirect)
    || !skatTestAccess(['REMOTE_USER' => ''] + $redirect)
    || skatTestAccess(['HTTPS' => 'off'] + $redirect)
    || skatTestAccess(['HTTPS' => 'on'])
    || skatTestAccess(['REDIRECT_REMOTE_USER' => '   '] + $redirect)
    || skatTestAccess(['REDIRECT_REMOTE_USER' => ['test']] + $redirect)
    || skatTestAccess(['HTTPS' => 'on', 'HTTP_REDIRECT_REMOTE_USER' => 'test'])
    || skatTestAccess(['HTTPS' => 'on', 'REDIRECT_HTTP_REMOTE_USER' => 'test'])) {
    throw new RuntimeException('IONOS-Zugangsprüfung fehlgeschlagen.');
}
echo "OK: IONOS-Anmeldung und Abweisung ungültiger Angaben\n";
$token = bin2hex(random_bytes(32));
$post = ['token' => $token, 'action' => 'read'];
if (skatTestAction($post, $token) !== 'read'
    || skatTestAction(['action' => 'elo'] + $post, $token) !== 'elo'
    || skatTestAction(['action' => 'other'] + $post, $token) !== null
    || skatTestAction(['token' => []] + $post, $token) !== null
    || skatTestAction($post, '') !== null
    || skatTestAction($post, 'wrong') !== null) {
    throw new RuntimeException('Ungültige Testanforderung akzeptiert.');
}
echo "OK: Formulartoken und Aktionsauswahl\n";

$report = skatTestRun('elo');
if ($report['error'] !== null || !isset($report['steps']['elo'])) {
    throw new RuntimeException('Datei-Elo-Test fehlgeschlagen.');
}
echo "OK: Dateispeicher, Elo, Statistik und Dublettenschutz\n";
