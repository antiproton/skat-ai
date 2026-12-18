<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    17.12.2026
 * Letzte Bearbeitung:  18.12.2026
 * Version:             0.9.9.1
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);

final class SkatDatabase
{
    private PDO $pdo;
    private int $used = 0;
    private int $limit;

    private static function configPath(): string
    {
        // Die Testkopie darf niemals auf die normale Konfiguration zurückfallen.
        if (basename(dirname(__DIR__)) === 'skat-ai-test') {
            return getenv('SKAT_TEST_DB_CONFIG') ?: dirname(__DIR__, 3) . '/skat-private/settings.ionos-test.php';
        }
        return getenv('SKAT_DB_CONFIG') ?: dirname(__DIR__, 3) . '/skat-private/settings.local.php';
    }

    public static function testPageEnabled(): bool
    {
        if (basename(dirname(__DIR__)) !== 'skat-ai-test' || !is_file(self::configPath())) {
            return false;
        }
        $config = require self::configPath();
        return is_array($config) && ($config['enable_ionos_tests'] ?? false) === true;
    }

    // Lokaler Windows-Testbetrieb standardmäßig erlaubt. Auf IONOS erst
    // nach Prüfung der Vertragsgrenzen in der privaten Konfiguration freigeben.
    public static function gameWritesEnabled(): bool
    {
        $local = PHP_OS_FAMILY === 'Windows'
            && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
        $path = self::configPath();
        if (!is_file($path)) {
            return $local;
        }
        $config = require $path;
        if (!is_array($config)) {
            throw new RuntimeException('Datenbankkonfiguration ungültig.');
        }
        return ($config['enable_game_writes'] ?? $local) === true;
    }

    public static function connect(): self
    {
        $path = self::configPath();
        if (!is_file($path)) {
            throw new RuntimeException('Private Datenbankkonfiguration fehlt.');
        }
        $config = require $path;
        if (!is_array($config) || !isset($config['host'], $config['port'], $config['database'], $config['username'], $config['password'])) {
            throw new RuntimeException('Datenbankkonfiguration ungültig.');
        }
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $config['host'], $config['port'], $config['database']);
        $pdo = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_PERSISTENT => false,
            PDO::ATTR_TIMEOUT => 3,
        ]);
        return new self($pdo, (int)($config['max_queries_per_run'] ?? 20));
    }

    private function __construct(PDO $pdo, int $limit)
    {
        if ($limit < 1 || $limit > 1000) {
            throw new InvalidArgumentException('Ungültiges Anfragebudget.');
        }
        $this->pdo = $pdo;
        $this->limit = $limit;
    }

    public function query(string $sql, array $parameters = []): PDOStatement
    {
        if ($this->used >= $this->limit) {
            throw new RuntimeException('SQL-Anfragebudget ausgeschöpft.');
        }
        $this->used++;
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        return $statement;
    }

    public function transaction(callable $work): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $work();
            $this->pdo->commit();
            return $result;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function used(): int
    {
        return $this->used;
    }

    public function limit(): int
    {
        return $this->limit;
    }
}
