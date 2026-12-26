<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  26.12.2026
 * Version:             0.9.9.17
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
$config=require __DIR__.'/config.php';
require_once __DIR__.'/engine/bot.php';
require_once __DIR__ . '/training/access.php';
require_once __DIR__ . '/storage/files.php';
skatStartSession();
$_SESSION['online_csrf'] ??= bin2hex(random_bytes(24));
if (isset($_GET['lang']) && in_array($_GET['lang'], ['de', 'en'], true)) {
    $_SESSION['skat_lang'] = $_GET['lang'];
}
$lang = $_SESSION['skat_lang'] ?? 'de';
require_once __DIR__ . '/game_view.php';
require_once __DIR__ . '/online/offer.php';
require_once __DIR__ . '/storage/games.php';
require_once __DIR__ . '/engine/bot_protocol.php';
// Ein alter Browser-Tab darf weder eine neue Partie starten noch die falsche herunterladen.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['download'] ?? '') === 'bot-protocol') {
    $game = $_SESSION['skat_game'] ?? null;
    session_write_close();
    if (!isset($game['id']) || ($_GET['game'] ?? '') !== $game['id']) {
        http_response_code(409);
        exit;
    }
    $protocol = skatBotProtocol($game, skatBotStorageId($game['id']), $config['version']);
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="skat-bot-' . gmdate('Ymd-His') . '.json"');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($protocol, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}
if (isset($_GET['play']) && in_array($_GET['play'], ['human', 'bot'], true)) {
    $_SESSION['skat_play'] = $_GET['play'];
}
if (($_SESSION['skat_play'] ?? 'bot') === 'human') {
    require __DIR__ . '/human.php';
    exit;
}
$_SESSION['skat_bot_storage_csrf'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'retry_save') {
    $game = $_SESSION['skat_game'] ?? null;
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['skat_bot_storage_csrf'], $_POST['csrf'])
        || !is_array($game) || ($_POST['game'] ?? '') !== $game['id']) {
        http_response_code(403);
        exit;
    }
    $id = skatBotStorageId($game['id']);
    skatSaveGame('bot', $id, static fn() => skatBotProtocol($game, $id, $config['version']), true);
    header('Location: index.php', true, 303);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requested = $_POST['mode'] ?? 'auto';
    if (!is_string($requested) || !in_array($requested, array_merge(['auto'], SkatRules::GAMES), true)) {
        $requested = 'auto';
    }
    unset($_SESSION['skat_game']);
    $_SESSION['skat_mode'] = $requested;
    header('Location: index.php', true, 303);
    exit;
}
$mode = $_SESSION['skat_mode'] ?? $_GET['mode'] ?? 'auto';
if (!is_string($mode) || !in_array($mode, array_merge(['auto'], SkatRules::GAMES), true)) {
    $mode = 'auto';
}
if (!isset($_SESSION['skat_game']) || !isset($_SESSION['skat_game']['id'], $_SESSION['skat_game']['result']['frames'])) {
    $_SESSION['skat_game'] = [
        'id' => bin2hex(random_bytes(16)),
        'mode' => $mode,
        'program_version' => $config['version'],
        'result' => $mode === 'auto' ? SkatBot::auctionGame() : ['mode' => $mode, 'auction' => null, 'frames' => SkatBot::simulate($mode)],
    ];
}
$saved = $_SESSION['skat_game'];
require_once __DIR__ . '/storage/ratings.php';
$storageId = skatBotStorageId($saved['id']);
$saveStatus = skatSaveGame('bot', $storageId, static fn() => skatBotProtocol($saved, $storageId, $config['version']));
$elo = $_SESSION['skat_saved_game_bot']['elo'] ?? null;
$botRatings = $elo === null
    ? skatRatingSnapshot($saved['id'], 'bot')
    : array_map(static fn(float $value): int => (int) round($value), $elo['before']);
