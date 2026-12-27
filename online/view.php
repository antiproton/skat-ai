<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  27.12.2026
 * Version:             0.9.9.43
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
if (!isset($r, $seat, $names)) {
    http_response_code(404);
    exit;
}
$a = $r['auction'];
$c = $r['contract'];
$solo = $a['winner'];
$turn = OnlineRound::turn($r);
$mine = $turn === $seat;
$phase = $r['phase'];
$game = isset($c['mode']) ? OnlineRound::game($r) : null;
$state = $game ? $game->state() : null;
$label = $game ? skatContractLabel($c, $lang) : '';
$positions = $lang === 'en' ? ['Forehand', 'Middlehand', 'Rearhand'] : ['Vorhand', 'Mittelhand', 'Hinterhand'];
$verbs = ['bid' => $t('Reizen', 'Bid'), 'hold' => $t('Halten', 'Hold'), 'pass' => $t('Passen', 'Pass')];
$seriesButton = static function () use ($t): void { ?>
    <button class="resign-series" name="action" value="resignSeries" formnovalidate
        data-confirm="<?= $t('Die Serie endet sofort für alle. Nur abgeschlossene Spiele zählen. Der Tisch bleibt offen.', 'The series ends now for everyone. Only completed games count. The table stays open.') ?>">
        <?= $t('Ganze Runde aufgeben', 'Resign series') ?>
    </button>
<?php };
if ($phase === 'end'):
    $seriesQuit = isset($r['seriesResignedBy']);
    $result = !$seriesQuit && !isset($r['gameResignedBy']) && $game ? OnlineRound::settlement($r, $state) : null;
    $finished = $seriesQuit || $series && $series['number'] === $series['limit'];
    ?>
    <section class="summary skat-window">
        <?php if ($series): ?>
            <strong><?= $progress ?></strong>
            <h2><?= $finished ? $t('Serie beendet', 'Series complete') : $t('Zwischenstand', 'Standings') ?></h2>
            <table class="result-table">
                <thead><tr><th><?= $t('Spieler', 'Player') ?></th><th><?= $t('Gesamtpunkte', 'Total points') ?></th></tr></thead>
                <tbody>
                    <?php foreach ($series['scores'] as $i => $score): ?>
                        <tr><td><?= $names[$i] ?></td><td><?= $score ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <?php if ($seriesQuit): ?>
            <p><?= $names[$r['seriesResignedBy']] . $t(' hat die ganze Runde aufgegeben.', ' resigned the series.') ?></p>
        <?php elseif (isset($r['gameResignedBy'])): ?>
            <p><?= $names[$r['gameResignedBy']] . $t(' hat die Partie aufgegeben.', ' resigned the game.') ?></p>
            <p class="result-score"><?= $t('0 Punkte für alle', '0 points for everyone') ?></p>
        <?php else: ?>
            <?php skatResultSummary($names, $state, $label, $solo, $a['bid'], $result); ?>
        <?php endif; ?>
        <?php if (!$finished): ?>
            <button class="offer-publish" name="action" value="ready" <?= isset($r['ready'][$seat]) ? 'disabled' : '' ?>>
                <?= $t('Nächste Runde', 'Next round') ?> · <?= count($r['ready']) ?>/<?= $table['humans'] ?>
            </button>
            <?php if ($series) $seriesButton(); ?>
        <?php endif; ?>
        <button class="offer-cancel" name="action" value="leave" data-confirm>
            <?= $t('Tisch verlassen', 'Leave table') ?>
        </button>
    </section>
    <?php return;
endif;
// Der letzte Stich bleibt sichtbar, bis die erste neue Karte liegt.
$leading = $phase === 'play' && !$state['trick'];
$turnText = $leading
    ? ($mine ? $t('Du spielst aus', 'You lead') : $names[$turn] . $t(' spielt aus', ' leads'))
    : ($mine ? $t('Du bist am Zug', 'Your turn') : $names[$turn] . $t(' ist am Zug', ' to play'));
$hand = $state['hands'][$seat] ?? $r['deal']['hands'][$seat];
$discard = $mine && $phase === 'discard';
if ($discard) {
    $hand = array_merge($hand, $r['deal']['skat']);
}
$legal = $mine && $game ? array_column($game->legalCards(), 'id') : [];
$rank = array_flip(($c['mode'] ?? '') === 'null' ? ['A','K','Q','J','10','9','8','7'] : ['A','10','K','Q','J','9','8','7']);
$key = static fn($card) => [($c['mode'] ?? '') !== 'null' && $card['rank'] === 'J' ? 0
    : ($card['suit'] === ($c['mode'] ?? '') ? 1 : 2), array_search($card['suit'], SkatCards::SUITS), $rank[$card['rank']]];
