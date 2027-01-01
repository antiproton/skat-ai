<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  01.01.2027
 * Version:             0.9.9.128
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
require_once __DIR__ . '/online/tables.php';
require_once __DIR__ . '/game_view.php';
require_once __DIR__ . '/online/offer.php';
$config = require __DIR__ . '/config.php';
skatStartSession();
$lang = ($_GET['lang'] ?? $_SESSION['skat_lang'] ?? $config['language']) === 'en' ? 'en' : 'de';
$t = static fn(string $de, string $en): string => $lang === 'en' ? $en : $de;
$escape = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
$mode = static fn(int $n): string => $n === 1
    ? $t('Mensch vs. Bot vs. Bot', 'Human vs. Bot vs. Bot')
    : ($n === 2
    ? $t('Mensch vs. Mensch vs. Bot', 'Human vs. Human vs. Bot')
    : $t('Mensch vs. Mensch vs. Mensch', 'Human vs. Human vs. Human'));
$variant = static fn(array $entry): string => $mode($entry['humans'])
    . (isset($entry['games']) ? ' · ' . $entry['games'] . $t(' Spiele', ' games') : '');
$csrf = $_SESSION['online_csrf'] ??= bin2hex(random_bytes(24));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!is_string($_POST['csrf'] ?? null)
    || !hash_equals($csrf, $_POST['csrf']))) {
    http_response_code(403);
    exit;
}
if (isset($_GET['chat'])) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit;
    }
    header('Content-Type: application/json; charset=utf-8');
    try {
        echo json_encode(OnlineTables::request($_POST, true), JSON_THROW_ON_ERROR);
    } catch (InvalidArgumentException $exception) {
        http_response_code(409);
    } catch (Throwable $exception) {
        http_response_code(503);
    }
    exit;
}
if (isset($_POST['join'])) {
    $_POST['action'] = 'join';
    $_POST['id'] = $_POST['join'];
}
if (isset($_POST['card'])) {
    $_POST['action'] = 'play';
}
$error = '';
try {
    try {
        $view = OnlineTables::request($_POST);
    } catch (InvalidArgumentException $exception) {
        $error = match ($exception->getMessage()) {
            'name' => sprintf($t('Bitte einen Spielernamen mit 1–%d Zeichen wählen.', 'Choose a player name with 1–%d characters.'), $config['online']['name_length']),
            'duplicate' => $t('Dieser Name ist am Tisch vergeben.', 'That name is taken at this table.'),
            'nextLimit' => $t('Die Spielanzahl wurde inzwischen festgelegt. Bitte prüfe sie vor deiner Zusage.',
                'The number of games has just been set. Please review it before confirming.'),
            'full' => $t('Alle Tische sind belegt.', 'All tables are occupied.'),
            default => $t('Der Tisch hat sich geändert oder der Zug ist ungültig.', 'The table changed or the move is invalid.'),
        };
        $view = OnlineTables::request([]);
    }
} catch (Throwable $exception) {
    http_response_code(503);
    exit;
}
$pendingOffer = isset($view['table']) && !isset($view['table']['startAt'])
    ? OnlineTables::pendingOffer($view['table'], $view['seat']) : null;
// Nur auf ein noch nicht geöffnetes Spiel automatisch weiterleiten.
if (!isset($view['table'])) {
    unset($_SESSION['online_waiting']);
} elseif ($pendingOffer) {
    $_SESSION['online_waiting'] = $pendingOffer['id'];
} elseif (!isset($_GET['waiting'])) {
    unset($_SESSION['online_waiting']);
}
$watch = ($_SESSION['online_waiting'] ?? null) === ($view['table']['id'] ?? null)
    ? ($_SESSION['online_waiting'] ?? null) : null;
