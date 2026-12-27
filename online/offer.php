<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  27.12.2026
 * Version:             0.9.9.46
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);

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

function skatOfferDialog(string $lang): void
{
    $en = $lang === 'en';
    ?>
    <dialog id="offerDialog" aria-labelledby="offerTitle" aria-describedby="offerHelp">
        <form id="offerForm" method="post" action="online.php?lang=<?= $lang ?>">
            <input type="hidden" name="csrf" value="<?= $_SESSION['online_csrf'] ?>">
            <h2 id="offerTitle"><?= $en ? 'Offer an online game' : 'Online-Spielangebot machen' ?></h2>
            <p id="offerHelp"><?= $en
                ? 'You start in forehand. A three-second countdown starts when all seats are filled.'
                : 'Du spielst zuerst in Vorhand. Sobald alle Plätze besetzt sind, startet ein Countdown von drei Sekunden.' ?></p>
            <label for="offerName"><?= $en ? 'Your player name' : 'Dein Spielername' ?></label>
            <input id="offerName" name="name" maxlength="20" required autocomplete="off"
                value="<?= htmlspecialchars($_SESSION['online_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                placeholder="<?= $en ? 'Enter name' : 'Name eingeben' ?>">
            <label for="offerMode"><?= $en ? 'Variant' : 'Variante' ?></label>
            <select id="offerMode" name="humans">
                <option value="2"><?= $en ? 'Human vs. Human vs. Bot' : 'Mensch vs. Mensch vs. Bot' ?></option>
                <option value="3"><?= $en ? 'Human vs. Human vs. Human' : 'Mensch vs. Mensch vs. Mensch' ?></option>
            </select>
            <label for="offerGames"><?= $en ? 'Number of games' : 'Anzahl der Spiele' ?></label>
            <select id="offerGames" name="games" required>
                <?php foreach ([3, 6, 12] as $games): ?>
                    <option value="<?= $games ?>"><?= $games ?> <?= $en ? 'games' : 'Spiele' ?></option>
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
            <input id="waitingName" name="name" maxlength="20" required autocomplete="off"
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
