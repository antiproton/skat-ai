<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  26.12.2026
 * Version:             0.9.9.17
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
$lang = ($_GET['lang'] ?? $_SESSION['skat_lang'] ?? 'de') === 'en' ? 'en' : 'de';
$t = static fn(string $de, string $en): string => $lang === 'en' ? $en : $de;
$escape = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
$mode = static fn(int $n): string => $n === 2
    ? $t('Mensch vs. Mensch vs. Bot', 'Human vs. Human vs. Bot')
    : $t('Mensch vs. Mensch vs. Mensch', 'Human vs. Human vs. Human');
$csrf = $_SESSION['online_csrf'] ??= bin2hex(random_bytes(24));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!is_string($_POST['csrf'] ?? null)
    || !hash_equals($csrf, $_POST['csrf']))) {
    http_response_code(403);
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
            'name' => $t('Bitte einen Spielernamen mit 1–20 Zeichen wählen.', 'Choose a player name with 1–20 characters.'),
            'duplicate' => $t('Dieser Name ist am Tisch vergeben.', 'That name is taken at this table.'),
            'full' => $t('Alle Tische sind belegt.', 'All tables are occupied.'),
            default => $t('Der Tisch hat sich geändert oder der Zug ist ungültig.', 'The table changed or the move is invalid.'),
        };
        $view = OnlineTables::request([]);
    }
} catch (Throwable $exception) {
    http_response_code(503);
    exit;
}
$name = $escape($_SESSION['online_name'] ?? '');
session_write_close();
if (!$error && ($_POST['action'] ?? '') === 'create' && !isset($_GET['fragment'])) {
    header('Location: online.php?lang=' . $lang, true, 303);
    exit;
}
$table = $view['table'] ?? null;
$stamp = $table ? $table['id'] . '-' . $table['revision'] : 'lobby-' . hash('sha256', $csrf . json_encode(
    array_map(static fn($offer) => $offer['revision'], $view['offers'])
));
if ($error === '' && ($_GET['since'] ?? null) === $stamp) {
    http_response_code(204);
    exit;
}
$fragment = isset($_GET['fragment']);
if (!$fragment): ?>
<!doctype html>
<html lang="<?= $lang ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Web Skat AI · Online</title>
    <link rel="stylesheet" href="online/table.css?v=<?= $config['version'] ?>">
    <link rel="stylesheet" href="online/offer.css?v=<?= $config['version'] ?>">
    <script defer src="online/offer.js?v=<?= $config['version'] ?>"></script>
    <script defer src="online/table.js?v=<?= $config['version'] ?>"></script>
</head>
<body>
<header>
    <a href="index.php?lang=<?= $lang ?>">← Web Skat AI</a>
    <span>♣ &nbsp; ONLINE</span>
    <a href="?lang=<?= $t('en', 'de') ?>"><?= $t('English', 'Deutsch') ?></a>
</header>
<p id="network" role="alert" hidden><?= $t('Verbindung unterbrochen. Neuer Versuch …', 'Connection interrupted. Retrying …') ?></p>
<main>
<?php endif; ?>
<form method="post" data-stamp="<?= $stamp ?>">
    <input type="hidden" name="csrf" value="<?= $csrf ?>">
    <?php if ($error): ?><p role="alert"><?= $error ?></p><?php endif; ?>
    <?php if (!$table): ?>
        <h1><?= $t('Online spielen', 'Play online') ?></h1>
        <?php if ($view['expired']): ?>
            <p role="status"><?= $t('Der Tisch wurde geschlossen.', 'The table was closed.') ?></p>
        <?php endif; ?>
        <div class="lobby">
            <section>
                <h2><?= $t('Eigener Tisch', 'Host a table') ?></h2>
                <p><?= $t('Spiele mit einem weiteren Menschen und einem Bot oder mit zwei weiteren Menschen.',
                    'Play with one other person and a bot or with two other people.') ?></p>
                <?php skatOfferButton($lang); ?>
            </section>
            <section>
                <h2><?= $t('Wartende Spieler', 'Waiting players') ?> · <?= count($view['offers']) ?></h2>
                <?php if (!$view['offers']): ?>
                    <p><?= $t('Noch kein offener Tisch. Biete selbst ein Spiel an.', 'No open tables yet. Offer a game to get started.') ?></p>
                <?php endif; ?>
                <?php if ($view['offers']): ?>
                    <label class="name"><?= $t('Dein Spielername', 'Your player name') ?>
                        <input name="name" value="<?= $name ?>" maxlength="20" required autocomplete="off"
                            placeholder="<?= $t('Name eingeben', 'Enter name') ?>">
                    </label>
                <?php endif; ?>
                <?php foreach ($view['offers'] as $offer): ?>
                    <article>
                        <strong><?= $escape(implode(' · ', $offer['names'])) ?></strong>
                        <p><?= $mode($offer['humans']) ?> · <?= count($offer['names']) ?>/<?= $offer['humans'] ?></p>
                        <button name="join" value="<?= $offer['id'] ?>"><?= $t('Beitreten', 'Join') ?></button>
                    </article>
                <?php endforeach; ?>
            </section>
        </div>
        <p><?= $t('Der Tisch startet automatisch, sobald alle Plätze besetzt sind.', 'Play starts automatically when all seats are filled.') ?></p>
    <?php else:
        $seat = $view['seat'];
        $names = array_map($escape, $table['names']);
        $r = $table['round'];
        ?>
        <input type="hidden" name="id" value="<?= $table['id'] ?>">
        <input type="hidden" name="revision" value="<?= $table['revision'] ?>">
        <div class="line"><strong><?= $mode($table['humans']) ?></strong>
            <button class="quiet" formnovalidate name="action" value="leave"
                data-confirm="<?= $r ? $t('Tisch für alle schließen?', 'Close table for everyone?') : '' ?>">
                <?= !$r && !$seat ? $t('Angebot zurückziehen', 'Withdraw offer') : $t('Tisch verlassen', 'Leave table') ?>
            </button>
        </div>
        <?php if (!$r): ?>
            <section>
                <h1><?= $t('Warten auf Mitspieler', 'Waiting for players') ?></h1>
                <p><?= implode(' · ', $names) ?> (<?= count($names) ?>/<?= $table['humans'] ?>)</p>
                <p><?= $t('Lass diese Seite geöffnet. Deine Mitspieler finden dich unter „Wartende Spieler“.', 'Keep this page open. Others can find you under “Waiting players”.') ?></p>
            </section>
        <?php else:
            require __DIR__ . '/online/view.php';
        endif; ?>
    <?php endif; ?>
</form>
<?php if (!$fragment): ?>
</main>
<footer>Web Skat AI · <?= $config['version'] ?></footer>
<?php skatOfferDialog($lang); ?>
</body>
</html>
<?php endif; ?>
