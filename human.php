<?php
/**
 * Projekt: Web Skat AI
 * Erstellungsdatum: 16.12.2026
 * Letzte Bearbeitung: 16.12.2026
 * Version: 0.9.5.11
 * Ersteller: ChatGPT / Dr. R. Urban
 * Lizenz: MIT
 */
declare(strict_types=1);
// Wird ausschließlich über index.php mit aktiver Sitzung geladen.
if (session_status() !== PHP_SESSION_ACTIVE) {
    http_response_code(404);
    exit;
}
require_once __DIR__.'/engine/human_auction.php';
require_once __DIR__.'/engine/discard.php';
$_SESSION['human_csrf'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['human_csrf'], $_POST['csrf'])) {
        http_response_code(403);
        exit;
    }
    $action = $_POST['action'] ?? 'new';
    if ($action === 'new') {
        unset($_SESSION['human_deal'], $_SESSION['human_auction'], $_SESSION['human_limits'], $_SESSION['human_contract'], $_SESSION['human_speech_id'], $_SESSION['human_moves'], $_SESSION['human_paused'], $_SESSION['human_redo']);
        $_SESSION['human_dealer'] = (($_SESSION['human_dealer'] ?? 2)+1)%3;
    } elseif (in_array($action, ['undo','redo'], true)) {
        $moves = $_SESSION['human_moves'] ?? [];
        if (($_SESSION['human_contract']['phase'] ?? '') !== 'declared' || ($_POST['game'] ?? '') !== ($_SESSION['human_speech_id'] ?? null) || (string)count($moves) !== ($_POST['revision'] ?? '')) {
            http_response_code(409);
            exit;
        }
        $redo = $_SESSION['human_redo'] ?? [];
        if ($action === 'undo' && $moves) {
            $redo[] = array_pop($moves);
        } elseif ($action === 'redo' && $redo) {
            $moves[] = array_pop($redo);
        } else {
            http_response_code(409);
            exit;
        }
        $_SESSION['human_redo']=$redo;
        $_SESSION['human_moves']=$moves;
        $_SESSION['human_paused']=true;
        // Alte automatische Anfragen nach dem Rücksprung ungültig machen.
        $_SESSION['human_speech_id']=bin2hex(random_bytes(12));
    } elseif ($action === 'resume') {
        if (($_POST['game'] ?? '') !== ($_SESSION['human_speech_id'] ?? null)) {
            http_response_code(409);
            exit;
        }
        unset($_SESSION['human_paused']);
    } elseif (in_array($action, ['play','botplay'], true)) {
        $contract = $_SESSION['human_contract'] ?? [];
        $moves = $_SESSION['human_moves'] ?? [];
        if (($contract['phase'] ?? '') !== 'declared' || (string)count($moves) !== ($_POST['revision'] ?? '') || ($_POST['game'] ?? '') !== ($_SESSION['human_speech_id'] ?? null)) {
            http_response_code(409);
            exit;
        }
        $game = new SkatGame($contract['mode'],$_SESSION['human_dealer'],$_SESSION['human_deal']);
        foreach ($moves as $move) {
            $game->play($move['player'],$move['id']);
        }
        $player = $game->turn();
        if ($player===null || ($action==='play' && $player!==0) || ($action==='botplay' && $player===0)) {
            http_response_code(409);
            exit;
        }
        $legal = array_column($game->legalCards(),'id');
        $id = $action==='botplay' ? $legal[random_int(0,count($legal)-1)] : ($_POST['card'] ?? '');
        if (!is_string($id) || !in_array($id,$legal,true)) {
            http_response_code(400);
            exit;
        }
        $game->play($player,$id);
        unset($_SESSION['human_paused'], $_SESSION['human_redo']);
        $moves[] = ['player'=>$player,'id'=>$id];
        $_SESSION['human_moves'] = $moves;
    } elseif (in_array($action, ['pickup','hand','discard','back','announce','contract'], true)) {
        $contract = &$_SESSION['human_contract'];
        if (($_SESSION['human_auction']['winner'] ?? null) !== 0 || !is_array($contract)) {
            http_response_code(409);
            exit;
        }
        if ($contract['phase'] === 'announce' && $action === 'announce') {
            $contract['phase'] = 'select';
        } elseif ($contract['phase'] === 'select' && $action === 'contract') {
            $mode = $_POST['mode'] ?? '';
            if (!is_string($mode) || !in_array($mode, ['C','S','H','D','grand','null'], true)) {
                http_response_code(400);
                exit;
            }
            $contract['mode'] = $mode;
            $contract['phase'] = 'declared';
        } elseif ($contract['phase'] === 'announce' && $action === 'back') {
            $contract['phase'] = $contract['hand'] ? 'choice' : 'discard';
            $contract['hand'] = false;
        } elseif ($contract['phase'] === 'choice' && $action === 'pickup') {
            $contract['phase'] = 'discard';
        } elseif ($contract['phase'] === 'choice' && $action === 'hand') {
            $contract['hand'] = true;
            $contract['phase'] = 'announce';
        } elseif ($contract['phase'] === 'discard' && $action === 'discard') {
            $ids = $_POST['cards'] ?? [];
            $cards = array_merge($_SESSION['human_deal']['hands'][0], $_SESSION['human_deal']['skat']);
            if (!is_array($ids) || count($ids)!==2 || !is_string($ids[0] ?? null) || !is_string($ids[1] ?? null) || $ids[0]===$ids[1] || array_diff($ids,array_column($cards,'id'))) {
                http_response_code(400);
                exit;
            }
            $_SESSION['human_deal']['skat'] = array_values(array_filter($cards, static fn($c)=>in_array($c['id'],$ids,true)));
            $_SESSION['human_deal']['hands'][0] = array_values(array_filter($cards, static fn($c)=>!in_array($c['id'],$ids,true)));
            $contract['phase'] = 'announce';
        } else {
            http_response_code(409);
            exit;
        }
    } else {
        $s = &$_SESSION['human_auction'];
        if (!is_array($s) || $s['done'] || (string)count($s['log']) !== ($_POST['revision'] ?? '')) {
            http_response_code(409);
            exit;
        }
        $p = HumanAuction::turn($s);
        if ($action === 'bot' && $p !== 0) {
            $actions = HumanAuction::actions($s);
            $action = count($actions)>1 && $_SESSION['human_limits'][$p]>=HumanAuction::value($s) ? $actions[0] : 'pass';
        } elseif ($p !== 0 || !is_string($action)) {
            http_response_code(400);
            exit;
        }
        try { HumanAuction::act($s,$p,$action); }
        catch (InvalidArgumentException $e) { http_response_code(400); exit; }
    }
    header('Location: index.php', true, 303);
    exit;
}
$_SESSION['human_deal'] ??= SkatCards::deal();
$_SESSION['human_speech_id'] ??= bin2hex(random_bytes(12));
$_SESSION['human_dealer'] ??= 2;
$_SESSION['human_auction'] ??= HumanAuction::start($_SESSION['human_dealer']);
$_SESSION['human_limits'] ??= [0, SkatBidding::evaluate($_SESSION['human_deal']['hands'][1])['limit'], SkatBidding::evaluate($_SESSION['human_deal']['hands'][2])['limit']];
$auction = $_SESSION['human_auction'];
$turn = HumanAuction::turn($auction);
$next = HumanAuction::value($auction);
$actions = HumanAuction::actions($auction);
$positions = [humanText('Vorhand','Forehand'),humanText('Mittelhand','Middlehand'),humanText('Hinterhand','Rearhand')];
if ($auction['done'] && $auction['winner'] !== null && !isset($_SESSION['human_contract'])) {
    $winner = $auction['winner'];
    $contract = ['phase'=>'choice','hand'=>false,'mode'=>null];
    if ($winner !== 0) {
        $rating = SkatBidding::evaluate($_SESSION['human_deal']['hands'][$winner]);
        $contract['mode'] = $rating['mode'] ?? 'grand';
        $contract['hand'] = !empty($rating['hand']);
        if (!$contract['hand']) {
            $_SESSION['human_deal'] = SkatDiscard::apply($_SESSION['human_deal'],$winner,$contract['mode']);
        }
        $contract['phase'] = 'announce';
    }
    $_SESSION['human_contract'] = $contract;
}
$contract = $_SESSION['human_contract'] ?? null;
if ($auction['winner'] !== null && $auction['winner'] !== 0 && ($contract['phase'] ?? '')==='announce') {
    $contract['phase']='declared';
    $_SESSION['human_contract']=$contract;
}
$playing = ($contract['phase'] ?? '')==='declared';
$paused = !empty($_SESSION['human_paused']);
$moves = $_SESSION['human_moves'] ?? [];
$state = null;
$legal = [];
$visibleTrick = [];
$completedTrick = false;
if ($playing) {
    $game = new SkatGame($contract['mode'],$_SESSION['human_dealer'],$_SESSION['human_deal']);
    foreach ($moves as $move) {
        $game->play($move['player'],$move['id']);
    }
    $state = $game->state();
    $legal = $state['turn']===0 ? array_column($game->legalCards(),'id') : [];
    $visibleTrick = $state['trick'];
    if (!$visibleTrick && $state['history']) {
        $visibleTrick = $state['history'][count($state['history'])-1]['plays'];
        $completedTrick = true;
    }
}
$lastCompleted = $playing && $state['history'] ? $state['history'][count($state['history'])-1] : null;
if ($completedTrick && $lastCompleted['winner']===0) {
    $visibleTrick=[];
    $completedTrick=false;
}
$wonTricks = [0,0,0];
if ($playing) {
    foreach ($state['history'] as $entry) {
        $wonTricks[$entry['winner']]++;
    }
}
$hand = $playing ? $state['hands'][0] : $_SESSION['human_deal']['hands'][0];
if (($contract['phase'] ?? null)==='discard') {
    $hand = array_merge($hand,$_SESSION['human_deal']['skat']);
}
$discarding = ($contract['phase'] ?? null)==='discard';
$skatOwner = !$discarding && $contract !== null && $contract['phase'] !== 'choice' && !$contract['hand'] ? $auction['winner'] : null;
$sortMode = ($contract['phase'] ?? null)==='select' ? 'C' : (($playing || $auction['winner']===0) ? ($contract['mode'] ?? '') : '');
$suitOrder = array_flip(['C','S','H','D']);
$rankOrder = array_flip($sortMode==='null' ? ['A','K','Q','J','10','9','8','7'] : ['A','10','K','Q','J','9','8','7']);
$key = static function(array $card) use ($sortMode,$suitOrder,$rankOrder): array {
    if ($sortMode!=='' && $sortMode!=='null' && $card['rank']==='J') {
        return [0,$suitOrder[$card['suit']],0];
    }
    return [$card['suit']===$sortMode ? 1 : 2,$suitOrder[$card['suit']],$rankOrder[$card['rank']]];
};
usort($hand, static fn($a,$b) => $key($a) <=> $key($b));
$csrf = $_SESSION['human_csrf'];
session_write_close();
function humanText(string $de, string $en): string {
    global $lang;
    return htmlspecialchars($lang === 'en' ? $en : $de, ENT_QUOTES, 'UTF-8');
}
function humanCard(?array $card, int $i, int $count, bool $playable=false): void {
    $suits = ['C'=>'club','S'=>'spade','H'=>'heart','D'=>'diamond'];
    $ranks = ['A'=>'1','J'=>'jack','Q'=>'queen','K'=>'king'];
    $symbol = $card === null ? 'back' : $suits[$card['suit']].'_'.($ranks[$card['rank']] ?? $card['rank']);
    $offset = $i - ($count - 1)/2;
    $angle = $offset * 3.5;
    $lift = 27 * ($offset/4.5)**2;
    echo '<svg class="card'.($playable?' playable':'').'" '.($playable?'tabindex="0" role="button"':'role="img"').' aria-label="'.htmlspecialchars($card['id'] ?? humanText('Verdeckte Karte','Face-down card'), ENT_QUOTES, 'UTF-8').'" viewBox="0 0 169.075 244.64" style="--angle:'.$angle.'deg;--lift:'.$lift.'px"><use href="assets/cards/svg-cards.svg#'.$symbol.'"/></svg>';
}
?>
<!doctype html>
<html lang="<?= htmlspecialchars($lang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Web Skat AI</title>
    <link rel="stylesheet" href="assets/css/style.css?v=0.9.5.11">
