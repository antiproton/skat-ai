<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  01.01.2027
 * Version:             0.9.9.139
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
$watching = !empty($r['spectator']);
$mine = !$watching && $turn === $seat;
$phase = $r['phase'];
$game = isset($c['mode']) ? OnlineRound::game($r) : null;
$state = $game ? $game->state() : null;
$label = $game ? skatContractLabel($c, $lang) : '';
$positions = $lang === 'en' ? ['Forehand', 'Middlehand', 'Rearhand'] : ['Vorhand', 'Mittelhand', 'Hinterhand'];
$verbs = ['bid' => $t('Reizen', 'Bid'), 'hold' => $t('Halten', 'Hold'), 'pass' => $t('Passen', 'Pass')];
// Für den abrufbaren Spielstand und das Ergebnis dieselben Gesamtpunkte verwenden.
$totals = !empty($series) ? OnlineRound::totals($series) : [];
$showStandings = static function (array $series) use ($names, $t, $totals): void { ?>
    <table class="standings">
        <thead><tr><th><?= $t('Spieler', 'Player') ?></th><?php if (!empty($series['previous'])): ?><th><?= $t('Serie', 'Series') ?> <?= count($series['previous']) + 1 ?></th><?php endif; ?><th><?= $t('Gesamtpunkte', 'Total points') ?></th></tr></thead>
        <tbody>
            <?php foreach ($series['scores'] as $i => $score): ?>
                <tr><td><?= $names[$i] ?></td><td><?= $score ?></td><?php if (!empty($series['previous'])): ?><td><?= $totals[$i] ?></td><?php endif; ?></tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php };
