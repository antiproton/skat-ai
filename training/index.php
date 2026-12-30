<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    19.12.2026
 * Letzte Bearbeitung:  30.12.2026
 * Version:             0.9.9.89
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);

ini_set('display_errors', '0');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
require_once __DIR__ . '/access.php';
if (!skatTrainingAllowed($_SERVER)) {
    http_response_code(404);
    exit;
}
$config = require __DIR__ . '/../config.php';
require_once __DIR__ . '/../online/offer.php';
require_once __DIR__ . '/../engine/training.php';
require_once __DIR__ . '/../storage/files.php';
skatStartSession();
$version = $config['version'];
$brand = htmlspecialchars($config['app_name'], ENT_QUOTES, 'UTF-8');
$series = $_SESSION['training'] ?? null;
$token = $_SESSION['training_token'] ??= bin2hex(random_bytes(32));
$revision = $_SESSION['training_revision'] ?? 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    if (!is_string($_POST['token'] ?? null) || !hash_equals($token, $_POST['token'])) {
        http_response_code(403);
        exit;
    }
    // Die Sitzungssperre schützt Prüfung und Fortschritt vor parallelen Klicks.
    if (($_POST['revision'] ?? null) !== (string) $revision) {
        http_response_code(409);
        exit;
    }
    $action = $_POST['action'] ?? '';
    $mode = $_POST['mode'] ?? 'series';
    if ($action === 'start' && in_array($mode, SkatTraining::MODES, true)
        && in_array($_POST['target'] ?? null, array_map('strval', SkatTraining::SIZES), true)) {
        $series = SkatTraining::startMode((int) $_POST['target'], $version, $mode);
    } elseif ($action === 'next' && $series !== null && $series['version'] === $version
        && $series['played'] < $series['target']) {
        $series = SkatTraining::advance($series);
    } else {
        http_response_code(400);
        exit;
    }
    $_SESSION['training'] = $series;
    $_SESSION['training_revision'] = ++$revision;
    if (!session_write_close()) {
        http_response_code(503);
        exit;
    }
    echo json_encode(compact('series', 'revision'), JSON_THROW_ON_ERROR);
    exit;
}
$en = ($_GET['lang'] ?? $_SESSION['skat_lang'] ?? $config['language']) === 'en';
session_write_close();
$t = static fn(string $de, string $eng): string => $en ? $eng : $de;
// Nur eine fortsetzbare Serie übernimmt ihre bisherige Spielzahl.
$selectedSize = $series !== null && $series['version'] === $version && $series['played'] < $series['target']
    ? $series['target'] : SkatTraining::DEFAULT_GAMES;
$initial = json_encode(compact('token', 'revision', 'series', 'version'), JSON_THROW_ON_ERROR);
?>
<!doctype html>
<html lang="<?= $t('de', 'en') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $t('Bot-Training', 'Bot training') ?> · <?= $brand ?></title>
    <link rel="icon" type="image/svg+xml" sizes="any" href="../assets/favicon.svg">
    <link rel="stylesheet" href="training.css?v=<?= $version ?>">
    <link rel="stylesheet" href="../online/offer.css?v=<?= $version ?>">
    <script defer src="../assets/js/dialog.js?v=<?= $version ?>"></script>
    <script defer src="training.js?v=<?= $version ?>"></script>
    <?php skatWatchOffer('../'); ?>
