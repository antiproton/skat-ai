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
ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
require_once __DIR__ . '/../database/ionos_probe.php';

try {
    $allowed = skatTestAccess($_SERVER) && SkatDatabase::testPageEnabled();
} catch (Throwable $exception) {
    $allowed = false;
}
if (!$allowed) {
    http_response_code(404);
    exit;
}
session_name('SKATTESTID');
if (!session_start([
    'cookie_secure' => true, 'cookie_httponly' => true, 'cookie_samesite' => 'Strict',
    'use_only_cookies' => true, 'use_strict_mode' => true,
])) {
    http_response_code(503);
    exit;
}
$config = require __DIR__ . '/../config.php';
$en = ($_GET['lang'] ?? 'de') === 'en';
$t = static fn(string $de, string $eng): string => $en ? $eng : $de;
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = skatTestAction($_POST, $_SESSION['token'] ?? '');
    if ($action === null) {
        http_response_code(403);
        exit;
    }
    unset($_SESSION['token']);
    $_SESSION['report'] = skatTestRun($action);
    session_write_close();
    header('Location: ./?lang=' . ($en ? 'en' : 'de'), true, 303);
    exit;
}
$_SESSION['token'] ??= bin2hex(random_bytes(32));
$token = $_SESSION['token'];
$report = $_SESSION['report'] ?? null;
session_write_close();
$labels = [
    'php' => 'PHP / PDO',
    'connect' => $t('Datenbankverbindung', 'Database connection'),
    'server' => $t('Serverversion und JSON', 'Server version and JSON'),
    'schema' => $t('InnoDB-Tabellen', 'InnoDB tables'),
    'bots' => $t('Elo von Bot 1 bis 3', 'Bot 1–3 ratings'),
    'elo' => $t('Elo, Statistik, Dublettenschutz und Rollback', 'Elo, statistics, duplicate protection and rollback'),
];
?>
<!doctype html>
<html lang="<?= $en ? 'en' : 'de' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Web Skat AI · IONOS</title>
    <style>
        body { margin:0; background:#eff5f1; color:#183e31; font:16px/1.5 system-ui,sans-serif; }
        main { max-width:680px; margin:5vh auto; padding:24px; }
        nav,form { display:flex; gap:12px; flex-wrap:wrap; align-items:center; }
        nav strong { margin-right:auto; }
        h1 { line-height:1.15; margin:32px 0 16px; }
        a { color:#155942; }
        button { padding:12px 18px; border:1px solid #155942; border-radius:8px; background:#155942; color:white; font:inherit; cursor:pointer; }
        button + button { color:#155942; background:white; }
        section { margin-top:28px; padding:20px; background:white; border-radius:12px; }
        h2 { margin:0; font-size:1.25rem; }
        li { padding:8px 0; }
        .error { color:#932b24; }
        small { display:block; margin-top:14px; }
    </style>
</head>
<body>
<main>
    <nav><strong>Web Skat AI · <?= $escape($config['version']) ?></strong>
        <a href="?lang=de">Deutsch</a><a href="?lang=en">English</a>
    </nav>
    <h1><?= $t('IONOS-Systemtest', 'IONOS system test') ?></h1>
    <p><?= $t('Prüfe zuerst die Verbindung, die fünf Tabellen und die drei Bots. Der separate Elo-Test schreibt ausschließlich in temporäre Tabellen.', 'Check the connection, five tables and three bots first. The separate Elo test writes only to temporary tables.') ?></p>
    <form method="post">
        <input type="hidden" name="token" value="<?= $escape($token) ?>">
        <button name="action" value="read"><?= $t('Lesetest starten', 'Run read test') ?></button>
        <button name="action" value="elo"><?= $t('Elo-Test starten', 'Run Elo test') ?></button>
    </form>
    <?php if ($report !== null): ?>
    <section>
        <h2><?= $report['error'] === null ? $t('Test bestanden', 'Test passed') : $t('Test abgebrochen', 'Test stopped') ?></h2>
        <ul>
            <?php foreach ($report['steps'] as $key => $detail): ?>
            <li>✓ <?= $escape($labels[$key]) ?> <?= $detail === '' ? '' : ' · ' . $escape($detail) ?></li>
            <?php endforeach; ?>
            <?php if ($report['error'] !== null): ?>
            <li class="error"><?= $t('Fehler bei', 'Failed at') ?> <?= $escape($labels[$report['error']]) ?></li>
            <?php endif; ?>
        </ul>
        <small><?= $report['ms'] ?> ms · <?= $report['queries'] ?> / <?= $report['budget'] ?? '–' ?> <?= $t('logische SQL-Abfragen pro Verbindung', 'logical queries per connection') ?></small>
    </section>
    <?php endif; ?>
</main>
</body>
</html>