if ($phase === 'end' && !$resultMs):
    $seriesQuit = isset($r['seriesResignedBy']);
    $finished = $seriesQuit || $series && $series['number'] === $series['limit'];
    $showOutcome = static function () use ($r, $seriesQuit, $series, $game, $state, $solo, $names, $label, $c, $t): void {
        $result = !$seriesQuit && !isset($r['gameResignedBy']) && $game
            ? ($series['games'][$series['number']]['result'] ?? OnlineRound::settlement($r, $state)) : null; ?>
        <div class="round-outcome">
            <?php if ($seriesQuit): ?>
                <?= $names[$r['seriesResignedBy']] . $t(' hat die Runde aufgegeben.', ' resigned the series.') ?>
            <?php elseif (isset($r['gameResignedBy'])): ?>
                <?= $names[$r['gameResignedBy']] . $t(' hat aufgegeben · 0 Punkte', ' resigned · 0 points') ?>
            <?php elseif (!$result): ?>
                <?= $t('Eingepasst · 0 Punkte', 'All passed · 0 points') ?>
            <?php else: ?>
                <?php if (isset($r['gift'])): ?>
                    <small><?= $t('Rest geschenkt an ', 'Remaining tricks conceded to ') . ($r['gift']['toSolo']
                        ? $names[$solo] : $t('die Gegenspieler', 'the defenders')) ?> · <?= $r['gift']['tricks'] ?> <?= $t('Stiche', 'tricks') ?></small>
                <?php endif; ?>
                <strong><?= $names[$solo] ?> · <?= $label ?> · <?= $result['won'] ? $t('gewonnen', 'won') : $t('verloren', 'lost') ?></strong>
                <div class="line">
                    <?php if ($c['mode'] === 'null'): ?>
                        <span><?= $t('Stiche', 'Tricks') ?> · <?= (array_count_values(array_column($state['history'], 'winner'))[$solo] ?? 0)
                            + (!empty($r['gift']['toSolo']) ? $r['gift']['tricks'] : 0) ?></span>
                    <?php else: ?>
                        <span><?= $result['eyes'] ?> : <?= $result['opponentEyes'] ?> <?= $t('Augen', 'card points') ?></span>
                    <?php endif; ?>
                    <b><?= sprintf('%+d', $result['score']) ?> <?= $t('Punkte', 'points') ?></b>
                </div>
            <?php endif; ?>
        </div>
    <?php };
    if ($series && !$finished):
        $nextMs = max(0, (int) ceil((($r['nextAt'] ?? microtime(true)) - microtime(true)) * 1000)); ?>
        <div class="skat-window" id="pauseTitle">
            <h2><?= $t('Ergebnis', 'Result') ?> · <?= $t('Spiel', 'Game') ?> <?= $series['number'] ?></h2>
            <?php $showOutcome(); ?>
            <div class="next-round" role="status" aria-atomic="true">
                <?= $t('Nächstes Spiel in', 'Next game in') ?>
                <strong data-start-ms="<?= $nextMs ?>"><?= max(1, ceil($nextMs / 1000)) ?></strong>
            </div>
        </div>
        <?php return;
    endif; ?>
    <section class="summary skat-window" aria-labelledby="resultTitle">
        <?php if ($series && !$seriesQuit):
            $votes = $r['rematch'] ?? [];
            $humans = $r['bot'] ?? 3;
            ?>
            <h2 id="resultTitle" tabindex="-1" autofocus><?= $t('Endstand', 'Final scores') ?></h2>
            <?php if ($watching): ?>
                <?php $showOutcome(); ?>
                <p><?= skatSaveLabel($r['saveStatus'], $lang) ?></p>
                <a class="lobby-home" href="?bots=1&amp;protocol=<?= $table['plan']['gameId'] ?>" download><?= $t('Letztes Spiel als JSON', 'Last game as JSON') ?></a>
            <?php endif; ?>
            <?php $showStandings($series); ?>
            <?php $nextLimit = $r['nextLimit'] ?? $series['limit']; ?>
            <div class="next-series">
                <?php if (!$votes): ?>
                    <label for="nextGames"><?= $t('Spiele der nächsten Serie', 'Games in the next series') ?></label>
                    <select id="nextGames" name="nextGames">
                        <?php foreach (SKAT_CONFIG['online']['games'] as $length): ?>
                            <option value="<?= $length ?>"<?= $length === $nextLimit ? ' selected' : '' ?>>
                                <?= $length ?> <?= $t('Spiele', 'games') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <span><?= $t('Nächste Serie', 'Next series') ?></span>
                    <strong><?= $nextLimit ?> <?= $t('Spiele', 'games') ?></strong>
                    <input type="hidden" name="nextGames" value="<?= $nextLimit ?>">
                <?php endif; ?>
            </div>
            <?php if ($votes): ?>
                <small role="status"><?= $t('Bereit für die nächste Serie', 'Ready for another series') ?>
                    · <?= count($votes) ?>/<?= $humans ?></small>
            <?php endif; ?>
            <?php if (!isset($votes[$seat])): ?>
                <button class="offer-publish" name="action" value="rematch"><?= $t('Weiterspielen', 'Play again') ?></button>
            <?php endif; ?>
        <?php else: ?>
            <div class="line">
                <h2 id="resultTitle" tabindex="-1" autofocus><?= !$series ? $t('Ergebnis', 'Result')
                    : $t('Endstand', 'Final scores') ?></h2>
                <?php if ($series): ?><small><?= $progress ?></small><?php endif; ?>
            </div>
            <?php $showOutcome(); ?>
            <?php if ($series): ?>
                <?php $showStandings($series); ?>
            <?php endif; ?>
        <?php endif; ?>
        <?php if (!$finished && isset($r['nextAt'])):
            $nextMs = max(0, (int) ceil(($r['nextAt'] - microtime(true)) * 1000)); ?>
            <div class="next-round" role="status" aria-atomic="true">
                <?= $t('Nächstes Spiel in', 'Next game in') ?>
                <strong data-start-ms="<?= $nextMs ?>"><?= max(1, ceil($nextMs / 1000)) ?></strong>
            </div>
        <?php endif; ?>
        <?php $leaveButton(false); ?>
    </section>
    <?php return;