</head>
<body>
<main data-initial="<?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?>">
    <nav>
        <a href="../index.php?lang=<?= $t('de', 'en') ?>">← <?= $brand ?></a>
        <a href="?lang=<?= $t('en', 'de') ?>"><?= $t('English', 'Deutsch') ?></a>
    </nav>
    <header>
        <small>WEB SKAT AI · <?= $version ?></small>
        <h1><?= $t('Bot-Training', 'Bot training') ?></h1>
        <div class="controls">
            <label for="mode"><?= $t('Modus', 'Mode') ?></label>
            <select id="mode">
                <option value="series"><?= $t('Bot-Serie', 'Bot series') ?></option>
                <option value="compare"><?= $t('Strategievergleich', 'Strategy comparison') ?></option>
                <option value="bidding"><?= $t('Reizvergleich', 'Bidding comparison') ?></option>
                <option value="defence"><?= $t('Gegenspielvergleich', 'Defence comparison') ?></option>
                <option value="discard"><?= $t('Drückvergleich', 'Discard comparison') ?></option>
            </select>
            <label for="target" id="targetLabel"><?= $t('Spiele', 'Games') ?></label>
            <select id="target">
                <?php foreach (SkatTraining::SIZES as $size): ?>
                <option value="<?= $size ?>"<?= $size === $selectedSize ? ' selected' : '' ?>>
                    <?= number_format($size, 0, '.', $t('.', ',')) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <button id="start" disabled><?= $t('Serie starten', 'Start series') ?></button>
            <button id="toggle" hidden></button>
        </div>
        <p id="description"></p>
        <p id="selectionNote" hidden><?= $t('Diese Auswahl gilt für die nächste Serie. Unten siehst du noch die bisherige Serie.',
            'These settings apply to the next series. The results below are from the existing series.') ?></p>
        <noscript><?= $t('Bitte JavaScript aktivieren.', 'Please enable JavaScript.') ?></noscript>
    </header>
    <section>
        <div class="line"><strong id="status" role="status"></strong><strong id="count"></strong></div>
        <progress value="0" max="100" aria-label="<?= $t('Fortschritt', 'Progress') ?>"></progress>
        <dl>
            <div><dt id="playedLabel"><?= $t('Gewertet', 'Rated') ?></dt><dd id="played"></dd></div>
            <div><dt><?= $t('Eingepasst', 'Passed out') ?></dt><dd id="passed"></dd></div>
            <div><dt><?= $t('Rechenzeit', 'Compute time') ?></dt><dd id="time"></dd></div>
            <div><dt id="speedLabel"><?= $t('Spiele/s', 'Games/s') ?></dt><dd id="speed"></dd></div>
        </dl>
    </section>
    <section>
        <div id="bidding" data-previous="<?= SkatBidding::PREVIOUS ?>" data-current="<?= SkatBidding::CURRENT ?>" hidden>
            <div class="line">
                <h2><?= $t('Reizvergleich', 'Bidding comparison') ?></h2>
                <strong id="bidPairs"></strong>
            </div>
            <p><?= $t('Am wechselnden Testplatz reizt A wie bisher und B mit der neuen Blattbewertung. Die beiden anderen Bots reizen wie A. Alle spielen mit Taktik 4.',
                'At the rotating test seat, A uses the previous bidding strategy and B the new hand evaluation. The other bots bid like A. All use Tactics 4 for card play.') ?></p>
            <table>
                <thead>
                    <tr>
                        <th><?= $t('Reizung', 'Bidding') ?></th>
                        <th><?= $t('Alleinsiege', 'Solo wins') ?></th>
                        <th><?= $t('Punkte', 'Score') ?></th>
                        <th><?= $t('Ø je Gebung', 'Avg per deal') ?></th>
                    </tr>
                </thead>
                <tbody id="bidRates"></tbody>
            </table>
            <div class="estimate">
                <div class="line">
                    <strong><?= $t('Differenz B − A', 'Difference B − A') ?></strong>
                    <strong id="bidDelta"></strong>
                </div>
                <p><?= $t('Jede Gebung zählt. Der Testplatz erhält die abgerechneten Spielpunkte als Alleinspieler und null Punkte im Gegenspiel oder beim Einpassen.',
                    'Every deal counts. The test seat earns the settled score as declarer and zero points in defence or on a passed-out deal.') ?></p>
            </div>
            <p id="bidDetails"></p>
        </div>
        <div id="comparison" hidden>
            <div class="line">
                <h2 id="comparisonTitle"></h2>
                <strong id="pairs"></strong>
            </div>
            <p id="opponents"></p>
            <table>
                <thead>
                    <tr id="discardHead" data-previous="<?= SkatDiscard::PREVIOUS ?>" data-current="<?= SkatDiscard::CURRENT ?>" hidden>
                        <th><?= $t('Drücken', 'Discard') ?></th>
                        <th><?= $t('Ø Skat', 'Avg skat') ?></th>
                        <th><?= $t('Ø Augen', 'Avg total') ?></th>
                        <th><?= $t('Siegquote', 'Win rate') ?></th>
                    </tr>
                    <tr id="defenceHead" hidden>
                        <th><?= $t('Gegenspiel', 'Defence') ?></th>
                        <th><?= $t('Ø Augen', 'Avg card points') ?></th>
                        <th><?= $t('Siege', 'Wins') ?></th>
                        <th><?= $t('Siegquote', 'Win rate') ?></th>
                    </tr>
                    <tr id="strategyHead">
                        <th><?= $t('Strategie', 'Strategy') ?></th>
                        <th><?= $t('Allein', 'Solo') ?></th>
                        <th><?= $t('Gegen', 'Defence') ?></th>
                        <th><?= $t('Gesamt', 'Overall') ?></th>
                    </tr>
                </thead>
                <tbody id="rates"></tbody>
            </table>
            <div class="estimate">
                <div class="line">
                    <strong><?= $t('Gesamtdifferenz B − A', 'Overall difference B − A') ?></strong>
                    <strong id="delta"></strong>
                </div>
                <p id="interval"></p>
                <strong id="verdict"></strong>
            </div>
            <p id="discardDetails" hidden></p>
            <p id="outcomes"></p>
            <p id="excluded" hidden></p>
        </div>
        <div id="regular">
            <h2><?= $t('Ergebnisse', 'Results') ?></h2>
            <table>
                <thead>
                    <tr>
                        <th>Bot</th><th>Elo</th><th><?= $t('Allein', 'Solo') ?></th>
                        <th><?= $t('Gegen', 'Defence') ?></th><th><?= $t('Siegquote', 'Win rate') ?></th>
                        <th><?= $t('Punkte', 'Score') ?></th>
                    </tr>
                </thead>
                <tbody id="seats"></tbody>
            </table>
            <p><?= $t('Allein und Gegen zeigen Siege je Einsatz. Die Siegquote umfasst beide Rollen, die Punkte nur Alleinspiele.',
                'Solo and Defence show wins per role. Win rate covers both roles. Score counts solo games only.') ?></p>
        </div>
        <div class="line">
            <button id="download" disabled><?= $t('JSON speichern', 'Save JSON') ?></button>
            <a id="reload" href="" hidden><?= $t('Neu laden', 'Reload') ?></a>
        </div>
    </section>
    <footer><?= $t('Tab offen lassen. Nach dem Neuladen kannst du die Serie in derselben Sitzung fortsetzen.',
        'Keep this tab open. After reloading, resume the series in the same session.') ?></footer>
</main>
</body>
</html>
