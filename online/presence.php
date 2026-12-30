<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  30.12.2026
 * Version:             0.9.9.85
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../storage/files.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
skatStartSession();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['online_csrf'])
    || !is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['online_csrf'], $_POST['csrf'])) {
    http_response_code(403);
    exit;
}
// Eine Kennung je Sitzung. Keine Sitzschlüssel oder IP-Adressen speichern.
$id = $_SESSION['presence_id'] ??= bin2hex(random_bytes(16));
$table = $_SESSION['online_table'] ?? null;
$name = $_SESSION['online_name'] ?? null;
session_write_close();

try {
    $root = skatDataPath();
    $path = $root . '/presence.json';
    $lock = fopen($root . '/presence.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) {
        throw new RuntimeException();
    }
    try {
        $now = time();
        $list = is_file($path) ? json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR) : [];
        $list[$id] = ['seen' => $now, 'table' => $table, 'name' => $table ? $name : null];
        $players = [];
        $guests = 0;
        $present = [];
        foreach ($list as $key => $entry) {
            if ($now - $entry['seen'] >= SKAT_CONFIG['online']['presence_s']) {
                unset($list[$key]);
                continue;
            }
            // Nach Tischende wird der frühere Spielername nicht mehr angezeigt.
            $file = $root . '/online/' . $entry['table'] . '.json';
            if (!$entry['table'] || !is_file($file) || $now - (int) @filemtime($file) >= SKAT_CONFIG['online']['close_s']) {
                $list[$key]['table'] = $list[$key]['name'] = null;
                if ($key !== $id) $guests++;
            } else {
                $present[$entry['table']][$entry['name']] = true;
                if ($key !== $id) $players[] = $entry['name'];
            }
        }
        $json = json_encode($list, JSON_THROW_ON_ERROR);
        if (file_put_contents($path . '.tmp', $json) !== strlen($json) || !rename($path . '.tmp', $path)) {
            throw new RuntimeException();
        }
    } finally {
        fclose($lock);
    }
    sort($players, SORT_NATURAL | SORT_FLAG_CASE);
    $response = ['self' => $list[$id]['name'], 'players' => $players, 'guests' => $guests];
    if (isset($_POST['stats'])) {
        // Pro Tisch einmal zählen. Bot, Start-Countdown und Endstand zählen nicht als Spieler oder Partie.
        $active = $waiting = 0;
        foreach ($present as $room => $names) {
            $raw = @file_get_contents($root . '/online/' . $room . '.json');
            if ($raw === false) continue;
            $game = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            $round = $game['round'];
            if (!$round) {
                if (!isset($game['startAt']) && $now - min($game['seen']) < SKAT_CONFIG['online']['hide_offer_s']) {
                    $waiting += count($game['names']);
                }
                continue;
            }
            $series = $round['series'] ?? null;
            if ($round['phase'] === 'end' && (!$series || $series['number'] >= $series['limit']
                || isset($round['seriesResignedBy']))) continue;
            $humans = array_slice($game['names'], 0, $game['humans']);
            if (!array_diff($humans, array_keys($names))) $active++;
        }
        $response += compact('active', 'waiting');
    }
    echo json_encode($response, JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    http_response_code(503);
}
