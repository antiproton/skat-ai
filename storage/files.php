<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    25.12.2026
 * Letzte Bearbeitung:  25.12.2026
 * Version:             0.9.9.15
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/../engine/elo.php';

function skatDataPath(): string
{
    $root = dirname(__DIR__) . '/data';
    if (trim((string) @file_get_contents($root . '/.htaccess')) !== 'Require all denied') {
        throw new RuntimeException('Zugriffsschutz für data fehlt.');
    }
    return $root;
}

// Freigaben gelten nur für diese Installation und werden nicht synchronisiert.
function skatTestPageEnabled(): bool
{
    return basename(dirname(__DIR__)) === 'skat-ai-test' && is_file(skatDataPath() . '/enable-tests');
}

function skatGameWritesEnabled(): bool
{
    $root = skatDataPath();
    $local = PHP_OS_FAMILY === 'Windows'
        && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    return !is_file($root . '/disable-writes') && ($local || is_file($root . '/enable-writes'));
}

function skatDirectory(string $path): string
{
    if (!is_dir($path) && !@mkdir($path, 0700) && !is_dir($path)) {
        throw new RuntimeException('Datenordner nicht verfügbar.');
    }
    return $path;
}

function skatStartSession(array $options = []): void
{
    try {
        $path = skatDirectory(skatDataPath() . '/sessions');
        if (is_writable($path) && @session_start([
            'save_handler' => 'files', 'save_path' => $path,
            'use_only_cookies' => true, 'use_strict_mode' => true,
            'cookie_httponly' => true, 'gc_probability' => 1, 'gc_divisor' => 100,
        ] + $options) && session_save_path() === $path) {
            return;
        }
    } catch (Throwable $error) {
        // Keine internen Pfade im Browser ausgeben.
    }
    http_response_code(503);
    exit('data/ prüfen · Check data/');
}

final class SkatFiles
{
    private string $root;

    public function __construct(bool $test = false)
    {
        $this->root = skatDataPath();
        if ($test) {
            $this->root = skatDirectory($this->root . '/test-' . bin2hex(random_bytes(12)));
        }
    }

    private function read(string $path): array
    {
        return json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    // Niemals eine teilweise geschriebene Datei veröffentlichen.
    private function write(string $path, array $value): void
    {
        $json = json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $temp = $this->root . '/write.tmp';
        try {
            if (file_put_contents($temp, $json) !== strlen($json) || !rename($temp, $path)) {
                throw new RuntimeException('Schreiben fehlgeschlagen.');
            }
        } finally {
            if (is_file($temp)) {
                unlink($temp);
            }
        }
    }

    private function gamePath(string $id): string
    {
        if (!preg_match('/\A[0-9a-f]{24}\z/', $id)) {
            throw new InvalidArgumentException('Ungültige Partie-ID.');
        }
        return skatDirectory($this->root . '/games') . '/' . $id . '.json';
    }

    // Nach Abbruch dieselben Endwerte erneut schreiben, niemals nochmals werten.
    private function recover(): void
    {
        $path = $this->root . '/pending.json';
        if (is_file($path)) {
            $entry = $this->read($path);
            $this->write($this->gamePath($entry['protocol']['gameId']), $entry);
            $this->write($this->root . '/ratings.json', $entry['stats']);
            if (!unlink($path)) {
                throw new RuntimeException('Abschluss fehlgeschlagen.');
            }
        }
    }

    private function locked(callable $work): array
    {
        $lock = @fopen($this->root . '/storage.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX)) {
            throw new RuntimeException('Dateisperre fehlt.');
        }
        try {
            clearstatcache();
            $this->recover();
            $path = $this->root . '/ratings.json';
            $stats = is_file($path) ? $this->read($path) : [
                'elo' => [1000, 1000, 1000], 'games' => 0,
                'wins' => [0, 0, 0], 'losses' => [0, 0, 0],
            ];
            foreach (['elo', 'wins', 'losses'] as $key) {
                if (array_keys($stats[$key]) !== [0, 1, 2] || count(array_filter($stats[$key], 'is_numeric')) !== 3) {
                    throw new RuntimeException('Ungültige Statistik.');
                }
            }
            if (!is_int($stats['games']) || $stats['games'] < 0) {
                throw new RuntimeException('Ungültiger Spielzähler.');
            }
            return $work($stats);
        } finally {
            fclose($lock);
        }
    }

    public function stats(): array
    {
        return $this->locked(static fn(array $stats): array => $stats);
    }

    public function save(array $record, bool $rated): ?array
    {
        [$id, , , $solo, , $score, $json] = $record;
        $protocol = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if ($protocol['gameId'] !== $id) {
            throw new InvalidArgumentException('Abweichende Partie-ID.');
        }
        $entry = $this->locked(function (array $stats) use ($id, $protocol, $rated, $solo, $score): array {
            $path = $this->gamePath($id);
            if (is_file($path)) {
                return $this->read($path);
            }
            $entry = ['savedAt' => gmdate('c'), 'protocol' => $protocol, 'elo' => null];
            if (!$rated) {
                $this->write($path, $entry);
                return $entry;
            }
            $before = $stats['elo'];
            $stats['elo'] = SkatElo::calculate($before, $solo, $score > 0);
            $stats['games']++;
            foreach ([0, 1, 2] as $seat) {
                $won = ($seat === $solo) === ($score > 0);
                $stats[$won ? 'wins' : 'losses'][$seat]++;
            }
            $entry['elo'] = ['before' => $before, 'after' => $stats['elo']];
            $entry['stats'] = $stats;
            $this->write($this->root . '/pending.json', $entry);
            $this->recover();
            return $entry;
        });
        return $entry['elo'];
    }

    public function removeTestData(): void
    {
        if (!str_starts_with($this->root, skatDataPath() . '/test-')) {
            throw new LogicException('Kein Testverzeichnis.');
        }
        foreach (glob($this->root . '/games/*.json') as $path) {
            unlink($path);
        }
        if (is_dir($this->root . '/games')) {
            rmdir($this->root . '/games');
        }
        foreach (glob($this->root . '/*') as $path) {
            unlink($path);
        }
        rmdir($this->root);
    }
}