session_write_close();
if (!empty($view['withdrawn']) || (!$error && isset($_POST['fromHome']) && ($_POST['action'] ?? '') === 'leave')) {
    header('Location: index.php?lang=' . $lang, true, 303);
    exit;
}
if (isset($_GET['waiting'])) {
    // Nur öffentliche Angebotsdaten ausgeben, niemals Sitzschlüssel oder Karten.
    $offers = [];
    foreach ($view['offers'] ?? [] as $offer) {
        $offers[] = [
            'id' => $offer['id'], 'names' => $offer['names'],
            'variant' => $variant($offer), 'seats' => $offer['humans'],
        ];
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'offers' => $offers, 'seated' => isset($view['table']), 'error' => $error,
        'pending' => $pendingOffer, 'watch' => $watch,
    ], JSON_THROW_ON_ERROR);
    exit;
}
if (!$error && ($_POST['action'] ?? '') === 'create' && !isset($_GET['fragment'])) {
    // Nach erfolgreichem Veröffentlichen ohne zusätzliches Wartefenster zurück zur Startseite.
    header('Location: ' . ($pendingOffer ? 'index.php' : 'online.php') . '?lang=' . $lang, true, 303);
    exit;
}
$table = $view['table'] ?? null;
$warning = $view['warning'] ?? 0;
header('X-Skat-Warning: ' . $warning);
$stamp = $table ? $table['id'] . '-' . $table['revision'] : 'lobby-' . hash('sha256', $csrf . json_encode(
    array_map(static fn($offer) => $offer['revision'], $view['offers'])
));
$resultMs = max(0, (int) ceil((($table['round']['resultAt'] ?? 0) - microtime(true)) * 1000));
if ($resultMs > 0) {
    $stamp .= '-last';
}
// Nur am eigenen Tisch und auf Abruf. Keine Protokolle in den normalen Zugantworten.
if (isset($_GET['scores'])) {
    $series = $table['round']['series'] ?? null;
    if (!$series || $_GET['scores'] !== $table['id']) {
        http_response_code(404);
        exit;
    }
    $names = array_map($escape, $table['names']);
    require __DIR__ . '/online/scores.php';
    exit;
}
if ($error === '' && ($_GET['since'] ?? null) === $stamp) {
    http_response_code(204);
    exit;
}
$fragment = isset($_GET['fragment']);
if (!$fragment):
// Auch bei getrennt übertragenen Dateien die aktuelle Tischansicht laden.
$tableAsset = static fn(string $file): string => 'online/' . $file . '?v='
    . $config['version'] . '-' . substr(hash_file('sha256', __DIR__ . '/online/' . $file), 0, 16);
?>
<!doctype html>
<html lang="<?= $lang ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= skatBrand() ?> · Online</title>
    <link rel="icon" type="image/svg+xml" sizes="any" href="assets/favicon.svg">
    <link rel="stylesheet" href="<?= $tableAsset('table.css') ?>">
    <link rel="stylesheet" href="online/offer.css?v=<?= $config['version'] ?>">
    <script defer src="assets/js/dialog.js?v=<?= $config['version'] ?>"></script>
    <script defer src="online/offer.js?v=<?= $config['version'] ?>"></script>
    <link rel="stylesheet" href="online/chat.css?v=<?= $config['version'] ?>">
    <script defer src="online/chat.js?v=<?= $config['version'] ?>"></script>
    <script defer src="<?= $tableAsset('table.js') ?>"></script>
