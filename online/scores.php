<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    30.12.2026
 * Letzte Bearbeitung:  30.12.2026
 * Version:             0.9.9.103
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
$round = $table['round'];
$contractIcon = static function (array $contract): string {
    $symbol = ['H' => '♥', 'D' => '♦', 'S' => '♠', 'C' => '♣', 'grand' => 'G', 'null' => '0'][$contract['mode']];
    $color = in_array($contract['mode'], ['H', 'D'], true) ? ' red' : '';
    return '<span class="score-suit' . $color . '" aria-hidden="true">' . $symbol . '</span> ';
};
$showBids = static function (array $log) use ($t, $names, $verbs): void {
    if (!$log) return;
    ?>
    <details>
        <summary><?= $t('Reizverlauf', 'Bidding history') ?></summary>
        <ol>
            <?php foreach ($log as $bid): ?>
                <li><?= $names[$bid['player']] ?> · <?= $verbs[$bid['action']] ?>
                    <?= $bid['action'] === 'pass' ? '' : $bid['value'] ?></li>
            <?php endforeach; ?>
        </ol>
    </details>
<?php };
ob_start();
if ($round['phase'] !== 'end'):
    $auction = $round['auction'];
    $solo = $auction['winner'];
    $turn = OnlineRound::turn($round);
    $phase = match ($round['phase']) {
        'auction' => $t('Reizen', 'Bidding'),
        'choice' => $t('Skat oder Hand', 'Pick up or play hand'),
        'discard' => $t('Karten drücken', 'Discarding'),
        'declare' => $t('Spielansage', 'Declaration'),
        'play' => $contractIcon($round['contract']) . skatContractLabel($round['contract'], $lang),
    };
    // Nur ausgespielte Karten und öffentlich bestätigte Ansagen anzeigen.
    $state = $round['phase'] === 'play' ? OnlineRound::game($round)->state() : null;
    $history = $state['history'] ?? [];
    $tricks = array_count_values(array_column($history, 'winner'));
    $plays = static function (array $plays) use ($names): void {
        foreach ($plays as $play): ?>
            <div><?= $names[$play['player']] ?> · <?= htmlspecialchars($play['card']['id']) ?></div>
        <?php endforeach;
    };
    ?>
    <details class="score-game" data-game="live" open>
        <summary><span><?= $t('Aktuelles Spiel', 'Current game') ?> · <?= $phase ?></span></summary>
        <div class="score-breakdown">
            <dl class="result-data">
                <dt><?= $t('Geber', 'Dealer') ?></dt><dd><?= $names[$auction['dealer']] ?></dd>
                <?php if ($solo !== null): ?>
                    <dt><?= $t('Alleinspieler', 'Declarer') ?></dt><dd><?= $names[$solo] ?></dd>
                <?php endif; ?>
                <dt><?= $t('Reizwert', 'Bid') ?></dt><dd><?= $auction['bid'] ?: '–' ?></dd>
                <?php if ($turn !== null): ?>
                    <dt><?= $t('Am Zug', 'To play') ?></dt><dd><?= $names[$turn] ?></dd>
                <?php endif; ?>
            </dl>
            <?php $showBids($auction['log']); ?>
            <?php if ($state): ?>
                <table class="standings">
                    <thead><tr><th><?= $t('Spieler', 'Player') ?></th><th><?= $t('Stiche', 'Tricks') ?></th><th><?= $t('Stichaugen', 'Trick points') ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($names as $i => $name): ?>
                        <tr><td><?= $name ?></td><td><?= $tricks[$i] ?? 0 ?></td><td><?= $state['points'][$i] ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if ($state['trick']): ?>
                    <h4><?= $t('Aktueller Stich', 'Current trick') ?></h4>
                    <?php $plays($state['trick']); ?>
                <?php endif; ?>
                <?php if ($history): ?>
                    <details>
                        <summary><?= $t('Stichprotokoll', 'Trick history') ?> · <?= count($history) ?>/10</summary>
                        <?php foreach (array_reverse($history, true) as $i => $trick): ?>
                            <h4><?= ($i + 1) ?> · <?= $names[$trick['winner']] ?> +<?= $trick['points'] ?></h4>
                            <?php $plays($trick['plays']); ?>
                        <?php endforeach; ?>
                    </details>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </details>