endif;
// Das Abräumen beim menschlichen Ausspiel verändert weder Zugrecht noch Spielrevision.
$displayMs = max(0, (int) ceil((($r['displayUntil'] ?? 0) - microtime(true)) * 1000));
$pause = isset($r['trickUntil']);
$pending = isset($r['offerRest']);
$leading = !$pending && !$pause && $phase === 'play' && !$state['trick'];
$turnText = ($resultMs || $pause || $pending) ? '' : ($leading
    ? ($mine ? $t('Du spielst aus', 'You lead') : $names[$turn] . $t(' spielt aus', ' leads'))
    : ($mine ? $t('Du bist am Zug', 'Your turn') : $names[$turn] . $t(' ist am Zug', ' to play')));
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
// Ansagen nach festem Sitz gruppieren, unabhängig vom Blickwinkel.
$seatBids = [];
if (!$game) {
    foreach ($a['log'] as $entry) {
        $seatBids[$entry['player']][] = $verbs[$entry['action']]
            . ($entry['action'] === 'pass' ? '' : ' ' . $entry['value']);
    }
}
$last = !empty($state['history']) ? $state['history'][count($state['history']) - 1] : null;
?>
<template id="recallCards">
    <div class="recall-block">
        <?php if ($last): ?>
            <div class="recall-row">
                <?php foreach ($last['plays'] as $play): ?>
                    <div><?php skatCard($play['card']); ?><span><?= $names[$play['player']] ?></span></div>
                <?php endforeach; ?>
            </div>
            <p><?= $names[$last['winner']] ?> · <?= $last['points'] ?> <?= $t('Augen', 'card points') ?></p>
        <?php else: ?>
            <p><?= $t('Noch kein Stich gespielt.', 'No completed trick yet.') ?></p>
        <?php endif; ?>
    </div>
</template>
<?php if ($pending):
    $from = $r['offerRest'];
    $partner = OnlineRound::partner($r, $from); ?>
    <div class="rest-request" role="status">
        <strong><?= $names[$from] . $t(' möchte alle restlichen Stiche an ', ' wants to concede all remaining tricks to ') . $names[$solo] . '.' ?></strong>
        <?php if ($seat === $partner): ?>
            <button name="action" value="acceptRest"><?= $t('Zustimmen', 'Accept') ?></button>
            <button name="action" value="rejectRest"><?= $t('Ablehnen', 'Decline') ?></button>
        <?php else: ?>
            <span><?= $t('Warten auf ', 'Waiting for ') . $names[$partner] ?></span>
            <?php if ($seat === $from): ?>
                <button name="action" value="cancelRest"><?= $t('Zurückziehen', 'Withdraw') ?></button>
            <?php endif; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php
$seatActions = static function () use ($phase, $a, $verbs, $t, $discard, $c, $lang): void { ?>
    <?php if ($phase === 'auction'): ?>
        <div class="seat-actions">
            <?php foreach (HumanAuction::actions($a) as $action): ?>
                <button name="action" value="<?= $action ?>">
                    <?= $verbs[$action] ?> <?= $action === 'pass' ? '' : HumanAuction::value($a) ?>
                </button>
            <?php endforeach; ?>
        </div>
    <?php elseif ($phase === 'choice'): ?>
        <div class="seat-actions">
            <button name="action" value="pickup"><?= $t('Skat aufnehmen', 'Pick up skat') ?></button>
            <button name="action" value="hand"
                data-confirm="<?= $t('Du spielst ohne Skataufnahme. Diese Entscheidung ist endgültig.',
                    'You will play without picking up the skat. You cannot change this decision later.') ?>">
                <?= $t('Hand spielen', 'Play hand') ?>
            </button>
        </div>
    <?php elseif ($discard): ?>
        <div class="seat-actions">
            <button name="action" value="discard" disabled><?= $t('Zwei Karten drücken', 'Discard two cards') ?></button>
        </div>
    <?php elseif ($phase === 'declare'): ?>
        <div class="seat-actions declaration">
            <div class="contract-select">
                <select name="mode" aria-label="<?= $t('Spielwahl', 'Choose game') ?>">
                    <option value="" selected disabled><?= $t('Spielwahl', 'Choose game') ?></option>
                    <?php foreach (SkatContract::choices($c['hand'], $a['bid']) as $id => $choice):
                        if (!$choice['allowed']) continue; ?>
                        <option value="<?= $id ?>"><?= skatContractLabel($choice, $lang) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button name="action" value="declare" disabled><?= $t('Ansagen', 'Declare') ?></button>
        </div>
    <?php endif; ?>
