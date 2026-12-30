<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    30.12.2026
 * Letzte Bearbeitung:  30.12.2026
 * Version:             0.9.9.94
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
if (!isset($series, $names, $table, $t)) {
    http_response_code(404);
    exit;
}
$games = $series['games'] ?? [];
$completed = $series['number'] - (int) ($table['round']['phase'] !== 'end');
$verbs = ['bid' => $t('Reizen', 'Bid'), 'hold' => $t('Halten', 'Hold'), 'pass' => $t('Passen', 'Pass')];
$best = max($series['scores']);
?>
<div class="score-total">
    <small><?= sprintf($t('Spiel %d von %d', 'Game %d of %d'), $series['number'], $series['limit']) ?></small>
    <table class="standings">
        <thead><tr><th><?= $t('Spieler', 'Player') ?></th><th><?= $t('Gesamtpunkte', 'Total points') ?></th></tr></thead>
        <tbody>
        <?php foreach ($series['scores'] as $i => $points): ?>
            <tr<?= $points === $best && min($series['scores']) < $best ? ' class="top-score"' : '' ?>>
                <td><?= $names[$i] ?></td><td><?= $points ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<h3><?= $t('Einzelspiele', 'Game history') ?></h3>
<?php if (!$completed): ?>
    <p><?= $t('Nach dem ersten Spiel siehst du hier die Abrechnung.', 'The first result will appear here after the game.') ?></p>
<?php elseif ($completed > count($games)): ?>
    <p><?= $t('Für frühere Spiele liegen nur die Gesamtpunkte vor.', 'Only totals are available for earlier games.') ?></p>
<?php endif; ?>
<?php foreach (array_reverse($games, true) as $number => $entry):
    $solo = $entry['solo'];
    $label = $solo === null ? $t('Eingepasst', 'All passed') : skatContractLabel($entry['contract'], $lang);
    $points = $entry['result']['score'] ?? 0;
    ?>
    <details class="score-game" data-game="<?= $number ?>">
        <summary>
            <span><?= $t('Spiel', 'Game') ?> <?= $number ?> · <?= $solo === null ? '' : $names[$solo] . ' · ' ?><?= $label ?></span>
            <b class="<?= $points < 0 ? 'lost' : 'earned' ?>"><?= $points ? sprintf('%+d', $points) : '0' ?></b>
        </summary>
        <div class="score-breakdown">
            <p><?= $t('Geber', 'Dealer') ?> · <?= $names[$entry['dealer']] ?></p>
            <details>
                <summary><?= $t('Reizverlauf', 'Bidding history') ?></summary>
                <ol>
                <?php foreach ($entry['log'] as $bid): ?>
                    <li><?= $names[$bid['player']] ?> · <?= $verbs[$bid['action']] ?>
                        <?= $bid['action'] === 'pass' ? '' : $bid['value'] ?></li>
                <?php endforeach; ?>
                </ol>
            </details>
            <?php skatResultSummary($names, $solo === null ? null : $entry, $label, $solo, $entry['bid'], $entry['result'] ?? null, false); ?>
            <h4><?= $t('Stand nach diesem Spiel', 'Scores after this game') ?></h4>
            <dl class="result-data">
                <?php foreach ($entry['scores'] as $i => $score): ?>
                    <dt><?= $names[$i] ?></dt><dd><?= $score ?></dd>
                <?php endforeach; ?>
            </dl>
        </div>
    </details>
<?php endforeach; ?>