usort($hand, static fn($x, $y) => $key($x) <=> $key($y));
?>
<section class="felt<?= $game ? ' playing' : ' bidding-hand' ?>">
    <?php // Vom eigenen Platz unten aus folgen die anderen Plätze im Uhrzeigersinn. ?>
    <div class="seats">
    <?php foreach ([($seat + 1) % 3, ($seat + 2) % 3, $seat] as $p): ?>
        <div class="<?= $p === $turn ? ($leading ? 'active lead' : 'active') : '' ?>">
            <span class="seat-mark" aria-hidden="true"><?= $p >= $table['humans'] ? '♣' : $escape(preg_replace('/^(.).*$/us', '$1', $table['names'][$p])) ?></span>
            <span class="seat-info"><strong><?= $names[$p] ?><?= $p === $seat ? $t(' (Du)', ' (you)') : '' ?><?= $p === $solo ? ' ★' : '' ?></strong>
            <small><?= $positions[($p + 5 - $a['dealer']) % 3] ?></small></span>
        </div>
    <?php endforeach; ?>
    </div>
    <?php if ($game): ?>
        <div class="contract">
            <strong>★ <?= $names[$solo] ?> <?= $t('spielt', 'plays') ?> <?= $label ?></strong>
            <span><?= $t('Reizwert', 'Bid') ?> <?= $a['bid'] ?></span>
        </div>
    <?php else: ?>
    <div class="table-center">
        <?php if ($discard): ?>
            <p>Skat · <?= implode(' · ', array_column($r['deal']['skat'], 'id')) ?></p>
        <?php endif; ?>
        <div class="cards">
            <?php foreach ($hand as $card): ?>
                <?php if ($discard): ?>
                    <label><input type="checkbox" name="cards[]" value="<?= $card['id'] ?>"><?php skatCard($card); ?></label>
                <?php else: ?>
                    <span><?php skatCard($card); ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<section class="auction-panel">
        <?php if ($solo !== null): ?>
            <div class="contract"><strong>★ <?= $names[$solo] ?></strong><span><?= $a['bid'] ?></span></div>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($game): ?>
    <div class="table-center">
    <?php
        $last = $state['history'] ? $state['history'][count($state['history']) - 1] : null;
        if ($c['announcement'] === 'ouvert' && $seat !== $solo): ?>
            <div class="cards open"><?php foreach ($state['hands'][$solo] as $card) skatCard($card); ?></div>
        <?php endif; ?>
        <div class="trick">
            <?php foreach ($state['trick'] ?: ($last['plays'] ?? []) as $play): ?>
                <div><?php skatCard($play['card']); ?><small><?= $names[$play['player']] ?></small></div>
            <?php endforeach; ?>
        </div>
        <?php if ($last): ?>
            <small class="previous-trick"><?= $t('Letzter Stich', 'Last trick') ?> · <?= $names[$last['winner']] ?> +<?= $last['points'] ?>
                · <?= implode(' ', array_column(array_column($last['plays'], 'card'), 'id')) ?></small>
        <?php endif; ?>
    <?php else: ?>
        <h2><?= $phase === 'auction' ? $t('Reizen', 'Bidding') : $t('Spielansage', 'Declaration') ?></h2>
        <div class="bids">
            <?php foreach (array_slice($a['log'], -6) as $entry): ?>
                <span><?= $names[$entry['player']] ?> · <?= $verbs[$entry['action']] ?>
                <?= $entry['action'] !== 'pass' ? $entry['value'] : '' ?></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <h2 class="turn<?= $mine ? ' mine' : '' ?><?= $leading ? ' lead' : '' ?>" role="status"><?= $turnText ?></h2>
    <?php if ($mine && $phase === 'auction'): ?>
        <?php foreach (HumanAuction::actions($a) as $action): ?>
            <button name="action" value="<?= $action ?>"><?= $verbs[$action] ?> <?= $action === 'pass' ? '' : HumanAuction::value($a) ?></button>
        <?php endforeach; ?>
    <?php elseif ($mine && $phase === 'choice'): ?>
        <button name="action" value="pickup"><?= $t('Skat aufnehmen', 'Pick up skat') ?></button>
        <button name="action" value="hand"><?= $t('Hand spielen', 'Play hand') ?></button>
    <?php elseif ($discard): ?>
        <button name="action" value="discard" disabled><?= $t('Zwei Karten drücken', 'Discard two cards') ?></button>
    <?php elseif ($mine && $phase === 'declare'): ?>
        <select name="mode" aria-label="<?= $t('Spielart', 'Contract') ?>">
            <?php foreach (SkatContract::choices($c['hand'], $a['bid']) as $id => $choice):
                if (!$choice['allowed']) continue; ?>
                <option value="<?= $id ?>"><?= skatContractLabel($choice, $lang) ?></option>
            <?php endforeach; ?>
        </select>
        <button name="action" value="declare"><?= $t('Ansagen', 'Declare') ?></button>
    <?php endif; ?>
    <?php if ($game): ?>
        <div class="cards">
            <?php foreach ($hand as $card): ?>
                <?php if (in_array($card['id'], $legal, true)): ?>
                    <button name="card" value="<?= $card['id'] ?>"><?php skatCard($card); ?></button>
                <?php else: ?>
                    <span class="<?= $mine ? 'dim' : '' ?>"><?php skatCard($card); ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</section>
<div class="resign-actions">
    <button name="action" value="resignGame" formnovalidate
        data-confirm="<?= $t('Diese Partie zählt als gespielt. Alle erhalten dafür 0 Punkte. Der bisherige Punktestand bleibt erhalten.',
            'This game counts as played. Everyone gets 0 points for it. Previous scores are kept.') ?>">
        <?= $t('Partie aufgeben', 'Resign game') ?>
    </button>
    <?php if ($series) $seriesButton(); ?>
</div>
