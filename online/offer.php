<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  30.12.2026
 * Version:             0.9.9.90
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

// Die gleiche Einladung am lokalen Spieltisch und in der Online-Lobby.
function skatOfferButton(string $lang): void
{
    ?>
    <button class="offer-open" type="button" aria-haspopup="dialog" aria-controls="offerDialog">
        <span aria-hidden="true">+</span>
        <?= $lang === 'en' ? 'Offer an online game' : 'Online-Spielangebot machen' ?>
    </button>
    <?php
}

function skatWaitingButton(string $lang, ?int $count = null): void
{
    ?>
    <button class="waiting-open" type="button" <?= $count > 0 ? 'data-available' : '' ?>
            aria-live="polite" aria-haspopup="dialog" aria-controls="offerDialog">
        <?= $lang === 'en' ? 'Waiting players' : 'Wartende Spieler' ?><?= $count === null ? '' : ' · ' . $count ?>
    </button>
    <?php
}

function skatOnlineMenu(string $lang): void
{
    ?>
    <div class="offer-menu">
        <?php if (isset($_SESSION['online_table'])): ?>
            <a href="online.php?lang=<?= $lang ?>"><?= $lang === 'en' ? 'Resume online game' : 'Online-Partie fortsetzen' ?></a>
        <?php else:
            skatOfferButton($lang);
            skatWaitingButton($lang);
        endif; ?>
    </div>
    <?php
}

// Lokale Tische, Protokoll und Training verfolgen nur das eigene offene Angebot.
function skatWatchOffer(string $prefix = ''): void
{
    $id = $_SESSION['online_waiting'] ?? null;
    if (!$id || $id !== ($_SESSION['online_table'] ?? null)) return;
    ?>
    <script defer src="<?= $prefix ?>online/watch.js?v=<?= SKAT_CONFIG['version'] ?>"
        data-table="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"
        data-interval="<?= SKAT_CONFIG['poll']['active_ms'] ?>"></script>
    <?php
}

function skatOfferDialog(string $lang, bool $atTable = false): void
{
    if (!$atTable) skatWatchOffer();
    $online = SKAT_CONFIG['online'];
    $en = $lang === 'en';
    ?>
    <dialog id="offerDialog" aria-labelledby="offerTitle" aria-describedby="offerHelp">
        <form id="offerForm" method="post" action="online.php?lang=<?= $lang ?>">
            <input type="hidden" name="csrf" value="<?= $_SESSION['online_csrf'] ?>">
            <h2 id="offerTitle"><?= $en ? 'Offer an online game' : 'Online-Spielangebot machen' ?></h2>
            <p id="offerHelp"><?= sprintf($en
                ? 'You automatically join an open table with the same variant and number of games. Otherwise you open a table. Play starts %d seconds after the last seat fills.'
                : 'Bei gleicher Variante und Spielanzahl trittst du automatisch einem offenen Tisch bei. Sonst eröffnest du einen Tisch. Sind alle Plätze belegt, startet das Spiel nach %d Sekunden.', $online['start_s']) ?></p>
            <label for="offerName"><?= $en ? 'Your player name' : 'Dein Spielername' ?></label>
            <input id="offerName" name="name" maxlength="<?= $online['name_length'] ?>" required autocomplete="off"
                value="<?= htmlspecialchars($_SESSION['online_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                placeholder="<?= $en ? 'Enter name' : 'Name eingeben' ?>">
            <label for="offerMode"><?= $en ? 'Variant' : 'Variante' ?></label>
            <select id="offerMode" name="humans">
                <option value="1"<?= $online['default_humans'] === 1 ? ' selected' : '' ?>><?= $en ? 'Human vs. Bot vs. Bot' : 'Mensch vs. Bot vs. Bot' ?></option>
                <option value="2"<?= $online['default_humans'] === 2 ? ' selected' : '' ?>><?= $en ? 'Human vs. Human vs. Bot' : 'Mensch vs. Mensch vs. Bot' ?></option>
                <option value="3"<?= $online['default_humans'] === 3 ? ' selected' : '' ?>><?= $en ? 'Human vs. Human vs. Human' : 'Mensch vs. Mensch vs. Mensch' ?></option>
            </select>
            <label for="offerGames"><?= $en ? 'Number of games' : 'Anzahl der Spiele' ?></label>
            <select id="offerGames" name="games" required>
                <?php foreach ($online['games'] as $games): ?>
                    <option value="<?= $games ?>"<?= $games === $online['default_games'] ? ' selected' : '' ?>><?= $games ?> <?= $en ? 'games' : 'Spiele' ?></option>
                <?php endforeach; ?>
            </select>
            <button class="offer-publish" name="action" value="create"><?= $en ? 'Publish offer' : 'Angebot veröffentlichen' ?></button>
            <button class="offer-cancel" type="button"><?= $en ? 'Cancel' : 'Abbrechen' ?></button>
        </form>
        <form id="waitingForm" method="post" action="online.php?lang=<?= $lang ?>" hidden>
            <input type="hidden" name="csrf" value="<?= $_SESSION['online_csrf'] ?>">
            <h2 id="waitingTitle"><?= $en ? 'Waiting players' : 'Wartende Spieler' ?></h2>
            <p id="waitingHelp" role="status"></p>
            <label for="waitingName"><?= $en ? 'Your player name' : 'Dein Spielername' ?></label>
            <input id="waitingName" name="name" maxlength="<?= $online['name_length'] ?>" required autocomplete="off"
                value="<?= htmlspecialchars($_SESSION['online_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                placeholder="<?= $en ? 'Enter name' : 'Name eingeben' ?>">
            <label for="waitingTable"><?= $en ? 'Open tables' : 'Offene Tische' ?></label>
            <select id="waitingTable" name="join" required disabled></select>
            <small id="waitingVariant"></small>
            <p id="waitingError" role="alert" hidden></p>
            <button type="submit" class="offer-publish" disabled><?= $en ? 'Join' : 'Beitreten' ?></button>
            <button class="offer-cancel" type="button"><?= $en ? 'Cancel' : 'Abbrechen' ?></button>
        </form>
    </dialog>
    <?php
}