</head>
<body data-settings="<?= skatBrowserSettings(true) ?>">
<?php if ($table && !$table['round']): ?>
    <?php
    // Der Hintergrund verwendet das lokale Tischlayout ohne Spielstart oder Wertung.
    require_once __DIR__ . '/training/access.php';
    $human = ($_SESSION['skat_play'] ?? $config['local']['mode']) === 'human';
    $seatView = static function (int $seat) use ($human, $t): void {
        $name = $human && !$seat ? $t('Mensch', 'Human') : 'Bot ' . ($seat + (int) !$human);
        ?>
        <section class="bot-seat" id="seat<?= $seat ?>">
            <h2 class="<?= $human && !$seat ? '' : 'bot-avatar' ?>"><?= $name ?></h2>
            <div class="hand">
                <?php for ($i = 0; $i < 10; $i++) skatCard(null, $i, 10); ?>
            </div>
        </section>
        <?php
    };
    ob_start();
    ?>
    <!doctype html>
    <html lang="<?= $lang ?>">
    <head>
        <link rel="stylesheet" href="assets/css/style.css?v=<?= $config['version'] ?>">
        <link rel="stylesheet" href="online/offer.css?v=<?= $config['version'] ?>">
        <link rel="stylesheet" href="assets/css/sidebar.css?v=<?= $config['version'] ?>">
    </head>
    <body inert style="overflow:hidden">
        <main>
            <div class="game-layout">
                <div class="table-column">
                    <div class="table">
                        <div class="opponents"><?php $seatView(1); $seatView(2); ?></div>
                        <section class="skat"><div class="center-cards"><h2><?= skatBrand() ?></h2></div></section>
                        <?php $seatView(0); ?>
                    </div>
                </div>
                <aside class="scoreboard">
                    <?php skatSidebar($lang, $human); ?>
                    <div class="game-controls">
                        <button><?= tr('Neue Partie') ?></button>
                        <button>Start</button>
                    </div>
                </aside>
            </div>
        </main>
    </body>
    </html>
    <?php $background = ob_get_clean(); ?>
    <iframe class="waiting-background" inert aria-hidden="true" tabindex="-1"
            sandbox="allow-same-origin" title="<?= skatBrand() ?>" srcdoc="<?= $escape($background) ?>"></iframe>
<?php endif; ?>
<header>
    <a href="index.php?lang=<?= $lang ?>">← <?= skatBrand() ?></a>
    <span>♣ &nbsp; ONLINE</span>
    <a href="?lang=<?= $t('en', 'de') ?>"><?= $t('English', 'Deutsch') ?></a>
