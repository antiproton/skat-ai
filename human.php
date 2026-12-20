<?php
/**
 * Projekt: Web Skat AI
 * Erstellungsdatum: 16.12.2026
 * Letzte Bearbeitung: 20.12.2026
 * Version: 0.9.9.13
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
require_once __DIR__.'/engine/settlement.php';
require_once __DIR__.'/database/games.php';
$finalizeRound = false;
$restartRound = false;
$_SESSION['human_csrf'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['human_csrf'], $_POST['csrf'])) {
        http_response_code(403);
        exit;
    }
    $action = $_POST['action'] ?? 'new';
    if (!empty($_SESSION['human_ended']) && !in_array($action, ['new', 'end', 'new_without_save'], true)) {
        http_response_code(409);
        exit;
    }
    if ($action === 'end') {
        $finished = count($_SESSION['human_moves'] ?? []) === 30;
        $passed = !empty($_SESSION['human_auction']['done']) && $_SESSION['human_auction']['winner'] === null;
        if ((!$finished && !$passed) || ($_POST['game'] ?? '') !== ($_SESSION['human_speech_id'] ?? null)) {
            http_response_code(409);
            exit;
        }
        $_SESSION['human_ended'] = true;
        $finalizeRound = true;
    } elseif (in_array($action, ['new', 'new_without_save'], true)) {
        // Nur eine bestätigte, abgeschlossene Runde archivieren; vor dem
        // Löschen der Sitzung muss der vollständige Spielzustand verfügbar sein.
        $id = $_SESSION['human_protocol_id'] ?? '';
        if (isset($_SESSION['human_speech_id']) && ($_POST['game'] ?? '') !== $_SESSION['human_speech_id']) {
            http_response_code(409);
            exit;
        }
        if ($action === 'new_without_save' && (skatGameSaveStatus('human', $id) !== 'failed'
                || ($_POST['game'] ?? '') !== ($_SESSION['human_speech_id'] ?? null))) {
            http_response_code(409);
            exit;
        }
        $finished = count($_SESSION['human_moves'] ?? []) === 30;
        $passed = !empty($_SESSION['human_auction']['done']) && $_SESSION['human_auction']['winner'] === null;
        if ($action === 'new' && ($finished || $passed)) {
            $finalizeRound = true;
            $restartRound = true;
        } else {
            unset($_SESSION['human_discard'], $_SESSION['human_bidding'], $_SESSION['human_tactics'], $_SESSION['human_deal'], $_SESSION['human_auction'], $_SESSION['human_limits'], $_SESSION['human_contract'], $_SESSION['human_speech_id'], $_SESSION['human_moves'], $_SESSION['human_paused'], $_SESSION['human_redo'], $_SESSION['human_ended'], $_SESSION['human_original_deal'], $_SESSION['human_protocol_id']);
            $_SESSION['human_dealer'] = (($_SESSION['human_dealer'] ?? 2)+1)%3;
        }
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
        $id = $_POST['card'] ?? '';
        if ($action === 'botplay') {
            // Laufende Partien vor dem Update mit der alten Strategie beenden.
            $announcement = $contract['announcement'] ?? 'none';
            $id = SkatBot::playCard(
                $game, $contract['mode'], $_SESSION['human_auction']['winner'], $announcement,
                $_SESSION['human_tactics'] ?? 'random-legal'
            );
        }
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
            $id = $_POST['mode'] ?? '';
            $choices = SkatContract::choices($contract['hand'], $_SESSION['human_auction']['bid']);
            if (!is_string($id) || empty($choices[$id]['allowed'])) {
                http_response_code(400);
                exit;
            }
            $contract['mode'] = $choices[$id]['mode'];
            $contract['announcement'] = $choices[$id]['announcement'];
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
    if (!$finalizeRound && ($_SERVER['HTTP_X_SKAT_ASYNC'] ?? '') !== '1') {
        header('Location: index.php', true, 303);
        exit;
    }
}
$_SESSION['human_deal'] ??= SkatCards::deal();
// Ursprüngliche Verteilung vor der Skataufnahme sichern.
// Bei älteren laufenden Partien keine bereits veränderte Verteilung als Original ausgeben.
if (!array_key_exists('human_original_deal', $_SESSION)) {
    $previousContract = $_SESSION['human_contract'] ?? null;
    $_SESSION['human_original_deal'] = $previousContract === null || !empty($previousContract['hand'])
        ? $_SESSION['human_deal'] : null;
}
$_SESSION['human_protocol_id'] ??= bin2hex(random_bytes(12));
$_SESSION['human_speech_id'] ??= bin2hex(random_bytes(12));
$_SESSION['human_dealer'] ??= 2;
$_SESSION['human_auction'] ??= HumanAuction::start($_SESSION['human_dealer']);
// Angefangene Reizungen mit denselben Grenzen und derselben Spielwahl beenden.
$_SESSION['human_bidding'] ??= isset($_SESSION['human_limits']) ? SkatBidding::PREVIOUS : SkatBidding::CURRENT;
$previousBidding = $_SESSION['human_bidding'] === SkatBidding::PREVIOUS;
$_SESSION['human_limits'] ??= [
    0,
    SkatBidding::evaluate($_SESSION['human_deal']['hands'][1], $previousBidding)['limit'],
    SkatBidding::evaluate($_SESSION['human_deal']['hands'][2], $previousBidding)['limit'],
];
$auction = $_SESSION['human_auction'];
$turn = HumanAuction::turn($auction);
$next = HumanAuction::value($auction);
$actions = HumanAuction::actions($auction);
$positions = [humanText('Vorhand','Forehand'),humanText('Mittelhand','Middlehand'),humanText('Hinterhand','Rearhand')];
if ($auction['done'] && $auction['winner'] !== null && !isset($_SESSION['human_contract'])) {
    $winner = $auction['winner'];
    $contract = ['phase'=>'choice','hand'=>false,'mode'=>null];
    if ($winner !== 0) {
        $rating = SkatBidding::evaluate($_SESSION['human_deal']['hands'][$winner], $previousBidding);
        $contract['mode'] = $rating['mode'] ?? 'grand';
        $contract['hand'] = !empty($rating['hand']);
        if (!$contract['hand']) {
            $_SESSION['human_deal'] = SkatDiscard::apply($_SESSION['human_deal'], $winner, $contract['mode']);
            $_SESSION['human_discard'] = SkatDiscard::CURRENT;
        }
        $contract['announcement'] = SkatBidding::announcement($rating, $_SESSION['human_deal']['hands'][$winner]);
        $contract['phase'] = 'announce';
    }
    $_SESSION['human_contract'] = $contract;
    $_SESSION['human_tactics'] = SkatTacticsV5::ID;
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
$announcement = $contract['announcement'] ?? 'none';
$contractLabel = $playing ? skatContractLabel($contract, $lang) : '';
$ended = !empty($_SESSION['human_ended']);
if ($ended) {
    // Nach Bestätigung liegen die letzten Karten nur noch im Stichprotokoll.
    $visibleTrick = [];
}
$passed = $auction['done'] && $auction['winner'] === null;
$roundFinished = $passed || ($playing && $state['finished']);
$result = null;
$valueDetails = null;
$skatEyes = 0;
if ($playing && $state['finished']) {
    $declarer = $auction['winner'];
    $skatEyes = SkatCards::countPoints($state['skat']);
    $declarerCards = array_merge($_SESSION['human_deal']['hands'][$declarer], $state['skat']);
    $result = SkatSettlement::calculate(
        $declarerCards, $contract['mode'], $auction['bid'],
        $state['points'][$declarer] + $skatEyes, $wonTricks[$declarer], $contract['hand'], $announcement
    );
    $valueDetails = $result['details'] ?? null;
}
$playerNames = [humanText('Mensch','Human'), 'Bot 1', 'Bot 2'];
$sortMode = ($contract['phase'] ?? null)==='select' ? 'C' : (($playing || $auction['winner']===0) ? ($contract['mode'] ?? '') : '');
$suitOrder = array_flip(['C','S','H','D']);
$rankOrder = array_flip($sortMode==='null' ? ['A','K','Q','J','10','9','8','7'] : ['A','10','K','Q','J','9','8','7']);
$key = static function(array $card) use ($sortMode,$suitOrder,$rankOrder): array {
    if ($sortMode!=='' && $sortMode!=='null' && $card['rank']==='J') {
        return [0,$suitOrder[$card['suit']],0];
    }
    return [$card['suit']===$sortMode ? 1 : 2,$suitOrder[$card['suit']],$rankOrder[$card['rank']]];
};
$compareCards = static fn($a, $b) => $key($a) <=> $key($b);
usort($hand, $compareCards);
// Nur die verbleibenden Handkarten des offenen Alleinspielers freigeben.
$openSeat = $playing && $announcement === 'ouvert' ? $auction['winner'] : null;
if ($openSeat !== null) {
    $openCards = $state['hands'][$openSeat];
    usort($openCards, $compareCards);
}
$csrf = $_SESSION['human_csrf'];
$downloadProtocol = $_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['download'] ?? '') === 'protocol';
$protocol = null;
if ($downloadProtocol || ($finalizeRound && $roundFinished)) {
    // Bis zur Beendigung nur öffentliche Informationen und die eigene Hand exportieren.
    $deal = $_SESSION['human_deal'];
    $original = $_SESSION['human_original_deal'];
    $protocol = [
        'schema' => 'web-skat-ai/human-game-protocol',
        'schemaVersion' => 1,
        'programVersion' => $config['version'],
        'gameId' => $_SESSION['human_protocol_id'],
        'exportedAtUtc' => gmdate('c'),
        'status' => $passed ? 'passed' : ($roundFinished ? ($ended ? 'ended' : 'finished') : ($playing ? 'playing' : ($contract['phase'] ?? 'auction'))),
        'players' => ['Human', 'Bot 1', 'Bot 2'],
        'playerCodes' => [null, 'bot-1', 'bot-2'],
        'positions' => [
            'dealer' => $auction['dealer'],
            'forehand' => ($auction['dealer']+1)%3,
            'middlehand' => ($auction['dealer']+2)%3,
            'rearhand' => $auction['dealer'],
        ],
        'cardNotation' => ['C'=>'Kreuz','S'=>'Pik','H'=>'Herz','D'=>'Karo','J'=>'Bube','Q'=>'Dame','K'=>'König','A'=>'Ass'],
        'auction' => $auction,
        'contract' => $contract,
        'moves' => $moves,
        'tricks' => $state['history'] ?? [],
        'currentTrick' => $state['trick'] ?? [],
        'points' => $state['points'] ?? [0,0,0],
        'wonTricks' => $wonTricks,
        'turn' => $playing ? $state['turn'] : ($auction['done'] ? null : $turn),
        'paused' => $paused,
        'settlement' => $result,
        'gameValueDetails' => $valueDetails,
        'botDiscardVersion' => $_SESSION['human_discard'] ?? null,
        'botBiddingVersion' => $_SESSION['human_bidding'],
        'botPlayStrategy' => !$playing ? null : ($announcement === 'none'
            ? ($_SESSION['human_tactics'] ?? 'random-legal') : 'announcement-v1'),
        'hiddenCardsRevealed' => $roundFinished,
    ];
    if ($roundFinished) {
        $protocol['originalDeal'] = $original;
        $protocol['originalDealAvailable'] = $original !== null;
        $protocol['dealAtPlayStart'] = $deal;
        $protocol['skatEyes'] = SkatCards::countPoints($deal['skat']);
        $protocol['botBidLimits'] = $_SESSION['human_limits'];
        // Replay des aktiven Verlaufs mit allen legalen Karten vor jedem Zug.
        $protocol['moveAnalysis'] = [];
        if ($playing) {
            $replay = new SkatGame($contract['mode'], $auction['dealer'], $deal);
            foreach ($moves as $i=>$move) {
                $protocol['moveAnalysis'][] = [
                    'number' => $i+1,
                    'player' => $move['player'],
                    'card' => $move['id'],
                    'legalCards' => array_column($replay->legalCards(), 'id'),
                ];
                $replay->play($move['player'], $move['id']);
            }
        }
    } else {
        $protocol['humanHand'] = $hand;
        if ($openSeat !== null) {
            $protocol['openHand'] = ['player' => $openSeat, 'cards' => $openCards];
        }
    }
}
// Im Mensch-Modus erst auf die Abschlussaktion hin speichern. Bei einem
// Fehler bleibt die Partie erhalten und kann erneut gespeichert werden.
$saveStatus = skatGameSaveStatus('human', $_SESSION['human_protocol_id']);
if ($finalizeRound && $roundFinished) {
    $id = $_SESSION['human_protocol_id'];
    $saveStatus = skatSaveGame('human', $id, static fn() => $protocol, true);
    if ($restartRound && $saveStatus !== 'failed') {
        unset($_SESSION['human_discard'], $_SESSION['human_bidding'], $_SESSION['human_tactics'], $_SESSION['human_deal'], $_SESSION['human_auction'], $_SESSION['human_limits'], $_SESSION['human_contract'], $_SESSION['human_speech_id'], $_SESSION['human_moves'], $_SESSION['human_paused'], $_SESSION['human_redo'], $_SESSION['human_ended'], $_SESSION['human_original_deal'], $_SESSION['human_protocol_id']);
        $_SESSION['human_dealer'] = (($_SESSION['human_dealer'] ?? 2)+1)%3;
        header('Location: index.php', true, 303);
        exit;
    }
    if (!$restartRound && ($_SERVER['HTTP_X_SKAT_ASYNC'] ?? '') !== '1') {
        header('Location: index.php', true, 303);
        exit;
    }
}
if ($downloadProtocol) {
    session_write_close();
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="skat-spielprotokoll-'.gmdate('Ymd-His').'.json"');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($protocol, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    exit;
}
require_once __DIR__ . '/database/ratings.php';
$botRatings = skatRatingSnapshot($_SESSION['human_protocol_id'], 'human');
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
$async = ($_SERVER['HTTP_X_SKAT_ASYNC'] ?? '') === '1';
if ($async) {
    ob_start();
}
?>
<!doctype html>
<html lang="<?= htmlspecialchars($lang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Web Skat AI</title>
    <link rel="stylesheet" href="assets/css/style.css?v=0.9.8.1">
<style>
.human-bubble { background:#f7e8c5; color:#392c18; border:1px solid #c6aa72; border-radius:14px; padding:8px 14px; width:max-content; max-width:95%; margin:4px auto; text-align:center; font-size:14px; }
#contractMode { max-width:100%; padding:6px; border:1px solid #aa8b50; border-radius:6px; font:inherit; background:#fffaf0; color:#392c18; }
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
#humanTrick { display:flex; justify-content:center; align-items:center; min-height:165px; gap:0; }
#humanTrick .table-play + .table-play { margin-left:-18px; }
.table-play { display:flex; flex-direction:column; align-items:center; margin:0; }
.table-play svg.card { width:110px !important; height:auto !important; margin:0 !important; transform:none !important; position:static !important; }
.table-play span { font-size:12px; }
.won-stack { position:absolute; left:5px; top:5px; z-index:5; text-align:center; font-size:11px; }
.won-stack > div { position:relative; width:78px; height:75px; }
.won-stack svg.card { position:absolute !important; width:46px !important; height:auto !important; margin:0 !important; top:7px; left:4px; transform:rotate(-16deg) !important; }
.won-stack svg.card:nth-child(2) { left:16px; top:4px; transform:rotate(3deg) !important; }
.won-stack svg.card:nth-child(3) { left:28px; top:9px; transform:rotate(16deg) !important; }
.table-play { position:relative; }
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
/* Linker Bot (Bot 1): Skat und Stiche oben links, bei Bedarf gestapelt. */
#seat1 .pressed-skat, #seat1 .won-stack { left:5px; right:auto; }
.human-bubble.trick-winner { background:#e9bd50; color:#382708; border:1px solid #f7d879; font-weight:700; box-shadow:0 2px 6px #0003; }
#lastTrickDialog { border:1px solid #c6aa72; border-radius:14px; padding:20px; background:#205b43; color:white; text-align:center; max-width:90vw; }
#lastTrickDialog::backdrop { background:#0008; }
.last-trick-cards { display:flex; justify-content:center; gap:10px; }
.last-trick-card { display:flex; flex-direction:column; align-items:center; gap:6px; }
.last-trick-card svg.card { width:80px !important; height:auto !important; position:static !important; margin:0 !important; transform:none !important; }
.bot-seat.human-declarer h2::after { content:' ★'; color:#f7d879; font-size:32px; line-height:0; vertical-align:middle; text-shadow:0 1px 3px #0007; }
.opponents .bot-seat.human-declarer .hand { translate:0 12px; }
.declarer-contract { color:#ffe18a; font-weight:800; }
.contract-summary { background:#f7e8c5; color:#392c18; border:1px solid #c6aa72; border-radius:8px; padding:8px 10px; }
#gameResultDialog { background:#205b43; color:#fff; border:2px solid #e9bd50; border-radius:14px; padding:20px; width:min(580px,90vw); max-height:85vh; overflow:auto; box-sizing:border-box; text-align:center; }
#gameResultDialog::backdrop { background:#0009; }
#gameResultDialog h2 { margin:0 0 12px; }
.result-outcome { background:#e9bd50; color:#382708; font-weight:bold; padding:10px; border-radius:8px; }
.result-data { display:grid; grid-template-columns:1fr 1fr; gap:5px 12px; text-align:left; font-size:14px; }
.result-data dd { margin:0; text-align:right; }
.result-score { color:#ffe18a; font-size:20px; font-weight:bold; }
.result-table { width:100%; border-collapse:collapse; font-size:13px; }
.result-table th,.result-table td { padding:6px; border-bottom:1px solid #ffffff44; }
.result-skat { display:flex; gap:6px; justify-content:center; margin-bottom:12px; }
.result-skat svg.card { width:55px !important; height:auto !important; transform:none !important; margin:0 !important; position:static !important; }
.result-actions { display:flex; flex-wrap:wrap; justify-content:center; gap:8px; margin:14px 0; }
.protocol-download { display:inline-block; padding:7px 10px; border:1px solid #c6aa72; border-radius:8px; background:#f7e8c5; color:#392c18; font-size:13px; font-weight:600; text-decoration:none; }
.protocol-download:hover,.protocol-download:focus-visible { background:#e9bd50; }
#gameProtocol h3 { font-size:14px; margin:10px 0 4px; }
#gameProtocol p { margin:4px 0; font-size:13px; }
</style>
</head>
<body>
<main>
    <div class="game-layout">
        <div class="table-column">
            <div class="table">
                <div class="opponents">
                    <?php foreach ([1,2] as $p): ?>
                    <section class="bot-seat <?= $playing && $state['turn']===$p ? 'human-active' : '' ?> <?= $auction['done'] && $auction['winner']===$p ? 'human-declarer' : '' ?>" id="seat<?= $p ?>">
                        <?php if ($skatOwner===$p): ?><div class="pressed-skat" aria-label="<?= humanText('Gedrückter Skat','Discarded skat') ?>"><span>Skat</span><div><?php humanCard(null,0,2); humanCard(null,1,2); ?></div></div><?php endif; ?>
                        <?php if ($wonTricks[$p]>0): ?><div class="won-stack" aria-label="<?= humanText('Gewonnene Stiche','Won tricks') ?>: <?= $wonTricks[$p] ?>"><span><?= $wonTricks[$p] ?> <?= humanText('Stiche','Tricks') ?></span><div><?php for ($j=0;$j<min(3,$wonTricks[$p]*3);$j++) humanCard(null,$j,3); ?></div></div><?php endif; ?>
                        <h2 class="bot-avatar"><?= $playerNames[$p] ?> <small class="bot-elo"><?= htmlspecialchars(skatRatingLabel($botRatings[$p-1])) ?></small> · <?= $positions[($p-$auction['dealer']+2+3)%3] ?><?php if ($playing && $auction['winner']===$p): ?> · <span class="declarer-contract"><?= $contractLabel ?></span><?php endif; ?></h2>
                        <div class="hand">
                            <?php
                            $n = $playing ? count($state['hands'][$p]) : 10;
                            for ($i = 0; $i < $n; $i++) {
                                humanCard($openSeat === $p ? $openCards[$i] : null, $i, $n);
                            }
                            ?>
                        </div>
                        <?php if (!$auction['done'] && $auction['log'] && end($auction['log'])['player']===$p): ?>
                        <?php if ($auction['log']): $last=end($auction['log']); ?>
                        <div class="human-bubble" id="auctionDisplay"><p id="auctionLive"><?= $playerNames[$last['player']] ?>: <?= tr(['bid'=>'reizt','hold'=>'hält','pass'=>'passt'][$last['action']]) ?> <?= $last['value'] ?: '' ?></p></div>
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
                            <div class="table-play" data-player="<?= $play['player'] ?>">
                                <span><?= $playerNames[$play['player']] ?></span>
                                <?php humanCard($play['card'],0,1); ?>
                            </div>
                        <?php endforeach; ?>
                        </div>


                    </div>
                </section>
                <section class="bot-seat <?= $playing && $state['turn']===0 ? 'human-active' : '' ?> <?= $auction['done'] && $auction['winner']===0 ? 'human-declarer' : '' ?>" id="seat0">
                    <?php if ($skatOwner===0): ?><div class="pressed-skat" aria-label="<?= humanText('Gedrückter Skat','Discarded skat') ?>"><span>Skat</span><div><?php humanCard(null,0,2); humanCard(null,1,2); ?></div></div><?php endif; ?>
                    <?php if ($wonTricks[0]>0): ?><div class="won-stack" aria-label="<?= humanText('Gewonnene Stiche','Won tricks') ?>: <?= $wonTricks[0] ?>"><span><?= $wonTricks[0] ?> <?= humanText('Stiche','Tricks') ?></span><div><?php for ($j=0;$j<min(3,$wonTricks[0]*3);$j++) humanCard(null,$j,3); ?></div></div><?php endif; ?>
                    <h2><?= humanText('Mensch','Human') ?> · <?= $positions[(2-$auction['dealer']+3)%3] ?><?php if ($playing && $auction['winner']===0): ?> · <span class="declarer-contract"><?= $contractLabel ?></span><?php endif; ?></h2>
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
                        <p>
                            <?= $contract['hand'] ? humanText('Handspiel','Hand game') : humanText('Mit Skataufnahme','Skat picked up') ?>
                            · <?= humanText('Reizwert','Bid') ?> <?= $auction['bid'] ?>
                        </p>
                        <select id="contractMode" name="mode" aria-label="<?= humanText('Spielart','Contract') ?>">
                            <?php foreach (SkatContract::choices($contract['hand'], $auction['bid']) as $id => $choice): ?>
                                <option value="<?= $id ?>" data-mode="<?= $choice['mode'] ?>" <?= $choice['allowed'] ? '' : 'disabled' ?>>
                                    <?= skatContractLabel($choice, $lang) ?><?= $choice['fixed'] ? ' ('.$choice['fixed'].')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button name="action" value="contract"><?= humanText('Ansagen','Declare') ?></button>
                    </form>
                    <?php elseif ($playing): ?>
                    <div id="gameStatus" class="human-bubble<?= $completedTrick ? ' trick-winner' : '' ?>" role="status">
                        <?php if ($completedTrick): ?>
                        <span id="currentTrickWinner"><?= humanText('Stich an','Trick to') ?> <?= $playerNames[$lastCompleted['winner']] ?> · </span>
                        <?php endif; ?>
                        <span><?= $contractLabel ?> · <?= $state['finished'] ? humanText('Spiel beendet','Game finished') : ($state['turn']===0 ? humanText('Du bist am Zug','Your turn') : $playerNames[$state['turn']].' '.humanText('am Zug','to play')) ?></span>
                    </div>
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
            <nav aria-label="Language" style="text-align:right;font-size:12px"><a href="?lang=de">Deutsch</a> | <a href="?lang=en">English</a>
                <?php if (skatTrainingAllowed($_SERVER)): ?>
                    · <a href="training/?lang=<?= $lang ?>"><?= $lang === 'en' ? 'Bot training' : 'Bot-Training' ?></a>
                <?php endif; ?>
            </nav>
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
                <input type="hidden" name="game" value="<?= htmlspecialchars($_SESSION['human_speech_id']) ?>">
                <button type="submit"><?= $ended ? humanText('Neue Skatrunde','New Skat round') : tr('Neue Partie') ?></button>
            </form>
            <?php if ($playing && !$ended): ?>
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
                        <span><?= $playerNames[$play['player']] ?></span>
                        <?php humanCard($play['card'],0,1); ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <p class="human-bubble trick-winner"><?= humanText('Stich an','Trick to') ?> <?= $playerNames[$lastCompleted['winner']] ?> · <?= $lastCompleted['points'] ?> <?= humanText('Augen','Points') ?></p>
                <form method="dialog"><button><?= humanText('Schließen','Close') ?></button></form>
            </dialog>
            <?php endif; ?>
            <?php if ($roundFinished): ?>
            <div class="game-controls"><button type="button" id="showGameResult"><?= humanText('Spielabrechnung','Game results') ?></button></div>
            <?php if ($ended): ?><p role="status"><?= humanText('Skat beendet','Skat ended') ?></p><?php endif; ?>
            <p role="status"><?= htmlspecialchars(skatSaveLabel($saveStatus, $lang), ENT_QUOTES, 'UTF-8') ?></p>
            <dialog id="gameResultDialog" data-auto="<?= $ended ? '0' : '1' ?>">
                <h2><?= humanText('Partie beendet','Game finished') ?></h2>
                <?php if ($passed): ?>
                    <p class="result-outcome"><?= humanText('Eingepasst – alle Spieler passen.','Passed in – all players passed.') ?></p>
                    <p><?= humanText('Keine Spielpunkte.','No game points.') ?></p>
                <?php else: ?>
                    <p class="result-outcome"><?= $playerNames[$declarer] ?> · <?= $contractLabel ?> · <?= $result['won'] ? humanText('gewonnen','won') : humanText('verloren','lost') ?></p>
                    <dl class="result-data">
                        <dt><?= humanText('Gewinner','Winner') ?></dt><dd><?= $result['won'] ? $playerNames[$declarer] : implode(' &amp; ',array_values(array_diff_key($playerNames,[$declarer=>true]))) ?></dd>
                        <dt><?= humanText('Reizwert','Bid') ?></dt><dd><?= $auction['bid'] ?></dd>
                        <dt><?= humanText('Alleinspieler / Gegenpartei','Declarer / defenders') ?></dt><dd><?= $result['eyes'] ?> : <?= $result['opponentEyes'] ?> <?= humanText('Augen','points') ?></dd>
                        <?php if ($valueDetails !== null): ?>
                        <dt><?= humanText('Spitzen','Matadors') ?></dt><dd><?= $valueDetails['with'] ? humanText('Mit','With') : humanText('Ohne','Without') ?> <?= $valueDetails['matadors'] ?></dd>
                        <dt><?= humanText('Grundwert × Gewinnstufen','Base × multiplier') ?></dt><dd><?= $valueDetails['base'] ?> × <?= $valueDetails['factor'] ?></dd>
                        <?php endif; ?>
                        <?php if ($announcement !== 'none'): ?>
                        <dt><?= humanText('Ansage erfüllt','Announcement fulfilled') ?></dt><dd><?= $result['fulfilled'] ? humanText('Ja','Yes') : humanText('Nein','No') ?></dd>
                        <?php endif; ?>
                        <dt>Schneider / Schwarz</dt><dd><?= $contract['mode']==='null' ? '–' : (($result['schneider'] ? humanText('Ja','Yes') : humanText('Nein','No')).' / '.($result['schwarz'] ? humanText('Ja','Yes') : humanText('Nein','No'))) ?></dd>
                        <dt><?= humanText('Überreizt','Overbid') ?></dt><dd><?= $result['overbid'] ? humanText('Ja','Yes') : humanText('Nein','No') ?></dd>
                        <dt><?= humanText('Spielwert','Game value') ?></dt><dd><?= $result['gameValue'] ?></dd>
                        <?php if ($result['chargedValue'] !== $result['gameValue']): ?>
                        <dt><?= humanText('Abrechnungswert','Charged value') ?></dt><dd><?= $result['chargedValue'] ?></dd>
                        <?php endif; ?>
                        <dt><?= humanText('Spielpunkte des Alleinspielers','Declarer game score') ?></dt><dd class="result-score"><?= $result['score']>0 ? '+' : '' ?><?= $result['score'] ?></dd>
                    </dl>
                    <table class="result-table">
                        <thead><tr><th><?= humanText('Spieler','Player') ?></th><th><?= humanText('Stiche','Tricks') ?></th><th><?= humanText('Stichaugen','Trick points') ?></th><th><?= humanText('Gesamtaugen','Total points') ?></th></tr></thead>
                        <tbody><?php foreach ($playerNames as $p=>$name): ?><tr><td><?= $name ?><?= $p===$declarer ? ' ★' : '' ?></td><td><?= $wonTricks[$p] ?></td><td><?= $state['points'][$p] ?></td><td><?= $state['points'][$p]+($p===$declarer ? $skatEyes : 0) ?></td></tr><?php endforeach; ?></tbody>
                    </table>
                    <p>Skat · <?= $skatEyes ?> <?= humanText('Augen','points') ?></p>
                    <div class="result-skat"><?php foreach ($state['skat'] as $card) humanCard($card,0,1); ?></div>
                    <details><summary><?= humanText('Stichprotokoll','Trick log') ?></summary>
                        <table class="result-table"><thead><tr><th>#</th><th><?= humanText('Karten in Spielreihenfolge','Cards in play order') ?></th><th><?= humanText('Gewinner','Winner') ?></th><th><?= humanText('Augen','Points') ?></th></tr></thead><tbody>
                        <?php foreach ($state['history'] as $i=>$entry): ?><tr><td><?= $i+1 ?></td><td><?php foreach ($entry['plays'] as $play): ?><div><?= $playerNames[$play['player']] ?>: <?= htmlspecialchars($play['card']['id']) ?></div><?php endforeach; ?></td><td><?= $playerNames[$entry['winner']] ?></td><td><?= $entry['points'] ?></td></tr><?php endforeach; ?>
                        </tbody></table>
                    </details>
                <?php endif; ?>
                <p role="status"><?= htmlspecialchars(skatSaveLabel($saveStatus, $lang), ENT_QUOTES, 'UTF-8') ?></p>
                <p><a class="protocol-download" href="index.php?play=human&amp;download=protocol" download><?= humanText('Spielprotokoll herunterladen (JSON)','Download game log (JSON)') ?></a></p>
                <form method="post" action="index.php" class="game-controls result-actions">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="game" value="<?= htmlspecialchars($_SESSION['human_speech_id']) ?>">
                    <button name="action" value="new"><?= humanText('Neue Skatrunde','New Skat round') ?></button>
                    <?php if (!$ended || $saveStatus === 'failed'): ?><button name="action" value="end"><?= $saveStatus === 'failed' ? humanText('Speicherung erneut versuchen','Retry save') : humanText('Skat beenden','End Skat') ?></button><?php endif; ?>
                    <?php if ($saveStatus === 'failed'): ?><button name="action" value="new_without_save"><?= humanText('Ohne Speichern neue Runde','New round without saving') ?></button><?php endif; ?>
                </form>
                <form method="dialog"><button><?= humanText('Ergebnis schließen','Close results') ?></button></form>
            </dialog>
            <?php endif; ?>
            <h2><?= tr('Spielübersicht') ?></h2>
            <?php if ($playing): ?>
            <p class="contract-summary"><?= humanText('Spielart','Contract') ?>: <strong><?= $contractLabel ?></strong></p>
            <?php endif; ?>
            <?php if ($playing): ?>
            <p><?= humanText('Stiche','Tricks') ?>: <?= count($state['history']) ?>/10</p>
            <?php foreach ($state['points'] as $p=>$points): ?>
            <p><?= $playerNames[$p] ?>: <?= $points ?></p>
            <?php endforeach; endif; ?>
            <p><?= tr('Reizwert') ?>: <?= $auction['bid'] ?></p>
            <?php if ($auction['done']): ?>
                <p role="status"><?= $auction['winner']===null ? humanText('Alle passen','All pass') : tr('Alleinspieler:').' '.$playerNames[$auction['winner']] ?></p>
                <?php if (($contract['phase'] ?? null)==='announce'): ?>
                <p><?= humanText('Bereit zur Spielansage.','Ready to announce contract.') ?> <?= $contract['hand'] ? 'Hand' : '' ?></p>
                <?php endif; ?>
            <?php else: ?>
                <p role="status"><?= $turn===0 ? humanText('Du bist am Zug','Your turn') : $playerNames[$turn] ?></p>

            <?php endif; ?>
            <details id="gameProtocol"><summary><?= humanText('Spielprotokoll','Game log') ?></summary>
            <h3><?= humanText('Reizen','Bidding') ?></h3>
            <?php foreach ($auction['log'] as $entry): ?>
                <p><?= $playerNames[$entry['player']] ?>: <?= tr(['bid'=>'reizt','hold'=>'hält','pass'=>'passt'][$entry['action']]) ?> <?= $entry['value'] ?: '' ?></p>
            <?php endforeach; ?>
            <?php if ($playing): ?>
            <h3><?= humanText('Spielzüge','Moves') ?></h3>
            <?php foreach ($moves as $i=>$move): ?>
                <p><?= $i+1 ?>. <?= $playerNames[$move['player']] ?>: <?= htmlspecialchars($move['id']) ?></p>
            <?php endforeach; ?>
            <?php endif; ?>
            </details>
            <p><a class="protocol-download" href="index.php?play=human&amp;download=protocol" download><?= humanText('Spielprotokoll herunterladen (JSON)','Download game log (JSON)') ?></a></p>
        </aside>
    </div>
    <footer class="game-footer"><strong>Web Skat AI</strong><span>Version <?= htmlspecialchars($config['version']) ?> – <?= tr('Entwicklung:') ?> ChatGPT / Dr. R. Urban</span><a href="assets/cards/README.md"><?= tr('Kartengrafiken:') ?> SVG-cards (LGPL-2.1)</a></footer>
</main>
<script type="application/json" id="humanState"><?= json_encode(['speech'=>json_decode(json_encode([
    'game'=>$_SESSION['human_speech_id'],
    'log'=>$auction['log'],
    'phase'=>$contract['phase'] ?? '',
    'winner'=>$auction['winner'],
    'mode'=>$contract['mode'] ?? null,
    'hand'=>$contract['hand'] ?? false,
    'label'=>$contractLabel,
    'turn'=>$turn,
    'done'=>$auction['done'],
    'next'=>$next
], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT),true),'moveCount'=>count($moves),'paused'=>$paused,'completedTrick'=>$completedTrick,'humanWonTrick'=>$completedTrick && $lastCompleted['winner']===0],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script>
<script src="assets/js/human.js?v=0.9.9.3" defer></script>
</body>
</html>
<?php
if ($async) {
    $html = ob_get_clean();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['html'=>$html], JSON_INVALID_UTF8_SUBSTITUTE);
}
?>
