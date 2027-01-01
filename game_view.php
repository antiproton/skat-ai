<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    20.12.2026
 * Letzte Bearbeitung:  01.01.2027
 * Version:             0.9.9.128
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/config.php';

require_once __DIR__ . '/language.php';
require_once __DIR__ . '/engine/cards.php';

// Nur die für die Oberfläche bestimmten Werte als HTML-Attribut ausgeben.
function skatBrowserSettings(bool $online): string
{
    $settings = ['poll' => SKAT_CONFIG['poll']];
    if ($online) {
        $settings['chat'] = array_intersect_key(SKAT_CONFIG['chat'], array_flip([
            'message_length', 'connect_s', 'video_width', 'video_height', 'stun',
        ]));
    } else {
        $settings['local'] = SKAT_CONFIG['local'];
    }
    return htmlspecialchars(json_encode($settings, JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8');
}

function skatBrand(): string
{
    return htmlspecialchars(SKAT_CONFIG['app_name'], ENT_QUOTES, 'UTF-8');
}

// Dieselben SVG-Karten für die Hand, den Spieltisch und beide Abrechnungen.
function skatCard(?array $card, int $i = 0, int $count = 1, bool $playable = false): void
{
    $suits = ['C' => 'club', 'S' => 'spade', 'H' => 'heart', 'D' => 'diamond'];
    $ranks = ['A' => '1', 'J' => 'jack', 'Q' => 'queen', 'K' => 'king'];
    $symbol = $card === null ? 'back' : $suits[$card['suit']] . '_' . ($ranks[$card['rank']] ?? $card['rank']);
    $label = $card === null ? tr('Verdeckte Karte') : htmlspecialchars($card['id'], ENT_QUOTES, 'UTF-8');
    $offset = $i - ($count - 1) / 2;
    $angle = $offset * 3.5;
    $lift = 27 * ($offset / 4.5) ** 2;
    echo '<svg class="card' . ($playable ? ' playable' : '') . '" '
        . ($playable ? 'tabindex="0" role="button"' : 'role="img"') . ' aria-label="' . $label . '" '
        . 'viewBox="0 0 169.075 244.64" style="--angle:' . $angle . 'deg;--lift:' . $lift . 'px">'
        . '<use href="assets/cards/svg-cards.svg#' . $symbol . '"/></svg>';
}

// Nur der Inhalt ist gemeinsam. Speichern und Starten der nächsten Runde bleiben modusspezifisch.
function skatResultSummary(
    array $players,
    ?array $state,
    string $contractLabel,
    ?int $declarer,
    ?int $bid,
    ?array $settlement,
    bool $heading = true
): void {
    ?>
    <?php if ($heading): ?>
        <h2 id="resultTitle" tabindex="-1" autofocus><?= tr('Partie beendet') ?></h2>
    <?php endif; ?>
    <?php if ($state === null): ?>
        <p class="result-outcome"><?= tr('Eingepasst – alle Spieler passen.') ?></p>
        <p><?= tr('Keine Spielpunkte.') ?></p>
        <?php return; ?>
    <?php endif; ?>
    <?php
    global $lang;
    $skatEyes = SkatCards::countPoints($state['skat']);
    $wonTricks = array_count_values(array_column($state['history'], 'winner'));
    if ($settlement !== null && $declarer !== null):
        $details = $settlement['details'] ?? null;
        $winners = $settlement['won'] ? $players[$declarer]
            : implode(' &amp; ', array_diff_key($players, [$declarer => true]));
        $yesNo = static fn(bool $value): string => tr($value ? 'Ja' : 'Nein');
        ?>
        <p class="result-outcome">
            <?= $players[$declarer] ?> · <?= $contractLabel ?> · <?= tr($settlement['won'] ? 'gewonnen' : 'verloren') ?>
        </p>
        <dl class="result-data">
            <dt><?= tr('Gewinner') ?></dt><dd><?= $winners ?></dd>
            <dt><?= tr('Reizwert') ?></dt><dd><?= $bid ?></dd>
            <dt><?= tr('Alleinspieler / Gegenpartei') ?></dt>
            <dd><?= $settlement['eyes'] ?> : <?= $settlement['opponentEyes'] ?> <?= tr('Augen') ?></dd>
            <?php if ($details !== null): ?>
                <dt><?= tr('Spitzen') ?></dt>
                <dd><?= tr($details['with'] ? 'Mit' : 'Ohne') ?> <?= $details['matadors'] ?></dd>
                <dt><?= tr('Grundwert × Gewinnstufen') ?></dt><dd><?= $details['base'] ?> × <?= $details['factor'] ?></dd>
            <?php endif; ?>
            <?php if (($settlement['announcement'] ?? 'none') !== 'none'): ?>
                <dt><?= tr('Ansage erfüllt') ?></dt><dd><?= $yesNo($settlement['fulfilled']) ?></dd>
            <?php endif; ?>
            <dt>Schneider / Schwarz</dt>
            <dd><?= $details === null ? '–' : $yesNo($settlement['schneider']) . ' / ' . $yesNo($settlement['schwarz']) ?></dd>
            <dt><?= tr('Überreizt') ?></dt><dd><?= $yesNo($settlement['overbid']) ?></dd>
            <dt><?= tr('Spielwert') ?></dt><dd><?= $settlement['gameValue'] ?></dd>
            <?php if ($settlement['chargedValue'] !== $settlement['gameValue']): ?>
                <dt><?= tr('Abrechnungswert') ?></dt><dd><?= $settlement['chargedValue'] ?></dd>
            <?php endif; ?>
            <dt><?= tr('Spielpunkte des Alleinspielers') ?></dt>
            <dd class="result-score"><?= sprintf('%+d', $settlement['score']) ?></dd>
        </dl>
    <?php else: ?>
        <?php // Manuelle Simulationen ohne Reizung haben keinen Abrechnungswert. ?>
        <p class="result-outcome"><?= $contractLabel ?> · <?= tr('Keine Spielpunkte.') ?></p>
    <?php endif; ?>
    <table class="result-table">
        <thead>
            <tr>
                <th><?= tr('Spieler') ?></th><th><?= tr('Stiche') ?></th>
                <th><?= tr('Stichaugen') ?></th><th><?= tr('Gesamtaugen') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($players as $seat => $name): ?>
                <tr>
                    <td><?= $name ?><?= $seat === $declarer ? ' ★' : '' ?></td>
                    <td><?= $wonTricks[$seat] ?? 0 ?></td>
                    <td><?= $state['points'][$seat] ?></td>
                    <td><?= $state['points'][$seat] + ($seat === $declarer ? $skatEyes : 0) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (isset($state['gift'])):
                $gift = $state['gift']; ?>
                <tr>
                    <td><?= $lang === 'en' ? 'Rest conceded to ' : 'Rest geschenkt an ' ?><?= $gift['toSolo']
                        ? $players[$declarer] : ($lang === 'en' ? 'the defenders' : 'die Gegenspieler') ?></td>
                    <td><?= $gift['tricks'] ?></td><td><?= $gift['eyes'] ?></td><td><?= $gift['eyes'] ?></td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    <p>Skat · <?= $skatEyes ?> <?= tr('Augen') ?></p>
    <div class="result-skat">
        <?php foreach ($state['skat'] as $card) skatCard($card); ?>
    </div>
    <details>
        <summary><?= tr('Stichprotokoll') ?></summary>
        <table class="result-table">
            <thead>
                <tr>
                    <th>#</th><th><?= tr('Karten in Spielreihenfolge') ?></th>
                    <th><?= tr('Gewinner') ?></th><th><?= tr('Augen') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($state['history'] as $i => $entry): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td>
                            <?php foreach ($entry['plays'] as $play): ?>
                                <div><?= $players[$play['player']] ?>: <?= htmlspecialchars($play['card']['id']) ?></div>
                            <?php endforeach; ?>
                        </td>
                        <td><?= $players[$entry['winner']] ?></td>
                        <td><?= $entry['points'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </details>
    <?php
}

// Einheitliche Symbole für beide Seitenleisten.
function skatMenuIcon(string $icon): string
{
    $paths = [
        'training' => 'M4 20V4m0 16h16M8 16v-4m5 4V6m5 10V9',
        'mode' => 'M9 4h10v15H9zM6 6l-4 1 4 14 9-2M14 9v5m-2.5-2.5h5',
        'online' => 'M4 18v-1a5 5 0 0 1 10 0v1M6 7a3 3 0 1 0 6 0 3 3 0 1 0-6 0M16 5a3 3 0 0 1 0 6m1 2a5 5 0 0 1 4 5',
        'settings' => 'M4 7h3m4 0h9M4 17h9m4 0h3M7 7a2 2 0 1 0 4 0 2 2 0 1 0-4 0m6 10a2 2 0 1 0 4 0 2 2 0 1 0-4 0',
        'controls' => 'M3 5h18v14H3zM10 9l5 3-5 3z',
        'scores' => 'M4 4h16v16H4zM4 10h16M4 15h16M14 10v10',
        'new' => 'M4 10a8 8 0 1 1 1 7M4 4v6h6',
        'play' => 'M7 4l12 8-12 8z',
        'step' => 'M5 5l10 7-10 7zM19 5v14',
        'pause' => 'M8 5v14M16 5v14',
    ];
    return '<svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"'
        . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $paths[$icon] . '"/></svg>';
}

function skatSidebar(string $lang, bool $human): void
{
    $en = $lang === 'en';
    ?>
    <nav class="menu-nav" aria-label="Navigation">
        <a href="index.php?lang=<?= $lang ?>">← <?= $en ? 'Home' : 'Startseite' ?></a>
        <div>
            <a href="?play=<?= $human ? 'human' : 'bot' ?>&amp;lang=de" lang="de" aria-label="Deutsch" <?= !$en ? 'aria-current="true"' : '' ?>>DE</a>
            <a href="?play=<?= $human ? 'human' : 'bot' ?>&amp;lang=en" lang="en" aria-label="English" <?= $en ? 'aria-current="true"' : '' ?>>EN</a>
        </div>
        <?php if (skatTrainingAllowed($_SERVER)): ?>
            <a href="training/?lang=<?= $lang ?>"><?= skatMenuIcon('training') ?><?= $en ? 'Bot training' : 'Bot-Training' ?></a>
        <?php endif; ?>
    </nav>
    <details class="presence" hidden>
        <summary>
            <span class="presence-dot" aria-hidden="true"></span>
            <?= $en ? 'Who is online?' : 'Wer ist online?' ?>
            <span class="presence-count">…</span>
        </summary>
        <ul></ul>
    </details>
    <h2 class="menu-section"><?= skatMenuIcon('online') ?><?= $en ? 'Play online' : 'Online spielen' ?></h2>
    <?php skatOnlineMenu($lang); ?>
    <h2 class="menu-section"><?= skatMenuIcon('settings') ?><?= $en ? 'Settings' : 'Einstellungen' ?></h2>
    <div class="game-settings">
        <label class="sound-setting"><?= tr('Ton') ?>
            <?php if (!$human): ?><span id="soundState"><?= tr('an') ?></span><?php endif; ?>
            <input type="checkbox" role="switch" id="<?= $human ? 'humanSound' : 'auctionSound' ?>"<?= SKAT_CONFIG['local']['sound'] ? ' checked' : '' ?>>
        </label>
        <label for="cardSize"><?= $en ? 'Card size' : 'Kartengröße' ?><output id="cardSizeValue" for="cardSize"><?= SKAT_CONFIG['local']['card_percent'] ?> %</output></label>
        <input type="range" id="cardSize" min="70" max="130" step="5" value="<?= SKAT_CONFIG['local']['card_percent'] ?>">
        <?php if (!$human): ?>
            <label for="gameSpeed"><?= $en ? 'Game speed' : 'Spieltempo' ?><output id="gameSpeedValue" for="gameSpeed"><?= number_format(SKAT_CONFIG['local']['speed_ms'] / 1000, 1, $en ? '.' : ',', '') . ($en ? ' s/move' : ' s/Zug') ?></output></label>
            <input type="range" id="gameSpeed" min="100" max="5400" step="100" value="<?= SKAT_CONFIG['local']['speed_ms'] ?>">
        <?php endif; ?>
    </div>
    <fieldset class="play-mode">
        <legend><?= skatMenuIcon('mode') ?><?= tr('Spielmodus') ?></legend>
        <div class="mode-options">
            <label><input type="radio" name="localMode" id="botMode" <?= !$human ? 'checked' : '' ?>>Bot vs. Bot</label>
            <label><input type="radio" name="localMode" id="humanMode" <?= $human ? 'checked' : '' ?>><?= tr('Mensch vs. Bot') ?></label>
        </div>
    </fieldset>
    <h2 class="menu-section"><?= skatMenuIcon('controls') ?><?= $en ? 'Game controls' : 'Spielsteuerung' ?></h2>
    <?php
}