</header>
<p id="network" role="alert" hidden><?= $t('Verbindung unterbrochen. Neuer Versuch …', 'Connection interrupted. Retrying …') ?></p>
<main>
<?php endif; ?>
<form method="post" data-stamp="<?= $stamp ?>"
    <?php if (!empty($table['round'])):
        // Nur öffentliche Reizaktionen, bestätigte Spielansage und gespielte Karten.
        $round = $table['round'];
        $plays = [
            'dealer' => $round['auction']['dealer'],
            'bids' => array_map(static fn($b) => [$b['player'], $b['action'], $b['value']], $round['auction']['log']),
            'declaration' => isset($round['contract']['mode'])
                ? [$round['auction']['winner'], skatContractLabel($round['contract'], $lang)]
                : null,
            'moves' => array_map(static fn($m) => [$m['player'], $m['id']], $round['moves']),
        ];
        ?>
        data-plays="<?= $escape(json_encode($plays, JSON_THROW_ON_ERROR)) ?>"
        data-seat="<?= $view['seat'] ?>"
        <?php if ($table['humans'] > 1): ?>
        data-players="<?= $escape(json_encode(array_slice($table['names'], 0, $table['humans']), JSON_THROW_ON_ERROR)) ?>"
        <?php endif; ?>
    <?php endif; ?>>
    <input type="hidden" name="csrf" value="<?= $csrf ?>">
    <?php if ($error): ?><p role="alert"><?= $error ?></p><?php endif; ?>
    <?php if (!$table): ?>
        <section class="lobby skat-window">
            <h2><?= $t('Online spielen', 'Play online') ?></h2>
            <?php if ($view['expired']): ?>
                <p role="status"><?= $t('Der Tisch wurde geschlossen.', 'The table was closed.') ?></p>
            <?php endif; ?>
            <p><?= $t('Eröffne einen Tisch oder tritt einem Spiel bei. Sobald alle Plätze besetzt sind, startet der Countdown.',
                'Host a table or join a game. The countdown starts when all seats are filled.') ?></p>
            <?php skatOfferButton($lang); ?>
            <?php skatWaitingButton($lang, count($view['offers'])); ?>
            <a class="lobby-home" href="index.php?lang=<?= $lang ?>">
                <span aria-hidden="true">←</span> <?= $t('Zur Hauptseite', 'Back to home') ?>
            </a>
        </section>
    <?php else:
        $seat = $view['seat'];
        $names = array_map($escape, $table['names']);
        $r = $table['round'];
        $series = $r['series'] ?? null;
        $progress = $series ? sprintf($t('Spiel %d von %d', 'Game %d of %d'), $series['number'], $series['limit']) : '';
        if (!empty($series['previous'])) {
            $progress = $t('Serie ', 'Series ') . (count($series['previous']) + 1) . ' · ' . $progress;
        }
        ?>
        <input type="hidden" name="id" value="<?= $table['id'] ?>">
        <input type="hidden" name="revision" value="<?= $table['revision'] ?>">
        <?php if (!$r): ?>
            <section class="skat-window waiting-room" aria-labelledby="roomTitle">
                <?php if (isset($table['startAt'])):
                    $remaining = max(0, (int) ceil(($table['startAt'] - microtime(true)) * 1000)); ?>
                    <div class="game-start" role="status" aria-atomic="true">
                        <h2 id="roomTitle"><?= $t('Spiel beginnt in', 'Game starts in') ?></h2>
                        <strong data-start-ms="<?= $remaining ?>"><?= max(1, ceil($remaining / 1000)) ?></strong>
                    </div>
                <?php else: ?>
                    <h2 id="roomTitle"><?= $t('Warten auf Mitspieler', 'Waiting for players') ?></h2>
                    <p><?= $t('Lass diese Seite geöffnet. Sobald alle Plätze besetzt sind, startet der Countdown.',
                        'Keep this page open. The countdown starts when all seats are filled.') ?></p>
                <?php endif; ?>
                <div class="room-label"><?= $t('Variante', 'Variant') ?></div>
                <div class="room-field"><?= $variant($table) ?></div>
                <div role="status">
                    <div class="room-label"><?= $t('Spieler am Tisch', 'Players at the table') ?>
                        · <?= count($names) ?>/<?= $table['humans'] ?></div>
                    <div class="room-field">
                        <?php foreach ($names as $i => $name): ?>
                            <div><?= $name ?><?= $i === $seat ? $t(' (Du)', ' (you)') : '' ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <button class="offer-publish" name="action" value="<?= $seat === 0 ? 'withdraw' : 'leave' ?>">
                    <?= $seat === 0 ? $t('Angebot zurückziehen', 'Withdraw offer') : $t('Tisch verlassen', 'Leave table') ?>
                </button>
            </section>
        <?php else: ?>
            <?php
            $leaveButton = static function (bool $resign) use ($t): void { ?>
                <button class="<?= $resign ? 'resign-series' : 'offer-cancel' ?>" formnovalidate
                    name="action" value="<?= $resign ? 'resignSeries' : 'leave' ?>"
                    data-confirm="<?= $resign ? $t('Die ganze Runde endet. Der Spielraum und alle Chats werden für alle geschlossen.',
                        'The entire series ends. The room and all chats close for everyone.') : '' ?>">
                    <?= $resign ? $t('Runde aufgeben und Tisch verlassen', 'Resign series and leave table') : $t('Tisch verlassen', 'Leave table') ?>
                </button>
            <?php };
            $playing = $r['phase'] !== 'end' || $resultMs > 0;
            if ($playing || ($series && ($series['number'] === $series['limit'] || isset($r['seriesResignedBy'])))): ?>
                <div class="line score-tools">
                    <?php if ($series): ?>
                        <button type="button" id="showScores" aria-controls="scoreDialog" aria-expanded="false"
                            data-score-key="<?= count($series['previous'] ?? []) . '-' . $series['number'] . '-' . count($series['games'] ?? []) ?>">
                            <span aria-hidden="true">☰</span> <?= $t('Spielstand', 'Scores') ?>
                        </button>
                    <?php endif; ?>
                    <?php if ($playing): ?>
                    <button type="button" id="showRecall" aria-controls="scoreDialog" aria-expanded="false">
                        <?= $t('Letzter Stich', 'Last trick') ?>
                    </button>
                    <?php if ($r['phase'] === 'play' && !isset($r['offerRest'])):
                        $message = $seat === $r['auction']['winner']
                            ? $t('Die Gegenspieler bekommen alle restlichen Stiche.', 'The defenders get all remaining tricks.')
                            : $t('Der Alleinspieler bekommt alle restlichen Stiche.', 'The declarer gets all remaining tricks.');
                        if (OnlineRound::partner($r, $seat) !== null) {
                            $message .= $t(' Dein Partner muss zustimmen.', ' Your partner must agree.');
                        } ?>
                        <button id="giftRest" name="action" value="giftRest" data-confirm="<?= $message ?>">
                            <?= $t('Rest schenken', 'Concede remaining tricks') ?>
                        </button>
                        <?php if (OnlineRound::canReveal($r, $seat)): ?>
                            <button id="revealHand" name="action" value="revealHand"
                                data-confirm="<?= $t('Alle am Tisch sehen deine Handkarten bis zum Spielende.', 'Everyone at the table will see your hand until the game ends.') ?>">
                                <?= $t('Eigene Karten aufdecken', 'Reveal my hand') ?>
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php $leaveButton($series && (!$resultMs || $series['number'] < $series['limit'])); ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php require __DIR__ . '/online/view.php'; ?>
        <?php endif; ?>
    <?php endif; ?>