<style>
.human-bubble { background:#f7e8c5; color:#392c18; border:1px solid #c6aa72; border-radius:14px; padding:8px 14px; width:max-content; max-width:95%; margin:4px auto; text-align:center; font-size:14px; }
.human-bubble p { margin:0 0 5px; }
.human-question .game-controls { display:flex; justify-content:center; gap:8px; margin:0; }
.human-question { position:relative; z-index:20; }
#discardForm { width:100%; min-width:0; }
.discard-grid { display:grid; grid-template-columns:repeat(12,minmax(0,1fr)); gap:5px; width:100%; padding:8px; box-sizing:border-box; }
.discard-card { position:relative; cursor:pointer; display:block; min-width:0; }
.discard-grid .discard-card svg.card { display:block; width:100% !important; height:auto !important; max-width:100%; margin:0 !important; transform:none !important; position:static !important; }
@media(max-width:850px) { .discard-grid { grid-template-columns:repeat(6,minmax(0,1fr)); max-width:650px; margin:auto; } }
.discard-card input { position:absolute; opacity:0; }
.discard-card input:checked + svg { outline:3px solid #e6b83d; filter:brightness(1.15); }
.discard-card input:focus-visible + svg { outline:3px solid white; }
.bot-seat { position:relative; }
.pressed-skat { position:absolute; right:4px; top:4px; z-index:5; text-align:center; font-size:10px; }
.pressed-skat > div { position:relative; width:70px; height:76px; }
.pressed-skat > div svg.card:first-child { position:absolute !important; left:5px; top:10px; transform:rotate(-17deg) !important; }
.pressed-skat > div svg.card + svg.card { position:absolute !important; left:23px; top:4px; transform:rotate(14deg) !important; }
.pressed-skat svg.card { width:46px !important; height:auto !important; margin:0 !important; transform:none !important; position:static !important; }
.human-active h2 { color:#ffe18a; }
#humanHand .playable { cursor:pointer; }
#humanHand .playable:hover, #humanHand .playable:focus-visible { outline:3px solid #e6b83d; filter:brightness(1.12); }
#humanTrick { display:flex; justify-content:center; align-items:center; min-height:110px; gap:0; }
.table-play { display:flex; flex-direction:column; align-items:center; margin:0 -6px; }
.table-play svg.card { width:82px !important; height:auto !important; margin:0 !important; transform:rotate(var(--rotation)) !important; position:static !important; }
.table-play span { font-size:12px; }
.won-stack { position:absolute; left:5px; top:5px; z-index:5; text-align:center; font-size:11px; }
.won-stack > div { position:relative; width:78px; height:75px; }
.won-stack svg.card { position:absolute !important; width:46px !important; height:auto !important; margin:0 !important; top:7px; left:4px; transform:rotate(-16deg) !important; }
.won-stack svg.card:nth-child(2) { left:16px; top:4px; transform:rotate(3deg) !important; }
.won-stack svg.card:nth-child(3) { left:28px; top:9px; transform:rotate(16deg) !important; }
.table-play { position:relative; }
.table-play .origin-arrow { position:absolute; z-index:8; color:#ffe18a; font-size:32px; font-weight:bold; line-height:1; text-shadow:0 1px 3px #222; pointer-events:none; }
.origin-0 .origin-arrow { bottom:-28px; left:calc(50% - 12px); }
.origin-1 .origin-arrow { top:-24px; left:-15px; }
.origin-2 .origin-arrow { top:-24px; right:-15px; }
/* Kompakte Kartenablage in der rechten Spielerecke. */
.pressed-skat, .won-stack { left:auto; right:5px; top:4px; width:48px; font-size:10px; }
.pressed-skat + .won-stack { top:67px; }
.pressed-skat > div, .won-stack > div { width:48px; height:45px; }
.pressed-skat > div svg.card:first-child,
.pressed-skat > div svg.card + svg.card,
.won-stack svg.card,
.won-stack svg.card:nth-child(2),
.won-stack svg.card:nth-child(3) { position:absolute !important; width:29px !important; height:auto !important; margin:0 !important; transform:none !important; left:7px; top:0; }
.pressed-skat > div svg.card + svg.card,
.won-stack svg.card:nth-child(2) { left:9px; top:2px; }
.won-stack svg.card:nth-child(3) { left:11px; top:4px; }
/* Beim Menschen liegt die Ablage unten rechts. */
#seat0 .pressed-skat, #seat0 .won-stack { top:auto; bottom:4px; right:5px; }
#seat0 .pressed-skat:has(+ .won-stack) { bottom:67px; }
#seat0 .pressed-skat + .won-stack { top:auto; bottom:4px; }
/* Herkunftspfeile entlang ihrer Richtung verlängern. */
.origin-0 .origin-arrow { transform:scaleY(1.45); transform-origin:50% 0; }
.origin-1 .origin-arrow { transform:rotate(-45deg) scaleX(1.45) rotate(45deg); transform-origin:100% 100%; }
.origin-2 .origin-arrow { transform:rotate(45deg) scaleX(1.45) rotate(-45deg); transform-origin:0 100%; }
.human-bubble.trick-winner { background:#e9bd50; color:#382708; border:1px solid #f7d879; font-weight:700; box-shadow:0 2px 6px #0003; }
#lastTrickDialog { border:1px solid #c6aa72; border-radius:14px; padding:20px; background:#205b43; color:white; text-align:center; max-width:90vw; }
#lastTrickDialog::backdrop { background:#0008; }
.last-trick-cards { display:flex; justify-content:center; gap:10px; }
.last-trick-card { display:flex; flex-direction:column; align-items:center; gap:6px; }
.last-trick-card svg.card { width:80px !important; height:auto !important; position:static !important; margin:0 !important; transform:none !important; }
</style>
</head>
<body>
<main>
    <div class="game-layout">
        <div class="table-column">
            <div class="table">
                <div class="opponents">
                    <?php foreach ([1,2] as $p): ?>
                    <section class="bot-seat <?= $playing && $state['turn']===$p ? 'human-active' : '' ?>" id="seat<?= $p ?>">
                        <?php if ($skatOwner===$p): ?><div class="pressed-skat" aria-label="<?= humanText('Gedrückter Skat','Discarded skat') ?>"><span>Skat</span><div><?php humanCard(null,0,2); humanCard(null,1,2); ?></div></div><?php endif; ?>
                        <?php if ($wonTricks[$p]>0): ?><div class="won-stack" aria-label="<?= humanText('Gewonnene Stiche','Won tricks') ?>: <?= $wonTricks[$p] ?>"><span><?= $wonTricks[$p] ?> <?= humanText('Stiche','Tricks') ?></span><div><?php for ($j=0;$j<min(3,$wonTricks[$p]*3);$j++) humanCard(null,$j,3); ?></div></div><?php endif; ?>
                        <h2>Bot <?= $p+1 ?> · <?= $positions[($p-$auction['dealer']+2+3)%3] ?></h2>
                        <div class="hand"><?php for ($i=0,$n=$playing?count($state['hands'][$p]):10;$i<$n;$i++) humanCard(null,$i,$n); ?></div>
                        <?php if (!$auction['done'] && $auction['log'] && end($auction['log'])['player']===$p): ?>
                        <?php if ($auction['log']): $last=end($auction['log']); ?>
                        <div class="human-bubble" id="auctionDisplay"><p id="auctionLive"><?= $last['player']===0 ? humanText('Mensch','Human') : 'Bot '.($last['player']+1) ?>: <?= tr(['bid'=>'reizt','hold'=>'hält','pass'=>'passt'][$last['action']]) ?> <?= $last['value'] ?: '' ?></p></div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </section>
                    <?php endforeach; ?>
                </div>
                <section class="skat">
                    <div class="center-cards">
                        <div id="skatBox" <?= ($discarding || $skatOwner !== null) ? 'hidden' : '' ?> style="<?= ($discarding || $skatOwner !== null) ? 'display:none' : '' ?>"><span>Skat</span><div id="skat"><?php humanCard(null,0,2); humanCard(null,1,2); ?></div></div>
                        <div id="humanTrick">
                        <?php foreach ($visibleTrick as $i=>$play): ?>
                            <div class="table-play origin-<?= $play['player'] ?>" style="--rotation:<?= [-12,0,12][$i] ?>deg">
                                <span class="origin-arrow" aria-hidden="true"><?= ['↑','↘','↙'][$play['player']] ?></span>
                                <span><?= $play['player']===0 ? humanText('Mensch','Human') : 'Bot '.($play['player']+1) ?></span>
                                <?php humanCard($play['card'],0,1); ?>
                            </div>
                        <?php endforeach; ?>
                        </div>
                        <?php if ($completedTrick): $lastTrick=$state['history'][count($state['history'])-1]; ?>
                        <div class="human-bubble trick-winner"><?= humanText('Stich an','Trick to') ?> <?= $lastTrick['winner']===0 ? humanText('Mensch','Human') : 'Bot '.($lastTrick['winner']+1) ?></div>
                        <?php endif; ?>

                    </div>
                </section>
                <section class="bot-seat <?= $playing && $state['turn']===0 ? 'human-active' : '' ?>" id="seat0">
                    <?php if ($skatOwner===0): ?><div class="pressed-skat" aria-label="<?= humanText('Gedrückter Skat','Discarded skat') ?>"><span>Skat</span><div><?php humanCard(null,0,2); humanCard(null,1,2); ?></div></div><?php endif; ?>
                    <?php if ($wonTricks[0]>0): ?><div class="won-stack" aria-label="<?= humanText('Gewonnene Stiche','Won tricks') ?>: <?= $wonTricks[0] ?>"><span><?= $wonTricks[0] ?> <?= humanText('Stiche','Tricks') ?></span><div><?php for ($j=0;$j<min(3,$wonTricks[0]*3);$j++) humanCard(null,$j,3); ?></div></div><?php endif; ?>
                    <h2><?= humanText('Mensch','Human') ?> · <?= $positions[(2-$auction['dealer']+3)%3] ?></h2>
                    <?php if (!$auction['done'] && $turn===0): ?>
                    <div class="human-bubble human-question" role="status">
                        <p><?= $auction['phase']==='bid' ? humanText('Reizt du','Will you bid').' '.$next.'?' : ($auction['phase']==='final' ? humanText('Spielst du 18?','Will you play at 18?') : humanText('Hältst du','Will you hold').' '.$next.'?') ?></p>
                <form method="post" id="bidForm" action="index.php" class="game-controls">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="revision" value="<?= count($auction['log']) ?>">
                    <?php if ($turn===0): foreach ($actions as $action): ?>
                        <button name="action" value="<?= $action ?>"><?= $action==='pass' ? humanText('Passen','Pass') : ($action==='bid' ? humanText('Reizen','Bid') : humanText('Halten','Hold')).' '.$next ?></button>
                    <?php endforeach; else: ?>
                        <input type="hidden" name="action" value="bot">
                    <?php endif; ?>
                </form>
                    </div>
                    <?php elseif (!$auction['done']): ?>
                <form method="post" id="bidForm" action="index.php" class="game-controls">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="revision" value="<?= count($auction['log']) ?>">
                    <?php if ($turn===0): foreach ($actions as $action): ?>
                        <button name="action" value="<?= $action ?>"><?= $action==='pass' ? humanText('Passen','Pass') : ($action==='bid' ? humanText('Reizen','Bid') : humanText('Halten','Hold')).' '.$next ?></button>
                    <?php endforeach; else: ?>
                        <input type="hidden" name="action" value="bot">
                    <?php endif; ?>
                </form>
                    <?php endif; ?>
                    <?php if (($contract['phase'] ?? null)==='announce' && $auction['winner']===0): ?>
                    <div class="human-bubble human-question" role="status">
                        
                        <form method="post" class="game-controls">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                            <button name="action" value="back"><?= humanText('Zurück','Back') ?></button>
                            <button name="action" value="announce"><?= humanText('Spielansage','Announce game') ?></button>
                        </form>
                    </div>
                    <?php endif; ?>
                    <?php if (($contract['phase'] ?? null)==='select'): ?>
                    <form method="post" class="human-bubble">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <p><?= humanText('Spielart wählen','Choose contract') ?></p>
                        <select id="contractMode" name="mode" aria-label="<?= humanText('Spielart','Contract') ?>">
                            <?php foreach (['C'=>'Kreuz','S'=>'Pik','H'=>'Herz','D'=>'Karo','grand'=>'Grand','null'=>'Null'] as $mode=>$name): ?>
                            <option value="<?= $mode ?>"><?= humanText($name,['C'=>'Clubs','S'=>'Spades','H'=>'Hearts','D'=>'Diamonds','grand'=>'Grand','null'=>'Null'][$mode]) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button name="action" value="contract"><?= humanText('Ansagen','Declare') ?></button>
                    </form>
                    <?php elseif ($playing): ?>
                    <div class="human-bubble" role="status"><?= humanText('Angesagt:','Declared:') ?> <?= humanText(['C'=>'Kreuz','S'=>'Pik','H'=>'Herz','D'=>'Karo','grand'=>'Grand','null'=>'Null'][$contract['mode']],['C'=>'Clubs','S'=>'Spades','H'=>'Hearts','D'=>'Diamonds','grand'=>'Grand','null'=>'Null'][$contract['mode']]) ?> <?= $contract['hand'] ? 'Hand' : '' ?> · <?= $state['finished'] ? humanText('Spiel beendet','Game finished') : ($state['turn']===0 ? humanText('Du bist am Zug','Your turn') : 'Bot '.($state['turn']+1)) ?></div>
                    <?php endif; ?>
                    <?php if (($contract['phase'] ?? null)==='choice'): ?>
                    <form method="post" class="human-bubble game-controls">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <button name="action" value="pickup"><?= humanText('Skat aufnehmen','Pick up skat') ?></button>
                        <button name="action" value="hand"><?= humanText('Hand spielen','Play hand') ?></button>
                    </form>
                    <?php endif; ?>
                    <?php if ($discarding): ?>
                    <form method="post" id="discardForm">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <div class="human-bubble">
                            <p><?= humanText('Wähle zwei Karten zum Drücken.','Select two cards to discard.') ?></p>
                            <input type="hidden" name="action" value="discard">
                            <span id="discardButton" aria-live="polite"><?= humanText('Ausgewählt','Selected') ?> (0/2)</span>
                        </div>
                        <div class="discard-grid">
                        <?php foreach ($hand as $i=>$card): ?>
                            <label class="discard-card">
                                <input type="checkbox" name="cards[]" value="<?= htmlspecialchars($card['id']) ?>">
                                <?php humanCard($card,$i,count($hand)); ?>
                            </label>
                        <?php endforeach; ?>
                        </div>
                    </form>
                    <?php else: ?>
                    <div class="hand" id="humanHand"><?php foreach ($hand as $i=>$card) humanCard($card,$i,count($hand),in_array($card['id'],$legal,true)); ?></div>
                    <?php endif; ?>
                </section>
            </div>
        </div>
        <?php if ($playing && !$state['finished']): ?>
        <form method="post" action="index.php" id="playForm" hidden>
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="game" value="<?= htmlspecialchars($_SESSION['human_speech_id']) ?>">
            <input type="hidden" name="revision" value="<?= count($moves) ?>">
            <input type="hidden" name="action" value="<?= $state['turn']===0?'play':'botplay' ?>">
            <input type="hidden" name="card" id="playCard">
        </form>
        <?php endif; ?>
        <aside class="scoreboard">
            <nav aria-label="Language" style="text-align:right;font-size:12px"><a href="?lang=de">Deutsch</a> | <a href="?lang=en">English</a></nav>
            <fieldset class="play-mode">
                <legend><?= tr('Spielmodus') ?></legend>
                <label><input type="checkbox" id="botMode"> Bot vs. Bot</label>
                <label><input type="checkbox" checked id="humanMode"> <?= tr('Mensch vs. Bot') ?></label>
            </fieldset>
            <div class="game-settings">
                <label><input type="checkbox" id="humanSound" checked> <?= humanText('Ton','Sound') ?></label>
                <label for="cardSize"><?= tr('Kartengröße:') ?> <output id="cardSizeValue">100 %</output></label>
                <input type="range" id="cardSize" min="70" max="130" step="5" value="100">
            </div>
            <form method="post" action="index.php" class="game-controls">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <button type="submit"><?= tr('Neue Partie') ?></button>
            </form>
            <?php if ($playing): ?>
            <form method="post" action="index.php" class="game-controls" id="undoForm">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="game" value="<?= htmlspecialchars($_SESSION['human_speech_id']) ?>">
                <input type="hidden" name="revision" value="<?= count($moves) ?>">
                <button name="action" value="undo" <?= !$moves ? 'disabled' : '' ?>>← <?= humanText('Zurück','Back') ?></button>
                <button name="action" value="redo" <?= empty($_SESSION['human_redo']) ? 'disabled' : '' ?>><?= humanText('Vorwärts','Forward') ?> →</button>
            </form>
            <?php endif; ?>
            <?php if ($playing && $paused && !$state['finished']): ?>
            <form method="post" action="index.php" class="game-controls">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="game" value="<?= htmlspecialchars($_SESSION['human_speech_id']) ?>">
                <button name="action" value="resume"><?= humanText('Fortsetzen','Resume') ?></button>
            </form>
            <?php endif; ?>
            <?php if ($lastCompleted !== null): ?>
            <div class="game-controls"><button type="button" id="showLastTrick"><?= humanText('Letzter Stich','Last trick') ?></button></div>
            <dialog id="lastTrickDialog">
                <h2><?= humanText('Letzter Stich','Last trick') ?></h2>
                <div class="last-trick-cards">
                    <?php foreach ($lastCompleted['plays'] as $i=>$play): ?>
                    <div class="last-trick-card">
                        <span><?= $play['player']===0 ? humanText('Mensch','Human') : 'Bot '.($play['player']+1) ?></span>
                        <?php humanCard($play['card'],0,1); ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <p class="human-bubble trick-winner"><?= humanText('Stich an','Trick to') ?> <?= $lastCompleted['winner']===0 ? humanText('Mensch','Human') : 'Bot '.($lastCompleted['winner']+1) ?> · <?= $lastCompleted['points'] ?> <?= humanText('Augen','Points') ?></p>
                <form method="dialog"><button><?= humanText('Schließen','Close') ?></button></form>
            </dialog>
            <?php endif; ?>
            <h2><?= tr('Spielübersicht') ?></h2>
            <?php if ($playing): ?>
            <p><?= humanText('Stiche','Tricks') ?>: <?= count($state['history']) ?>/10</p>
            <?php foreach ($state['points'] as $p=>$points): ?>
            <p><?= $p===0?humanText('Mensch','Human'):'Bot '.($p+1) ?>: <?= $points ?></p>
            <?php endforeach; endif; ?>
            <p><?= tr('Reizwert') ?>: <?= $auction['bid'] ?></p>
            <?php if ($auction['done']): ?>
                <p role="status"><?= $auction['winner']===null ? humanText('Alle passen','All pass') : tr('Alleinspieler:').' '.($auction['winner']===0 ? humanText('Mensch','Human') : 'Bot '.($auction['winner']+1)) ?></p>
                <?php if (($contract['phase'] ?? null)==='announce'): ?>
                <p><?= humanText('Bereit zur Spielansage.','Ready to announce contract.') ?> <?= $contract['hand'] ? 'Hand' : '' ?></p>
                <?php endif; ?>
            <?php else: ?>
                <p role="status"><?= $turn===0 ? humanText('Du bist am Zug','Your turn') : 'Bot '.($turn+1) ?></p>

            <?php endif; ?>
            <details><summary><?= tr('Reizprotokoll') ?></summary>
            <?php foreach ($auction['log'] as $entry): ?>
                <p><?= $entry['player']===0 ? humanText('Mensch','Human') : 'Bot '.($entry['player']+1) ?>: <?= tr(['bid'=>'reizt','hold'=>'hält','pass'=>'passt'][$entry['action']]) ?> <?= $entry['value'] ?: '' ?></p>
            <?php endforeach; ?></details>
        </aside>
    </div>
    <footer class="game-footer"><strong>Web Skat AI</strong><span>Version 0.9.5.11 – <?= tr('Entwicklung:') ?> ChatGPT / Dr. R. Urban</span><a href="assets/cards/README.md"><?= tr('Kartengrafiken:') ?> SVG-cards (LGPL-2.1)</a></footer>
</main>
<script>
document.getElementById('botMode').addEventListener('change', () => location.href='?play=bot');
document.getElementById('humanMode').addEventListener('change', () => location.href='?play=bot');
const sound = document.getElementById('humanSound');
try { sound.checked = localStorage.getItem('skat-human-sound') !== 'off'; } catch(e) {}
sound.addEventListener('change',()=>{
    try { localStorage.setItem('skat-human-sound',sound.checked?'on':'off'); } catch(e) {}
    if (!sound.checked && window.speechSynthesis) speechSynthesis.cancel();
});
const speechState = <?= json_encode([
    'game'=>$_SESSION['human_speech_id'],
    'log'=>$auction['log'],
    'phase'=>$contract['phase'] ?? '',
    'winner'=>$auction['winner'],
    'mode'=>$contract['mode'] ?? null,
    'hand'=>$contract['hand'] ?? false,
    'turn'=>$turn,
    'done'=>$auction['done'],
    'next'=>$next
], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
const english = document.documentElement.lang==='en';
function speakHuman(text, player=0) {
    if (!sound.checked || !window.speechSynthesis || !text) return;
    const utterance = new SpeechSynthesisUtterance(text);
    utterance.lang=english?'en-GB':'de-DE';
    utterance.pitch=player===1?0.85:player===2?1.12:1;
    speechSynthesis.speak(utterance);
}
const last = speechState.log[speechState.log.length-1];
const speechKey = JSON.stringify([speechState.game,speechState.log.length,speechState.phase,speechState.mode]);
let fresh=true;
try { fresh=sessionStorage.getItem('skat-human-spoken')!==speechKey; sessionStorage.setItem('skat-human-spoken',speechKey); } catch(e) {}
if (fresh) {
    if (speechState.phase==='declared' && <?= count($moves) ?>===0) {
        const names=english?{C:'Clubs',S:'Spades',H:'Hearts',D:'Diamonds',grand:'Grand',null:'Null'}:{C:'Kreuz',S:'Pik',H:'Herz',D:'Karo',grand:'Grand',null:'Null'};
        speakHuman((english?'I play ':'Ich spiele ')+names[speechState.mode]+(speechState.hand?' Hand':''),speechState.winner);
    } else if (!speechState.done && last) {
        const words=english?{bid:'bids',hold:'holds',pass:'passes'}:{bid:'reizt',hold:'hält',pass:'passt'};
        speakHuman((last.player===0?(english?'Human':'Mensch'):'Bot '+(last.player+1))+' '+words[last.action]+(last.action==='pass'?'':' '+last.value),last.player);
    }
}
const size = document.getElementById('cardSize');
function resize() {
    document.documentElement.style.setProperty('--card-scale', Number(size.value)/100);
    document.getElementById('cardSizeValue').textContent = size.value+' %';
    try { localStorage.setItem('skat-card-size',size.value); } catch (e) {}
}
try { size.value=localStorage.getItem('skat-card-size') || '100'; } catch (e) {}
size.addEventListener('input',resize);
resize();
const contractMode = document.getElementById('contractMode');
if (contractMode) {
    const hand = document.getElementById('humanHand');
    const suits = ['C','S','H','D'];
    function sortContract() {
        const mode = contractMode.value;
        const ranks = mode==='null' ? ['A','K','Q','J','10','9','8','7'] : ['A','10','K','Q','J','9','8','7'];
        function key(card) {
            const id = card.getAttribute('aria-label');
            const suit = id[0], rank = id.slice(1);
            if (mode!=='null' && rank==='J') return suits.indexOf(suit);
            return (suit===mode ? 10 : 50)+suits.indexOf(suit)*8+ranks.indexOf(rank);
        }
        const cards = [...hand.querySelectorAll('svg.card')].sort((a,b)=>key(a)-key(b));
        cards.forEach((card,i)=>{
            const offset=i-(cards.length-1)/2;
            card.style.setProperty('--angle',offset*3.5+'deg');
            card.style.setProperty('--lift',27*(offset/4.5)**2+'px');
            hand.appendChild(card);
        });
    }
    contractMode.addEventListener('change',sortContract);
    sortContract();
}
const lastTrickDialog = document.getElementById('lastTrickDialog');
document.getElementById('showLastTrick')?.addEventListener('click',()=>lastTrickDialog.showModal());
const playForm = document.getElementById('playForm');
if (playForm) {
    let submitted=false;
    document.getElementById('undoForm')?.addEventListener('submit',()=>{ submitted=true; });
    function submitCard(card) {
        if (submitted) return;
        submitted=true;
        document.getElementById('playCard').value=card;
        playForm.requestSubmit();
    }
    document.querySelectorAll('#humanHand .playable').forEach(card=>{
        card.addEventListener('click',()=>submitCard(card.getAttribute('aria-label')));
        card.addEventListener('keydown',e=>{
            if (e.key==='Enter'||e.key===' ') { e.preventDefault(); submitCard(card.getAttribute('aria-label')); }
        });
    });
    if (playForm.elements.namedItem('action').value==='botplay' && <?= $paused ? 'false' : 'true' ?>) {
        setTimeout(function nextBotCard(){ if (lastTrickDialog?.open) { setTimeout(nextBotCard,200); return; } submitCard(''); },<?= $completedTrick ? 2500 : 1100 ?>);
    }
}
const discardForm = document.getElementById('discardForm');
if (discardForm) {
    const cards = [...discardForm.querySelectorAll('input[type=checkbox]')];
    const button = document.getElementById('discardButton');
    const label = button.textContent.split(' (')[0];
    function updateDiscard() {
        const count = cards.filter(c=>c.checked).length;
        cards.forEach(c=>c.disabled=count===2 && !c.checked);
        button.textContent=label+' ('+count+'/2)';
    }
    cards.forEach(c=>c.addEventListener('change', () => {
        updateDiscard();
        if (cards.filter(c=>c.checked).length===2) {
            discardForm.requestSubmit();
        }
    }));
    updateDiscard();
}
<?php if (!$auction['done'] && $turn!==0): ?>
const speechDeadline=Date.now()+8000;
setTimeout(function waitForSpeech(){
    if (sound.checked && window.speechSynthesis && speechSynthesis.speaking && Date.now()<speechDeadline) {
        setTimeout(waitForSpeech,200);
    } else {
        document.getElementById('bidForm').submit();
    }
}, 1000);
<?php endif; ?>
</script>
</body>
</html>