$storageCsrf = $_SESSION['skat_bot_storage_csrf'];
session_write_close();
$mode = $saved['mode'];
$result = $saved['result'];
$frames = $result['frames'];
$winner = $result['auction']['declarer'] ?? null;
$contractLabel = $result['mode'] === null ? tr('Eingepasst') : skatContractLabel([
    'mode' => $result['mode'],
    'hand' => $result['auction']['hand'] ?? false,
    'announcement' => $result['auction']['announcement'] ?? 'none',
], $lang);
$passed = $mode === 'auto' && $winner === null;
?>
<!doctype html>
<html lang="<?= $lang ?>">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Web Skat AI</title>
        <link rel="stylesheet" href="assets/css/style.css?v=<?= htmlspecialchars($config['version']) ?>">
        <link rel="stylesheet" href="online/offer.css?v=<?= $config['version'] ?>">
        <script defer src="online/offer.js?v=<?= $config['version'] ?>"></script>
    </head>
    <body>
        <main>
            <div class="game-layout">
                <div class="table-column">
                    <div class="table">
                        <div class="opponents">
                            <?php foreach([1,2] as $p):?>
                            <section class="bot-seat" id="seat<?= $p ?>">
                                <h2 class="bot-avatar" ><span id="label<?= $p ?>">Bot <?= $p + 1 ?></span> <small class="bot-elo"><?= htmlspecialchars(skatRatingLabel($botRatings[$p])) ?></small></h2>
                                
                                <div class="hand" id="hand<?= $p ?>">
                                </div>
                            </section>
                            <?php endforeach;?>
                        </div>
                        <section class="skat">
                            <div class="center-cards">
                                <div id="contractNotice" role="status" hidden><small><?= tr('Aktuelles Spiel') ?></small><strong id="contractNoticeName"></strong><small id="contractNoticePlayer"></small></div>
                                <div id="skatBox"><span>Skat</span><div id="skat"></div></div>
                                <div>
                                    <div id="auctionDisplay" hidden><p id="auctionLive" aria-live="polite"></p><div id="auctionHistory"></div></div><h2 id="trickTitle"><?= tr('Aktueller Stich') ?></h2>
                                    <div id="endMessage" role="status" hidden><strong><?= tr('Partie beendet') ?></strong><small><?= tr('Alle zehn Stiche sind gespielt. Eine neue Partie kann gestartet werden.') ?></small></div>
                                    <div id="trick">
                                    </div>
                                </div>
                            </div>

                        </section>

                        <section class="bot-seat" id="seat0">
                        <h2 class="bot-avatar" ><span id="label0">Bot 1</span> <small class="bot-elo"><?= htmlspecialchars(skatRatingLabel($botRatings[0])) ?></small></h2>
                        
                        <div class="hand" id="hand0">
                        </div>
                        </section>

                    </div>
                </div>
                <aside class="scoreboard">
                    <nav aria-label="Language" style="text-align:right;font-size:12px;margin-bottom:6px"><a href="?lang=de" <?= $lang === 'de' ? 'aria-current="true"' : '' ?>>Deutsch</a> | <a href="?lang=en" <?= $lang === 'en' ? 'aria-current="true"' : '' ?>>English</a>
                        <?php if (skatTrainingAllowed($_SERVER)): ?>
                            · <a href="training/?lang=<?= $lang ?>"><?= $lang === 'en' ? 'Bot training' : 'Bot-Training' ?></a>
                        <?php endif; ?>
                    </nav>
                    <form method="post" id="newGameForm">
                        <fieldset class="play-mode">
                            <legend><?= tr('Spielmodus') ?></legend>
                            <label><input type="checkbox" id="botMode" checked> Bot vs. Bot</label>
                            <label><input type="checkbox" id="humanMode"> <?= tr('Mensch vs. Bot') ?></label>
                            <p id="humanNotice" role="status" hidden><?= tr('Mensch vs. Bot – noch nicht implementiert.') ?></p>
                        </fieldset>
                        <input type="hidden" name="mode" value="auto">
                    </form>
                    <?php skatOnlineMenu($lang); ?>
                    <div class="game-settings">
                        <label class="sound-setting"><input type="checkbox" id="auctionSound" checked> <?= tr('Ton') ?> <span id="soundState"><?= tr('an') ?></span></label>
                        <label for="cardSize"><?= tr('Kartengröße:') ?> <output id="cardSizeValue">100 %</output></label>
                        <input type="range" id="cardSize" min="70" max="130" step="5" value="100">
                        <label for="gameSpeed"><?= tr('Spielgeschwindigkeit:') ?> <output id="gameSpeedValue"><?= tr('0,9 s/Zug') ?></output></label>
                        <input type="range" id="gameSpeed" min="100" max="5400" step="100" value="900">

                    </div>
                    <div class="game-controls">
                        <button id="newGame" type="submit" form="newGameForm"><?= tr('Neue Partie') ?></button>
                        <button id="start" type="button"><?= tr('Start / Fortsetzen') ?></button>
                        <button id="step" type="button"><?= tr('Einzelschritt') ?></button>
                        <button id="pause" type="button"><?= tr('Pause') ?></button>
                        <button id="showGameResult" type="button" aria-haspopup="dialog" hidden><?= tr('Spielabrechnung') ?></button>
                    </div>
                    <dialog id="gameResultDialog" aria-labelledby="resultTitle">
                        <?php skatResultSummary(
                            ['Bot 1', 'Bot 2', 'Bot 3'],
                            $passed ? null : $frames[array_key_last($frames)],
                            $contractLabel,
                            $winner,
                            $result['auction']['bid'] ?? null,
                            $result['auction']['settlement'] ?? null
                        ); ?>
                        <p role="status"><?= htmlspecialchars(skatSaveLabel($saveStatus, $lang), ENT_QUOTES, 'UTF-8') ?></p>
                        <p>
                            <a class="protocol-download" href="index.php?download=bot-protocol&amp;game=<?= rawurlencode($saved['id']) ?>" download>
                                <?= tr('Spielprotokoll herunterladen (JSON)') ?>
                            </a>
                        </p>
                        <form method="dialog" class="game-controls result-actions">
                            <button type="submit" form="newGameForm"><?= tr('Neue Skatrunde') ?></button>
                            <?php if ($saveStatus === 'failed'): ?>
                                <button type="submit" form="retrySaveForm"><?= $lang === 'en' ? 'Retry save' : 'Speicherung erneut versuchen' ?></button>
                            <?php endif; ?>
                            <button type="submit"><?= tr('Ergebnis schließen') ?></button>
                        </form>
                    </dialog>
                    <h2><?= tr('Spielübersicht') ?></h2>
                    
                    <p><?= tr('Spielart:') ?> <strong id="actualMode"><?= $contractLabel ?></strong></p>
                    <?php if ($winner !== null): ?><p id="auctionWinner"><?= tr('Alleinspieler:') ?> Bot <?= $winner + 1 ?> · <?= tr('Reizwert') ?> <?= $result['auction']['bid'] ?></p><?php endif; ?>
                    <?php if ($mode === 'auto'): ?><details id="auctionDetails"><summary><?= tr('Reizprotokoll') ?></summary><?php foreach ($result['auction']['log'] as $entry): ?><p>Bot <?= $entry['player'] + 1 ?>: <?= tr(['pass'=>'passt','bid'=>'reizt','hold'=>'hält'][$entry['action']]) ?> <?= $entry['value'] ?></p><?php endforeach; ?></details><?php endif; ?>
                    <p id="activeBot"></p>
                    <p id="status" aria-live="polite"></p>
                    <table>
                        <thead>
                            <tr>
                                <th><?= tr('Spieler') ?></th><th><?= tr('Stiche') ?></th><th><?= tr('Augen') ?></th>
                            </tr>
                        </thead>
                        <tbody id="scores">
                        </tbody>
                    </table>
                    <p id="remaining"></p>
                    <p role="status"><?= htmlspecialchars(skatSaveLabel($saveStatus, $lang), ENT_QUOTES, 'UTF-8') ?></p>
                    <?php if ($saveStatus === 'failed'): ?>
                    <form method="post" id="retrySaveForm">
                        <input type="hidden" name="action" value="retry_save">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($storageCsrf) ?>">
                        <input type="hidden" name="game" value="<?= htmlspecialchars($saved['id']) ?>">
                        <button type="submit"><?= $lang === 'en' ? 'Retry save' : 'Speicherung erneut versuchen' ?></button>
                    </form>
                    <?php endif; ?>
                    <p><a id="protocolLink" href="protokoll.php" target="_blank" rel="noopener"><?= tr('Spielprotokoll öffnen') ?></a></p>
                </aside>
            </div>
            <footer class="game-footer">
                <strong>Web Skat AI</strong><span>Version <?=htmlspecialchars($config['version'])?> – <?= tr('Entwicklung:') ?> ChatGPT / Dr. R. Urban</span><a href="assets/cards/README.md"><?= tr('Kartengrafiken:') ?> SVG-cards (LGPL-2.1)</a>
            </footer>
        </main>
        <script type="application/json" id="auction"><?= json_encode(['originalDeal' => $result['auction']['originalDeal'] ?? null, 'hand' => $result['auction']['hand'] ?? false, 'winner' => $winner, 'passed' => $passed, 'log' => $result['auction']['log'] ?? [], 'automatic' => $mode === 'auto', 'mode' => $result['mode'], 'settlement' => $result['auction']['settlement'] ?? null, 'id' => $saved['id'], 'elo' => $elo], JSON_THROW_ON_ERROR) ?></script>
        <script type="application/json" id="frames"><?=json_encode($frames,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR)?></script>
        <script src="assets/js/game.js?v=<?= htmlspecialchars($config['version']) ?>"></script>
        <script>
            (() => {
                const bot = document.getElementById('botMode');
                const human = document.getElementById('humanMode');
                const notice = document.getElementById('humanNotice');
                const button = document.getElementById('newGame');
                function selectHuman(selected) {
                    human.checked = selected;
                    bot.checked = !selected;
                    if (selected) window.location.href = '?play=human';
                }
                bot.addEventListener('change', () => selectHuman(!bot.checked));
                human.addEventListener('change', () => selectHuman(human.checked));
                button.form.addEventListener('submit', event => {
                    event.preventDefault();
                    if (human.checked || button.disabled) return;
                    const form = button.form;
                    button.disabled = true;
                    if (!document.getElementById('auctionSound').checked) {
                        form.submit();
                        return;
                    }
                    // Kurzer Mischton vor dem Laden der neu ausgeteilten Partie.
                    let context;
                    try {
                        const Audio = window.AudioContext || window.webkitAudioContext;
                        context = new Audio();
                        const duration = 0.32;
                        const buffer = context.createBuffer(1, Math.ceil(context.sampleRate * duration), context.sampleRate);
                        const data = buffer.getChannelData(0);
                        for (let i = 0; i < data.length; i++) {
                            const t = i / context.sampleRate;
                            data[i] = (Math.random() * 2 - 1) * Math.pow(Math.sin(Math.PI * (t * 15 % 1)), 4) * (1 - t / duration) * 0.35;
                        }
                        const source = context.createBufferSource();
                        const filter = context.createBiquadFilter();
                        filter.type = 'bandpass';
                        filter.frequency.value = 1800;
                        source.buffer = buffer;
                        source.connect(filter);
                        filter.connect(context.destination);
                        let submitted = false;
                        const finish = () => {
                            if (submitted) return;
                            submitted = true;
                            context.close().catch(() => {});
                            form.submit();
                        };
                        source.onended = finish;
                        setTimeout(finish, 600);
                        context.resume().then(() => source.start()).catch(finish);
                    } catch (error) {
                        form.submit();
                    }
                });
                selectHuman(false);
            })();
        </script>
    <?php skatOfferDialog($lang); ?>
</body>
</html>