<?php }; ?>
<section class="felt<?= $game ? ' playing' : ' bidding-hand' ?>">
    <?php // Vom eigenen Platz unten aus folgen die anderen Plätze im Uhrzeigersinn. ?>
    <div class="seats">
    <?php foreach ([($seat + 1) % 3, ($seat + 2) % 3, $seat] as $p): ?>
        <div class="<?= $p === $turn ? ($leading ? 'active lead' : 'active') : '' ?>">
            <span class="seat-mark" title="<?= $names[$p] ?>" aria-hidden="true"><?= $p >= $table['humans'] ? '♣' : $escape(preg_replace('/^(.).*$/us', '$1', $table['names'][$p])) ?></span>
            <span class="seat-info"><strong><?= $names[$p] ?><?= !$watching && $p === $seat ? $t(' (Du)', ' (you)') : '' ?><?= $p === $solo ? ' ★' : '' ?></strong>
            <small><?= $positions[($p + 5 - $a['dealer']) % 3] ?><?= $watching ? ' · ' . skatRatingLabel($r['ratings'][$p]) : '' ?><?= !empty($r['revealed'][$p]) ? $t(' · Offen', ' · Open') : '' ?></small></span>
            <?php if (!empty($series)): ?>
                <span class="seat-score"><?= $totals[$p] ?> <?= $t('Pkt.', 'pts') ?></span>
            <?php endif; ?>
            <?php if (!$game && isset($seatBids[$p])): ?>
                <span class="seat-bid" title="<?= $escape(implode(' · ', $seatBids[$p])) ?>">
                    <strong><?= $seatBids[$p][array_key_last($seatBids[$p])] ?></strong>
                    <?php if ($p === $solo): ?>
                        <span><?= $t('Reizwert', 'Bid') ?> <?= $a['bid'] ?></span>
                    <?php endif; ?>
                </span>
            <?php elseif ($game && $p === $solo): ?>
                <span class="seat-bid">
                    <span><?= $t('Reizwert', 'Bid') ?> <?= $a['bid'] ?></span>
                </span>
            <?php endif; ?>
            <?php if ($phase === 'auction' && !$mine && $p === $turn && !($watching && $p === $seat)): ?>
                <span class="seat-auction" role="status" aria-atomic="true">
                    <small><?= $t('Reizen', 'Bidding') ?></small>
                    <strong><?= $turnText ?></strong>
                </span>
            <?php elseif ($leading && $p === $turn): ?>
                <span class="seat-lead" role="status"><?= $turnText ?></span>
            <?php endif; ?>
            <?php if ($p === $seat): ?>
                <?php if (!$game && $mine): ?>
                    <?php $seatActions(); ?>
                <?php elseif (!$game): ?>
                    <span class="seat-state"><?= $turnText ?></span>
                <?php elseif (!$leading || !$mine): ?>
                    <span class="seat-state">
                        <?= $seat === $solo ? $t('Alleinspieler', 'Declarer') : $t('Gegenspieler', 'Defender') ?>
                        · <?= $t('Stiche', 'Tricks') ?> <?= array_count_values(array_column($state['history'], 'winner'))[$seat] ?? 0 ?>
                    </span>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    </div>
    <div class="rivals">
        <?php foreach ([($seat + 1) % 3, ($seat + 2) % 3] as $p):
            // Nur ausdrücklich freigegebene Restkarten ausgeben. Ouvert steht separat.
            if ($watching || ($game && !empty($r['revealed'][$p]) && $state['hands'][$p])):
                $open = $state['hands'][$p] ?? $r['deal']['hands'][$p];
                usort($open, static fn($x, $y) => $key($x) <=> $key($y)); ?>
                <div class="open-hand" role="group" aria-label="<?= $names[$p] ?>">
                    <?php foreach ($open as $card) skatCard($card); ?>
                </div>
                <?php continue;
            endif;
            $count = count($state['hands'][$p] ?? $r['deal']['hands'][$p]);
            if ($phase === 'discard' && $p === $solo) $count += 2;
            if ($game && $c['announcement'] === 'ouvert' && $p === $solo) $count = 0;
            ?>
            <div class="rival-hand" <?php if ($count): ?>role="img" aria-label="<?= $names[$p] ?> · <?= $count ?> <?= $t('Karten', 'cards') ?>"<?php endif; ?>>
                <?php for ($i = 0; $i < $count; $i++) skatCard(null, $i, $count); ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if (!$game): ?>
    <?php if ($phase === 'auction' && ($mine || ($watching && $turn === $seat))): ?>
    <div class="auction-alert" role="status" aria-atomic="true">
        <small><?= $t('Reizen', 'Bidding') ?></small>
        <strong><?= $turnText ?></strong>
    </div>
    <?php elseif ($phase !== 'auction'): ?>
    <div class="table-status" role="status" aria-atomic="true">
        <h2><?= $watching && !$c['hand'] ? ($phase === 'choice' ? $t('Skataufnahme', 'Pick up skat') : $t('Gedrückte Karten', 'Discards')) : $t('Spielansage', 'Declaration') ?></h2>
        <strong class="turn<?= $mine ? ' mine' : '' ?>"><?= $turnText ?></strong>
    </div>
    <?php endif; ?>
    <?php if ($watching && in_array($phase, ['choice','declare'], true) && !$c['hand']): ?>
        <div class="table-skat">
            <?php foreach ($r['deal']['skat'] as $card) skatCard($card); ?>
        </div>
    <?php elseif ($phase === 'auction' || $phase === 'choice' || ($phase === 'declare' && $c['hand'])): ?>
        <div class="table-skat" role="group" aria-label="Skat">
            <?php skatCard(null); skatCard(null); ?>
        </div>
    <?php endif; ?>
    <div class="table-center">
        <?php if ($discard): ?>
            <p>Skat · <?= implode(' · ', array_column($r['deal']['skat'], 'id')) ?></p>
        <?php endif; ?>
        <div class="cards fan" style="--count:<?= count($hand) ?>">
            <?php foreach ($hand as $i => $card): ?>
                <?php if ($discard): ?>
                    <label><input type="checkbox" name="cards[]" value="<?= $card['id'] ?>"><?php skatCard($card, $i, count($hand)); ?></label>
                <?php else: ?>
                    <span><?php skatCard($card, $i, count($hand)); ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
    <?php else: ?>
    <?php
        $visiblePlays = ($displayMs || $pause || $resultMs || ($watching && !$state['trick'])) ? ($last['plays'] ?? []) : $state['trick'];
        ?>
    <div class="contract">
        <?= $names[$solo] ?> <?= $t('spielt:', 'plays:') ?> <strong><?= $label ?></strong>
        <?php if ($last): ?>
            <small class="previous-trick"><?= $t('Letzter Stich', 'Last trick') ?> · <?= $names[$last['winner']] ?> +<?= $last['points'] ?>
                · <?= implode(' ', array_column(array_column($last['plays'], 'card'), 'id')) ?></small>
        <?php endif; ?>
    </div>
    <div class="table-center">
        <div class="trick"<?= $displayMs ? ' data-clear-ms="' . $displayMs . '"' : '' ?>>
            <?php foreach ($visiblePlays as $play): ?>
                <div><?php skatCard($play['card']); ?><small><?= $names[$play['player']] ?></small></div>
            <?php endforeach; ?>
        </div>
        <?php if (!$watching && !$resultMs && $c['announcement'] === 'ouvert' && $seat !== $solo): ?>
            <div class="cards open"><?php foreach ($state['hands'][$solo] as $card) skatCard($card); ?></div>
        <?php endif; ?>
    <?php if ($resultMs > 0): ?>
        <?php if (isset($r['series']) && $r['series']['number'] < $r['series']['limit']): ?>
            <span hidden data-start-ms="<?= $resultMs ?>"></span>
        <?php else: ?>
        <div class="game-start result-countdown" role="status" aria-atomic="true">
            <h2><?= $t('Ergebnis in', 'Result in') ?></h2>
            <strong data-start-ms="<?= $resultMs ?>"><?= ceil($resultMs / 1000) ?></strong>
        </div>
        <?php endif; ?>
    </div>
</section>
    <?php return; endif; ?>
    <?php if ($pending): ?>
        <h2 class="turn"><?= $t('Spiel pausiert', 'Play paused') ?></h2>
    <?php elseif ($pause):
        $ms = max(1, (int) ceil(($r['trickUntil'] - microtime(true)) * 1000)); ?>
        <h2 class="turn" role="status">
            <?= $t('Weiter in', 'Continuing in') ?>
            <strong data-start-ms="<?= $ms ?>"><?= ceil($ms / 1000) ?></strong>
        </h2>
    <?php elseif (!$watching && !$leading): ?>
    <h2 class="turn<?= $mine ? ' mine' : '' ?>" role="status"><?= $turnText ?></h2>
    <?php endif; ?>
        <div class="cards fan" style="--count:<?= count($hand) ?>">
            <?php foreach ($hand as $i => $card): ?>
                <?php if (in_array($card['id'], $legal, true)): ?>
                    <button name="card" value="<?= $card['id'] ?>"><?php skatCard($card, $i, count($hand)); ?></button>
                <?php else: ?>
                    <span class="<?= $mine ? 'dim' : '' ?>"><?php skatCard($card, $i, count($hand)); ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</section>
