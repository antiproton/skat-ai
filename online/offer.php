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

function skatOnlineMenu(string $lang): void
{
    $resume = isset($_SESSION['online_table']);
    ?>
    <div class="offer-menu">
        <?php if (!$resume) skatOfferButton($lang); ?>
        <a href="online.php?lang=<?= $lang ?>">
            <?= $resume ? ($lang === 'en' ? 'Resume online game' : 'Online-Partie fortsetzen')
                : ($lang === 'en' ? 'Waiting players' : 'Wartende Spieler') ?>
        </a>
    </div>
    <?php
}

function skatOfferDialog(string $lang): void
{
    $en = $lang === 'en';
    ?>
    <dialog id="offerDialog" aria-labelledby="offerTitle" aria-describedby="offerHelp">
        <form method="post" action="online.php?lang=<?= $lang ?>">
            <input type="hidden" name="csrf" value="<?= $_SESSION['online_csrf'] ?>">
            <h2 id="offerTitle"><?= $en ? 'Offer an online game' : 'Online-Spielangebot machen' ?></h2>
            <p id="offerHelp"><?= $en
                ? 'You start in forehand. Play begins as soon as all seats are filled.'
                : 'Du spielst zuerst in Vorhand. Sobald alle Plätze besetzt sind, beginnt die Partie.' ?></p>
            <label for="offerName"><?= $en ? 'Your player name' : 'Dein Spielername' ?></label>
            <input id="offerName" name="name" maxlength="20" required autocomplete="off"
                value="<?= htmlspecialchars($_SESSION['online_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                placeholder="<?= $en ? 'Enter name' : 'Name eingeben' ?>">
            <label for="offerMode"><?= $en ? 'Variant' : 'Variante' ?></label>
            <select id="offerMode" name="humans">
                <option value="2"><?= $en ? 'Human vs. Human vs. Bot' : 'Mensch vs. Mensch vs. Bot' ?></option>
                <option value="3"><?= $en ? 'Human vs. Human vs. Human' : 'Mensch vs. Mensch vs. Mensch' ?></option>
            </select>
            <button class="offer-publish" name="action" value="create"><?= $en ? 'Publish offer' : 'Angebot veröffentlichen' ?></button>
            <button class="offer-cancel" type="button"><?= $en ? 'Cancel' : 'Abbrechen' ?></button>
        </form>
    </dialog>
    <?php
}