</form>
<?php if (!empty($playing)): ?>
    <footer class="game-info">
        <span><?= $t('Spielmodus', 'Mode') ?> <strong><?= $mode($table['humans']) ?></strong></span>
        <?php if ($progress): ?><strong><?= $progress ?></strong><?php endif; ?>
        <?php if ($config['show_version']): ?><span>Version <?= $escape($config['version']) ?></span><?php endif; ?>
        <span class="idle-note">
            <?= $t('Ohne weitere Spielaktion schließt der Tisch in', 'Without further play, the table closes in') ?>
            <strong id="idleWarning" role="timer" hidden data-seconds="<?= $warning ?>"
                aria-label="<?= $t('Restzeit bis zur Tischschließung', 'Time until table closes') ?>"></strong>
        </span>
    </footer>
<?php endif; ?>
<?php if (!$fragment): ?>
</main>
<div class="table-tabs">
    <button type="button" id="scoreTab" aria-controls="scoreDialog" aria-expanded="false">
        <span aria-hidden="true">›</span><?= $t('Spielstand', 'Scores') ?>
    </button>
    <button type="button" id="recallTab" aria-controls="scoreDialog" aria-expanded="false">
        <span aria-hidden="true">›</span><?= $t('Letzter Stich', 'Last trick') ?>
    </button>
    <button type="button" id="giftTab" aria-haspopup="dialog"><?= $t('Rest schenken', 'Concede remaining tricks') ?></button>
    <button type="button" id="revealTab" aria-haspopup="dialog"><?= $t('Eigene Karten aufdecken', 'Reveal my hand') ?></button>
    <button type="button" id="resignTab" aria-haspopup="dialog">
        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M5 22V4c6-5 9 4 15 0v10c-6 4-9-5-15 0"/></svg>
        <?= $t('Runde aufgeben', 'Resign series') ?>
    </button>
</div>
<dialog id="scoreDialog" aria-labelledby="scoreTitle">
    <div class="score-head">
        <h2 id="scoreTitle"><?= $t('Gesamtspielstand', 'Series scores') ?></h2>
        <button type="button" aria-label="<?= $t('Schließen', 'Close') ?>" autofocus>×</button>
    </div>
    <div id="scoreContent"></div>
</dialog>
<aside id="communication" hidden aria-label="<?= $t('Kommunikation', 'Communication') ?>"></aside>
<footer><?= implode(' · ', array_filter([
    $config['show_title'] ? skatBrand() : '',
    $config['show_version'] ? $escape($config['version']) : '',
])) ?>
</footer>
<?php skatOfferDialog($lang, true); ?>
</body>
</html>
<?php endif; ?>
