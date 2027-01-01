<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  01.01.2027
 * Version:             0.9.9.140
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/round.php';
require_once __DIR__ . '/../storage/files.php';

final class OnlineTables
{
    private const ONLINE = SKAT_CONFIG['online'];
    private const IDLE_LIMIT = self::ONLINE['close_s'];
    private const WARN_AFTER = self::ONLINE['warn_s'];

    public static function warningSeconds(int $idle): int
    {
        return $idle >= self::WARN_AFTER ? max(0, self::IDLE_LIMIT - $idle) : 0;
    }

    private static function read(string $path): array
    {
        return json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    private static function save(string $path, array $table): void
    {
        $json = json_encode($table, JSON_THROW_ON_ERROR);
        $temp = $path . '.tmp';
        try {
            if (file_put_contents($temp, $json) !== strlen($json) || !rename($temp, $path)) {
                throw new RuntimeException();
            }
        } finally {
            if (is_file($temp)) {
                unlink($temp);
            }
        }
    }

    // Nur den Sitzplatz merken. Die PHP-Sitzung selbst bleibt kurzlebig.
    private const SEAT_COOKIE = 'skat_seat';

    private static function rememberSeat(string $value): void
    {
        $path = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/';
        setcookie(self::SEAT_COOKIE, $value, [
            'expires' => $value === '' ? 1 : time() + self::IDLE_LIMIT,
            'path' => $path,
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    // Die Hauptseite darf weder den Tisch verändern noch seine Frist verlängern.
    public static function resume(): ?array
    {
        $cookie = $_COOKIE[self::SEAT_COOKIE] ?? '';
        $id = $_SESSION['online_table'] ?? '';
        if (!$id && !$cookie) return null;
        $valid = is_string($cookie) && preg_match('/\A([a-f0-9]{24})\.([a-f0-9]{64})\z/', $cookie, $parts);
        if (!$id && $valid) $id = $parts[1];
        if ($id) {
            $path = skatDataPath() . "/online/$id.json";
            $modified = @filemtime($path);
            if ($modified && time() - $modified < self::IDLE_LIMIT) {
                $json = @file_get_contents($path);
                if ($json === false) return null;
                $table = json_decode($json, true);
                if (!isset($table['keys'])) return null;
                if ($table['round'] || time() - min($table['seen']) < self::ONLINE['expire_offer_s']) {
                    foreach ($table['keys'] as $seat => $key) {
                        $proof = hash_hmac('sha256', $id, $key);
                        if ($key === ($_SESSION['online_key'] ?? null)
                            || ($valid && $parts[1] === $id && hash_equals($proof, $parts[2]))) {
                            $_SESSION['online_table'] = $id;
                            $_SESSION['online_key'] = $key;
                            $_SESSION['online_name'] = $table['names'][$seat];
                            return self::pendingOffer($table, $seat);
                        }
                    }
                }
            }
        }
        unset($_SESSION['online_table'], $_SESSION['online_key'], $_SESSION['online_saved']);
        if ($cookie) self::rememberSeat('');
        return null;
    }

    // Zum Warten auf der Hauptseite nur öffentliche Tischdaten und die eigene Rolle ausgeben.
    public static function pendingOffer(array $table, int $seat): ?array
    {
        if ($table['round']) return null;
        return [
            'id' => $table['id'], 'revision' => $table['revision'], 'host' => $seat === 0,
            'names' => $table['names'], 'humans' => $table['humans'],
        ];
    }

    // Platz und Tisch werden aus der Sitzung ermittelt, niemals aus einem Zug.
    public static function request(array $post, bool $chat = false): array
    {
        $dir = skatDirectory(skatDataPath() . '/online');
        $lock = fopen($dir . '/tables.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX)) {
            throw new RuntimeException();
        }
        try {
            clearstatcache();
            if ($chat) {
                require_once __DIR__ . '/chat.php';
                $id = $_SESSION['online_table'] ?? '';
                if (!$id || ($post['id'] ?? '') !== $id) {
                    throw new InvalidArgumentException();
                }
                // Die Spielabfrage meldet dem Browser einen abgelaufenen Tisch.
                $gamePath = "$dir/$id.json";
                if (!is_file($gamePath) || time() - filemtime($gamePath) >= self::IDLE_LIMIT) {
                    throw new InvalidArgumentException();
                }
                $view = self::update($dir, []);
                if (empty($view['table']['round'])) {
                    throw new InvalidArgumentException();
                }
                $path = "$dir/$id.json.chat";
                $room = is_file($path) ? self::read($path) : [];
                $before = $room;
                $result = TableChat::apply($room, $view['seat'], $view['table']['humans'], $post, time());
                if ($room !== $before) {
                    self::save($path, $room);
                }
                return $result;
            }
            if (!isset($_SESSION['online_table']) && isset($_COOKIE[self::SEAT_COOKIE])) {
                self::resume();
            }
            $view = self::update($dir, $post);
            if (isset($view['table'])) {
                $id = $view['table']['id'];
                $value = $id . '.' . hash_hmac('sha256', $id, $_SESSION['online_key']);
                // Bei Spielzügen und regelmäßig während langer Partien erneuern.
                $stamp = [$view['table']['revision'], intdiv(time(), 60)];
                if (($_SESSION['online_saved'] ?? null) !== $stamp || ($_COOKIE[self::SEAT_COOKIE] ?? '') !== $value) {
                    self::rememberSeat($value);
                    $_SESSION['online_saved'] = $stamp;
                }
            } elseif (isset($_COOKIE[self::SEAT_COOKIE])) {
                self::rememberSeat('');
                unset($_SESSION['online_saved']);
            }
            return $view;
        } finally {
            fclose($lock);
        }
    }

    private static function update(string $dir, array $post): array
    {
        $key = $_SESSION['online_key'] ??= bin2hex(random_bytes(24));
        $id = $_SESSION['online_table'] ?? '';
        $action = $post['action'] ?? '';
        if (!is_string($action)) {
            throw new InvalidArgumentException();
        }
        $table = null;
        $seat = null;
        $expired = false;
        if ($id !== '') {
            $path = "$dir/$id.json";
            if (is_file($path) && time() - filemtime($path) < self::IDLE_LIMIT) {
                $table = self::read($path);
                $seat = array_search($key, $table['keys'], true);
            }
            if ($table && !$table['round'] && time() - min($table['seen']) >= self::ONLINE['expire_offer_s']) {
                unlink($path);
                $table = null;
            }
            if (!$table || $seat === false) {
                unset($_SESSION['online_table']);
                $expired = true;
                $table = null;
            }
        }
        if ($table) {
            if ($action !== '') {
                // Gleichzeitige Zusagen zum selben Endstand dürfen sich nicht gegenseitig blockieren.
                $revision = $post['revision'] ?? '';
                $votes = count($table['round']['rematch'] ?? []);
                $sameFinal = $votes && in_array($action, ['rematch', 'leave'], true)
                    && in_array($revision, array_map('strval', range($table['revision'] - $votes, $table['revision'])), true);
                if (($post['id'] ?? '') !== $id || ($revision !== (string) $table['revision'] && !$sameFinal)) {
                    throw new InvalidArgumentException();
                }
                if ($action === 'withdraw' && ($seat !== 0 || $table['round'])) {
                    throw new InvalidArgumentException();
                }
                // Die Serienaufgabe schließt denselben Raum wie das Verlassen im laufenden Spiel.
                if ($action === 'resignSeries') {
                    $round = $table['round'];
                    $series = $round['series'] ?? null;
                    if (!$series || ($round['phase'] === 'end' && $series['number'] >= $series['limit'])) {
                        throw new InvalidArgumentException();
                    }
                }
                if (in_array($action, ['leave', 'withdraw', 'resignSeries'], true)) {
                    if ($seat === 0 || $table['round']) {
                        if (is_file($path . '.chat') && !unlink($path . '.chat')) {
                            throw new RuntimeException();
                        }
                        if (!unlink($path)) {
                            throw new RuntimeException();
                        }
                    } else {
                        unset($table['startAt']);
                        array_splice($table['keys'], $seat, 1);
                        array_splice($table['names'], $seat, 1);
                        array_splice($table['seen'], $seat, 1);
                        $table['revision']++;
                        self::save($path, $table);
                    }
                    unset($_SESSION['online_table']);
                    if ($action === 'withdraw') {
                        return ['withdrawn' => true];
                    }
                    $lobby = self::update($dir, []);
                    $lobby['expired'] = $action === 'resignSeries';
                    return $lobby;
                }
                if (!$table['round'] || ($table['round']['resultAt'] ?? 0) > microtime(true)) {
                    throw new InvalidArgumentException();
                }
                OnlineRound::act($table['round'], $seat, $action, $post);
                if ($action === 'rematch' && $table['round']['phase'] !== 'end') {
                    $table['games'] = $table['round']['series']['limit'];
                }
                // Auch wenn der Bot die letzte Karte legt, gilt dieselbe Frist für alle Plätze.
                if (in_array($action, ['play', 'botStep'], true) && $table['round']['phase'] === 'end'
                    && count($table['round']['moves']) === 30) {
                    $table['round']['resultAt'] = microtime(true) + self::ONLINE['last_trick_s'];
                }
                OnlineRound::advance($table['round'], microtime(true));
                $table['revision']++;
                self::save($path, $table);
            } elseif ($table['round'] && OnlineRound::advance($table['round'], microtime(true))) {
                // Die Tischsperre verhindert doppeltes Austeilen bei gleichzeitigen Abfragen.
                $table['revision']++;
                self::save($path, $table);
            } elseif (isset($table['startAt']) && microtime(true) >= $table['startAt']) {
                // Unter der Tischsperre erst nach Ablauf und genau einmal austeilen.
                unset($table['startAt']);
                if ($table['humans'] === 1) {
                    array_push($table['names'], 'Bot 1', 'Bot 2');
                } elseif ($table['humans'] === 2) {
                    $table['names'][] = 'Bot';
                }
                $table['round'] = OnlineRound::start(2, $table['humans']);
                // Ältere Tische ohne vereinbarte Länge laufen wie bisher weiter.
                if (isset($table['games'])) {
                    $table['round']['series'] = ['limit' => $table['games'], 'number' => 1, 'scores' => [0, 0, 0]];
                }
                $table['revision']++;
                self::save($path, $table);
            } elseif (!$table['round'] && time() - $table['seen'][$seat] >= self::ONLINE['heartbeat_s']) {
                $table['seen'][$seat] = time();
                self::save($path, $table);
            }
            // Reine Statusabfragen verlängern die Spielfrist nicht.
            clearstatcache(true, $path);
            $warning = $table['round'] ? self::warningSeconds(time() - filemtime($path)) : 0;
            return compact('table', 'seat', 'warning');
        }

        $offers = [];
        $count = 0;
        foreach (glob($dir . '/*.json') as $path) {
            if (time() - filemtime($path) >= self::IDLE_LIMIT) {
                if (is_file($path . '.chat')) unlink($path . '.chat');
                unlink($path);
                continue;
            }
            $count++;
            $candidate = self::read($path);
            if (!$candidate['round'] && !isset($candidate['startAt']) && time() - min($candidate['seen']) < self::ONLINE['hide_offer_s']) {
                $offers[$candidate['id']] = $candidate;
            }
        }
        if ($action === '') {
            return compact('offers', 'expired');
        }
        $name = $post['name'] ?? '';
        if (!is_string($name) || !preg_match('/\A[\p{L}\p{N}][\p{L}\p{N} ._-]{0,' . (self::ONLINE['name_length'] - 1) . '}\z/u', trim($name))
            || strtolower(trim($name)) === 'bot'
            || (($post['humans'] ?? '') === '1' && in_array(strtolower(trim($name)), ['bot 1', 'bot 2'], true))) {
            throw new InvalidArgumentException('name');
        }
        $name = trim($name);
        if ($action === 'create' && in_array($post['humans'] ?? '', ['1', '2', '3'], true)) {
            $games = $post['games'] ?? (string) self::ONLINE['default_games'];
            if (!in_array($games, array_map('strval', self::ONLINE['games']), true)) {
                throw new InvalidArgumentException();
            }
            // Suche und Platzvergabe bleiben unter derselben Tischsperre.
            $humans = (int) $post['humans'];
            $table = null;
            $duplicate = false;
            foreach ($offers as $candidate) {
                if ($candidate['humans'] !== $humans || ($candidate['games'] ?? null) !== (int) $games
                    || count($candidate['keys']) >= $humans) {
                    continue;
                }
                if (in_array(strtolower($name), array_map('strtolower', $candidate['names']), true)) {
                    $duplicate = true;
                    continue;
                }
                // Bei mehreren passenden Angeboten zuerst den volleren Tisch ergänzen.
                if (!$table || count($candidate['keys']) > count($table['keys'])) {
                    $table = $candidate;
                }
            }
            if (!$table) {
                if ($duplicate) {
                    throw new InvalidArgumentException('duplicate');
                }
                if ($count >= self::ONLINE['max_tables']) {
                    throw new InvalidArgumentException('full');
                }
                $table = [
                    'id' => bin2hex(random_bytes(12)), 'humans' => $humans, 'games' => (int) $games,
                    'names' => [], 'keys' => [], 'seen' => [], 'revision' => 0, 'round' => null,
                ];
            }
        } elseif ($action === 'join' && is_string($post['id'] ?? null) && isset($offers[$post['id']])) {
            $table = $offers[$post['id']];
            if (in_array(strtolower($name), array_map('strtolower', $table['names']), true)) {
                throw new InvalidArgumentException('duplicate');
            }
        } else {
            throw new InvalidArgumentException();
        }
        $id = $table['id'];
        $seat = count($table['keys']);
        $table['keys'][] = $_SESSION['online_key'] = bin2hex(random_bytes(24));
        $table['names'][] = $name;
        $table['seen'][] = time();
        $table['revision']++;
        if (count($table['keys']) === $table['humans']) {
            $table['startAt'] = microtime(true) + self::ONLINE['start_s'];
        }
        self::save("$dir/$id.json", $table);
        $_SESSION['online_table'] = $id;
        $_SESSION['online_name'] = $name;
        return compact('table', 'seat');
    }
}
