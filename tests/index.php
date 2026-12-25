<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  25.12.2026
 * Version:             0.9.9.15
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

declare(strict_types=1);

// Testausführung ausschließlich auf dem lokalen Windows-Testsystem.
if (PHP_OS_FAMILY !== 'Windows' || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Nur lokal unter Windows verfügbar.');
}

$config = require __DIR__ . '/../config.php';

require_once __DIR__ . '/../storage/files.php';
skatStartSession();
$_SESSION['test_token'] ??= bin2hex(random_bytes(32));
$files = glob(__DIR__ . '/*_test.php') ?: [];
$results = [];
$error = '';
$quick = ($_POST['profile'] ?? 'quick') !== 'full';
$start = hrtime(true);
$php = 'C:/xampp/php83/php.exe';
if (!is_file($php)) {
    $php = 'C:/xampp/php/php.exe';
}
if (!is_file($php)) {
    $php = PHP_BINDIR . DIRECTORY_SEPARATOR . 'php.exe';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['test_token'], (string) ($_POST['token'] ?? ''))) {
        http_response_code(403);
        exit('Ungültiges Token.');
    }

    if (!function_exists('proc_open')) {
        $error = 'proc_open ist in der Apache-PHP-Konfiguration deaktiviert.';
    } elseif (!is_file($php)) {
        $error = 'PHP-CLI nicht gefunden: ' . $php;
    } else {
        session_write_close();
        foreach ($files as $file) {
            $begin = hrtime(true);
            $command = [$php, $file];
            if ($quick) {
                $command[] = '--quick';
            }

            // Temporäre Datei vermeidet blockierende Ausgabepipes.
            $logPath = skatDataPath() . '/test-' . bin2hex(random_bytes(12)) . '.tmp';
            $output = fopen($logPath, 'x+b');
            if ($output === false) {
                $error = 'Temporäre Datei konnte nicht erstellt werden.';
                break;
            }
            $process = proc_open($command, [0 => ['pipe', 'r'], 1 => $output, 2 => $output], $pipes, __DIR__, null, ['bypass_shell' => true]);
            if (!is_resource($process)) {
                fclose($output);
                unlink($logPath);
                $error = 'Testprozess konnte nicht gestartet werden.';
                break;
            }
            fclose($pipes[0]);
            $timeout = false;
            do {
                $status = proc_get_status($process);
                if (!$status['running']) {
                    break;
                }
                if (hrtime(true) - $begin > 20000000000) {
                    $timeout = true;
                    proc_terminate($process);
                    break;
                }
                usleep(10000);
            } while (true);
            proc_close($process);
            rewind($output);
            $log = stream_get_contents($output);
            fclose($output);
            unlink($logPath);
            $results[] = [
                'name' => basename($file),
                'ok' => !$timeout && $status['exitcode'] === 0,
                'time' => (hrtime(true) - $begin) / 1000000,
                'log' => ($timeout ? "Zeitlimit überschritten.\n" : '') . $log,
            ];
        }
    }
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$total = (hrtime(true) - $start) / 1000000;
$passed = count(array_filter($results, static fn(array $r): bool => $r['ok']));
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Web Skat AI – Testzentrale</title>
<style>
body { font: 16px system-ui, sans-serif; max-width: 1000px; margin: 30px auto; padding: 0 16px; color: #222; }
button { padding: 10px 16px; margin: 4px; cursor: pointer; }
table { width: 100%; border-collapse: collapse; margin-top: 20px; }
th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
.ok { color: #176b38; } .fail { color: #b42318; }
pre { white-space: pre-wrap; overflow-wrap: anywhere; background: #f3f3f3; padding: 12px; }
</style>
</head>
<body>
<h1>Web Skat AI – Testzentrale</h1>
<p><strong>Version <?= h($config['version']) ?></strong></p>
<p><?= count($files) ?> automatisch erkannte Testmodule.</p>
<form method="post">
<input type="hidden" name="token" value="<?= h($_SESSION['test_token']) ?>">
<button name="profile" value="quick">Schnelltest starten</button>
<button name="profile" value="full">Vollständigen Test starten</button>
</form>
<p>Schnelltest: reduzierte Zufallsstichprobe. Volltest: ursprünglicher Prüfumfang.</p>
<?php if ($error !== ''): ?>
<p class="fail"><?= h($error) ?></p>
<?php endif; ?>
<?php if ($results): ?>
<h2><?= $quick ? 'Schnelltest' : 'Vollständiger Test' ?></h2>
<p><?= $passed ?> / <?= count($files) ?> Module bestanden · <?= number_format($total / 1000, 3, ',', '.') ?> Sekunden</p>
<table>
<thead><tr><th>Testmodul</th><th>Ergebnis</th><th>Laufzeit</th></tr></thead>
<tbody>
<?php foreach ($results as $result): ?>
<tr><td><?= h($result['name']) ?></td><td class="<?= $result['ok'] ? 'ok' : 'fail' ?>"><?= $result['ok'] ? 'Bestanden' : 'Fehler' ?></td><td><?= number_format($result['time'], 1, ',', '.') ?> ms</td></tr>
<tr><td colspan="3"><details <?= $result['ok'] ? '' : 'open' ?>><summary>Testprotokoll</summary><pre><?= h($result['log']) ?></pre></details></td></tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>
<p><a href="../index.php">Zurück zum Spiel</a></p>
</body>
</html>
