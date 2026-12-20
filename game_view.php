<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    20.12.2026
 * Letzte Bearbeitung:  20.12.2026
 * Version:             0.9.9.14
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);

require_once __DIR__ . '/language.php';
require_once __DIR__ . '/engine/cards.php';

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
    ?array $settlement
): void {
    ?>
    <h2 id="resultTitle" tabindex="-1" autofocus><?= tr('Partie beendet') ?></h2>
    <?php if ($state === null): ?>
        <p class="result-outcome"><?= tr('Eingepasst – alle Spieler passen.') ?></p>
        <p><?= tr('Keine Spielpunkte.') ?></p>
        <?php return; ?>
    <?php endif; ?>
    <?php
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
