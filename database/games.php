<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    18.12.2026
 * Letzte Bearbeitung:  18.12.2026
 * Version:             0.9.8.2
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/connection.php';

// Eine stabile 96-Bit-ID für bereits vorhandene 128-Bit-Wiedergabe-IDs.
function skatBotStorageId(string $id): string
{
    return substr(hash('sha256', 'bot:' . $id), 0, 24);
}

function skatGameSaveStatus(string $mode, string $id): string
{
    $entry = $_SESSION['skat_saved_game_' . $mode] ?? [];
    return ($entry['id'] ?? null) === $id ? $entry['status'] : 'pending';
}

// Ausschließlich serverseitig erzeugte, abgeschlossene Protokolle annehmen.
function skatGameRecord(string $mode, array $protocol): array
{
    $id = $protocol['gameId'] ?? '';
    $version = $protocol['programVersion'] ?? '';
    $status = $protocol['status'] ?? '';
    if (!in_array($mode, ['bot', 'human'], true)
        || !is_string($id) || !preg_match('/\A[0-9a-f]{24}\z/', $id)
        || !is_string($version) || $version === '' || strlen($version) > 32
        || !in_array($status, ['finished', 'ended', 'passed'], true)
        || ($protocol['hiddenCardsRevealed'] ?? false) !== true) {
        throw new InvalidArgumentException('Ungültiges Abschlussprotokoll.');
    }
    $declarer = $protocol['auction']['winner'] ?? $protocol['auction']['declarer'] ?? null;
    $bid = $protocol['auction']['bid'] ?? 0;
    $score = $protocol['settlement']['score'] ?? null;
    $played = $status !== 'passed';
    if (count($protocol['moves'] ?? []) !== ($played ? 30 : 0)
        || count($protocol['tricks'] ?? []) !== ($played ? 10 : 0)
        || ($declarer !== null && !in_array($declarer, [0, 1, 2], true))
        || !is_int($bid) || $bid < 0 || $bid > 65535
        || ($declarer !== null && (!is_int($score) || !$played || $bid < 18))
        || ($declarer === null && ($score !== null || $bid !== 0))
        || ($played && $declarer === null && ($mode !== 'bot' || $protocol['auction'] !== null))
        || ($played && !in_array($protocol['contract']['mode'] ?? null, ['C', 'S', 'H', 'D', 'grand', 'null'], true))) {
        throw new InvalidArgumentException('Unvollständige Spielabrechnung.');
    }
    return [
        $id, $version, $mode, $declarer, $bid, $score,
        json_encode($protocol, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
    ];
}

// Ein atomarer Schreibzugriff. Der Primärschlüssel verhindert Duplikate;
// ein vorhandenes Ergebnis wird ausdrücklich nicht überschrieben.
function skatWriteGame(array $record): void
{
    $db = SkatDatabase::connect();
    $db->query(
        'INSERT INTO games (id,program_version,mode,declarer,bid,score,protocol_json)
         VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id',
        $record
    );
}

// Pro Modus nur den aktuellen Speicherstatus in der Sitzung halten.
// Nach Fehlern kein automatischer erneuter Zugriff bei jedem Reload.
function skatSaveGame(string $mode, string $id, callable $buildProtocol, bool $retry = false, ?callable $writer = null): string
{
    $status = skatGameSaveStatus($mode, $id);
    if ($status !== 'pending' && !($retry && $status === 'failed')) {
        return $status;
    }
    try {
        if ($writer === null && !SkatDatabase::gameWritesEnabled()) {
            $status = 'disabled';
        } else {
            $protocol = $buildProtocol();
            if (($protocol['gameId'] ?? null) !== $id) {
                throw new LogicException('Abweichende Partie-ID.');
            }
            ($writer ?? 'skatWriteGame')(skatGameRecord($mode, $protocol));
            $status = 'saved';
        }
    } catch (Throwable $e) {
        // Keine Datenbankdetails, Zugangsdaten oder Karten in Fehlermeldungen ausgeben.
        $status = 'failed';
    }
    $_SESSION['skat_saved_game_' . $mode] = ['id' => $id, 'status' => $status];
    return $status;
}

function skatSaveLabel(string $status, string $lang): string
{
    $messages = [
        'pending' => ['Speicherung nach Bestätigung der Partie.', 'Saved after confirming the game.'],
        'saved' => ['Partie in Datenbank gespeichert.', 'Game saved to database.'],
        'failed' => ['Partie noch nicht gespeichert. Bitte erneut versuchen.', 'Game not saved yet. Please retry.'],
        'disabled' => ['Datenbankspeicherung deaktiviert.', 'Database storage disabled.'],
    ];
    return ($messages[$status] ?? $messages['pending'])[$lang === 'en' ? 1 : 0];
}