<?php endif;
$live = ob_get_clean();
if (isset($_GET['live'])) {
    echo $live;
    return;
}
$previous = $series['previous'] ?? [];
$current = count($previous) + 1;
$totals = OnlineRound::totals($series);
$best = max($totals);
$lastSeries = $completed ? $series : ($previous[$current - 2] ?? null);
$lastNumber = $completed ?: ($lastSeries['limit'] ?? 0);
?>
<div class="score-total">
    <small><?= $t('Serie ', 'Series ') . $current ?> · <?= sprintf($t('Spiel %d von %d', 'Game %d of %d'), $series['number'], $series['limit']) ?></small>
    <table class="standings">
        <thead><tr><th><?= $t('Spieler', 'Player') ?></th><?php if ($previous): ?><th><?= $t('Serie ', 'Series ') . $current ?></th><?php endif; ?><th><?= $t('Gesamtpunkte', 'Total points') ?></th></tr></thead>
        <tbody>
        <?php foreach ($totals as $i => $points): ?>
            <tr<?= $points === $best && min($totals) < $best ? ' class="top-score"' : '' ?>>
                <td><?= $names[$i] ?></td>
                <?php if ($previous): ?><td><?= $series['scores'][$i] ?></td><?php endif; ?>
                <td><?= $points ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if (isset($lastSeries['games'][$lastNumber])):
        $last = $lastSeries['games'][$lastNumber];
        $player = $last['solo'];
        $change = $last['result']['score'] ?? 0;
        ?>
        <div class="score-last">
            <?php if ($player !== null) echo $contractIcon($last['contract']); ?>
            <div>
                <span><?= $previous ? $t('Serie ', 'Series ') . ($completed ? $current : $current - 1) . ' · ' : '' ?><?= $t('Letztes Spiel', 'Last game') ?> · <?= $lastNumber ?></span>
                <strong><?= $player === null ? $t('Eingepasst', 'All passed')
                    : $names[$player] . ' · ' . skatContractLabel($last['contract'], $lang) ?></strong>
            </div>
            <b class="<?= $change < 0 ? 'lost' : 'earned' ?>"><?= $change ? sprintf('%+d', $change) : '0' ?></b>
        </div>
    <?php endif; ?>
</div>
<div id="scoreLive"><?= $live ?></div>
<h3><?= $t('Einzelspiele', 'Game history') ?></h3>
<?php if ($previous):
    $selected = filter_var($_GET['serie'] ?? 0, FILTER_VALIDATE_INT);
    if (!$selected || !isset($previous[$selected - 1])) $selected = 0;
    ?>
    <select id="scoreSeries" aria-label="<?= $t('Serie auswählen', 'Select series') ?>">
        <option value="0"><?= $t('Serie ', 'Series ') . $current . $t(' · aktuell', ' · current') ?></option>
        <?php for ($n = $current - 1; $n >= 1; $n--): ?>
            <option value="<?= $n ?>"<?= $selected === $n ? ' selected' : '' ?>><?= $t('Serie ', 'Series ') . $n . $t(' · abgeschlossen', ' · completed') ?></option>
        <?php endfor; ?>
    </select>
    <?php if ($selected):
        $series = $previous[$selected - 1];
        $games = $series['games'] ?? [];
        $completed = $series['limit'];
        ?>
        <table class="standings">
            <thead><tr><th><?= $t('Spieler', 'Player') ?></th><th><?= $t('Serienpunkte', 'Series points') ?></th></tr></thead>
            <tbody>
            <?php foreach ($series['scores'] as $i => $points): ?>
                <tr><td><?= $names[$i] ?></td><td><?= $points ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php endif; ?>
<?php if (!$completed): ?>
    <p><?= $t('Nach dem ersten Spiel siehst du hier die Abrechnung.', 'The first result will appear here after the game.') ?></p>
<?php elseif ($completed > count($games)): ?>
    <?php
    // Der Beitrag genau einer fehlenden Partie ergibt sich aus der Differenz.
    $missing = array_diff(range(1, $completed), array_keys($games));
    $delta = $series['scores'];
    foreach ($games as $record) {
        if ($record['solo'] !== null) $delta[$record['solo']] -= $record['result']['score'];
    }
    ?>
    <?php if (count($missing) === 1): ?>
        <p><strong><?= $t('Spiel', 'Game') ?> <?= reset($missing) ?></strong>
            <?php foreach ($delta as $i => $value): if (!$value) continue; ?>
                · <?= $names[$i] ?> <?= sprintf('%+d', $value) ?>
            <?php endforeach; ?>
            <?= !array_filter($delta) ? $t('· 0 Punkte', '· 0 points') : '' ?>
        </p>
    <?php endif; ?>
    <p><?= $t('Kein gespeichertes Protokoll für Spiel', 'No saved record for game') ?> <?= implode(', ', $missing) ?>.</p>
<?php endif; ?>
<?php foreach (array_reverse($games, true) as $number => $entry):
    $solo = $entry['solo'];
    $label = $solo === null ? $t('Eingepasst', 'All passed') : skatContractLabel($entry['contract'], $lang);
    $points = $entry['result']['score'] ?? 0;
    ?>
    <details class="score-game" data-game="<?= ($selected ?? 0) ?: $current ?>-<?= $number ?>"<?= $number === array_key_last($games) ? ' open' : '' ?>>
        <summary>
            <span><?= $t('Spiel', 'Game') ?> <?= $number ?> · <?= $solo === null ? '' : $names[$solo] . ' · ' . $contractIcon($entry['contract']) ?><?= $label ?></span>
            <b class="<?= $points < 0 ? 'lost' : 'earned' ?>"><?= $points ? sprintf('%+d', $points) : '0' ?></b>
        </summary>
        <div class="score-breakdown">
            <p><?= $t('Geber', 'Dealer') ?> · <?= $names[$entry['dealer']] ?></p>
            <?php $showBids($entry['log']); ?>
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
