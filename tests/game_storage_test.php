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
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../storage/games.php';
require_once __DIR__ . '/../engine/bot.php';
require_once __DIR__ . '/../engine/bot_protocol.php';

function storageCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo "OK: $message\n";
}

$_SESSION = [];
$version = '0.9.8.2';
$id = skatBotStorageId(str_repeat('a',32));
storageCheck(strlen($id) === 24 && $id === skatBotStorageId(str_repeat('a',32))
    && $id !== skatBotStorageId(str_repeat('b',32)), 'Stabile, unterschiedliche Partie-IDs');

$frames = SkatBot::simulate('grand');
$saved = ['mode' => 'grand', 'program_version' => $version, 'result' => [
    'mode' => 'grand', 'auction' => null, 'frames' => $frames,
]];
$manual = skatBotProtocol($saved, $id, $version);
$record = skatGameRecord('bot', $manual);
storageCheck(count($manual['moves']) === 30 && count($manual['tricks']) === 10
    && count($manual['moveAnalysis']) === 30 && $record[3] === null && $record[5] === null,
    'Manuelle Bot-Simulation vollständig, ohne erfundene Abrechnung');
storageCheck(json_decode($record[6], true, 512, JSON_THROW_ON_ERROR) === $manual,
    'JSON-Rundreise ohne Datenverlust');

$deal = $manual['dealAtPlayStart'];
$passedState = (new SkatGame('grand', 2, $deal))->state();
$passedState['finished'] = true;
$passedState['turn'] = null;
$passed = skatBotProtocol(['mode' => 'auto', 'result' => [
    'mode' => null, 'auction' => ['declarer' => null, 'bid' => 0, 'log' => []],
    'frames' => [$passedState],
]], $id, $version);
$record = skatGameRecord('bot', $passed);
storageCheck($passed['status'] === 'passed' && $record[3] === null && $record[4] === 0
    && $record[5] === null && !$passed['moves'], 'Eingepasste Runde ohne Spielpunkte');

$auctionGame = SkatBot::auctionGame();
$automatic = skatBotProtocol(['mode' => 'auto', 'result' => $auctionGame], $id, $version);
$record = skatGameRecord('bot', $automatic);
storageCheck($record[3] === $auctionGame['auction']['declarer']
    && $record[5] === ($auctionGame['auction']['settlement']['score'] ?? null), 'Automatische Bot-Partie mit Reiz- und Abrechnungsdaten');

$human = $manual;
$human['gameId'] = str_repeat('c', 24);
$human['auction'] = ['winner' => 0, 'bid' => 18];
$human['settlement'] = SkatSettlement::calculate(
    array_merge($deal['hands'][0], $deal['skat']), 'grand', 18,
    $manual['points'][0] + SkatCards::countPoints($deal['skat']), $manual['wonTricks'][0]
);
$humanRecord = skatGameRecord('human', $human);
storageCheck($humanRecord[2] === 'human' && $humanRecord[3] === 0 && $humanRecord[4] === 18
    && $humanRecord[5] === $human['settlement']['score'], 'Mensch-Modus: Sitz 0 und Abrechnung erhalten');

$invalid = $human;
$invalid['status'] = 'playing';
$rejected = false;
try {
    skatGameRecord('human', $invalid);
} catch (InvalidArgumentException $e) {
    $rejected = true;
}
storageCheck($rejected, 'Laufende Partie wird abgelehnt');
$invalid = $human;
array_pop($invalid['moves']);
$rejected = false;
try {
    skatGameRecord('human', $invalid);
} catch (InvalidArgumentException $e) {
    $rejected = true;
}
storageCheck($rejected, 'Unvollständige Partie wird abgelehnt');

$calls = 0;
$writer = static function (array $row) use (&$calls): void { $calls++; };
$build = static fn() => $manual;
storageCheck(skatSaveGame('bot', $id, $build, false, $writer) === 'saved'
    && skatSaveGame('bot', $id, $build, true, $writer) === 'saved' && $calls === 1,
    'Erfolgreiche Speicherung nur einmal pro Partie');

$attempts = 0;
$failingWriter = static function (array $row) use (&$attempts): void {
    $attempts++;
    throw new RuntimeException('Simulierter Verbindungsfehler');
};
$buildHuman = static fn() => $human;
$humanId = $human['gameId'];
storageCheck(skatSaveGame('human', $humanId, $buildHuman, false, $failingWriter) === 'failed'
    && skatSaveGame('human', $humanId, $buildHuman, false, $failingWriter) === 'failed'
    && $attempts === 1, 'Kein automatischer Wiederholungsversuch beim Neuladen');
storageCheck(skatSaveGame('human', $humanId, $buildHuman, true, $writer) === 'saved' && $calls === 2,
    'Bewusster Wiederholungsversuch nach Fehler erfolgreich');

$files = new SkatFiles(true);
try {
    storageCheck($files->save($humanRecord, false) === null && $files->stats()['games'] === 0,
        'Mensch-Partie bleibt ohne Wertung');
    $rated = $humanRecord;
    $rated[0] = str_repeat('d', 24);
    $rated[2] = 'bot';
    $rated[5] = -36;
    $rated[6] = json_encode(['gameId' => $rated[0]], JSON_THROW_ON_ERROR);
    $first = $files->save($rated, true);
    storageCheck($first == $files->save($rated, true) && $files->stats()['games'] === 1
        && $files->stats()['elo'] == [984, 1008, 1008], 'Niederlage nur einmal werten');
} finally {
    $files->removeTestData();
}
echo "Alle Speicherlogik-Tests bestanden.\n";
