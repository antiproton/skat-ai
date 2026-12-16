<?php
/**
 * Projekt: Web Skat AI
 * Erstellungsdatum: 16.12.2026
 * Letzte Bearbeitung: 16.12.2026
 * Version: 0.9.2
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
$_SESSION['human_csrf'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['human_csrf'], $_POST['csrf'])) {
        http_response_code(403);
        exit;
    }
    $action = $_POST['action'] ?? 'new';
    if ($action === 'new') {
        unset($_SESSION['human_deal'], $_SESSION['human_auction'], $_SESSION['human_limits']);
        $_SESSION['human_dealer'] = (($_SESSION['human_dealer'] ?? 2)+1)%3;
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
$_SESSION['human_dealer'] ??= 2;
$_SESSION['human_auction'] ??= HumanAuction::start($_SESSION['human_dealer']);
$_SESSION['human_limits'] ??= [0, SkatBidding::evaluate($_SESSION['human_deal']['hands'][1])['limit'], SkatBidding::evaluate($_SESSION['human_deal']['hands'][2])['limit']];
$auction = $_SESSION['human_auction'];
$turn = HumanAuction::turn($auction);
$next = HumanAuction::value($auction);
$actions = HumanAuction::actions($auction);
$positions = [humanText('Vorhand','Forehand'),humanText('Mittelhand','Middlehand'),humanText('Hinterhand','Rearhand')];
$hand = $_SESSION['human_deal']['hands'][0];
$csrf = $_SESSION['human_csrf'];
session_write_close();
function humanText(string $de, string $en): string {
    global $lang;
    return htmlspecialchars($lang === 'en' ? $en : $de, ENT_QUOTES, 'UTF-8');
}
function humanCard(?array $card, int $i, int $count): void {
    $suits = ['C'=>'club','S'=>'spade','H'=>'heart','D'=>'diamond'];
    $ranks = ['A'=>'1','J'=>'jack','Q'=>'queen','K'=>'king'];
    $symbol = $card === null ? 'back' : $suits[$card['suit']].'_'.($ranks[$card['rank']] ?? $card['rank']);
    $offset = $i - ($count - 1)/2;
    $angle = $offset * 3.5;
    $lift = 27 * ($offset/4.5)**2;
    echo '<svg class="card" role="img" aria-label="'.htmlspecialchars($card['id'] ?? humanText('Verdeckte Karte','Face-down card'), ENT_QUOTES, 'UTF-8').'" viewBox="0 0 169.075 244.64" style="--angle:'.$angle.'deg;--lift:'.$lift.'px"><use href="assets/cards/svg-cards.svg#'.$symbol.'"/></svg>';
}
?>
<!doctype html>
<html lang="<?= htmlspecialchars($lang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Web Skat AI</title>
    <link rel="stylesheet" href="assets/css/style.css?v=0.9.2">
<style>
.human-bubble { background:#f7e8c5; color:#392c18; border:1px solid #c6aa72; border-radius:14px; padding:8px 14px; width:max-content; max-width:95%; margin:4px auto; text-align:center; font-size:14px; }
.human-bubble p { margin:0 0 5px; }
.human-question .game-controls { display:flex; justify-content:center; gap:8px; margin:0; }
.human-question { position:relative; z-index:20; }
</style>
</head>
<body>
<main>
    <div class="game-layout">
        <div class="table-column">
            <div class="table">
                <div class="opponents">
                    <?php foreach ([1,2] as $p): ?>
                    <section class="bot-seat" id="seat<?= $p ?>">
                        <h2>Bot <?= $p+1 ?> · <?= $positions[($p-$auction['dealer']+2+3)%3] ?></h2>
                        <div class="hand"><?php for ($i=0;$i<10;$i++) humanCard(null,$i,10); ?></div>
                        <?php if ($auction['log'] && end($auction['log'])['player']===$p): ?>
                        <?php if ($auction['log']): $last=end($auction['log']); ?>
                        <div class="human-bubble" id="auctionDisplay"><p id="auctionLive"><?= $last['player']===0 ? humanText('Mensch','Human') : 'Bot '.($last['player']+1) ?>: <?= tr(['bid'=>'reizt','hold'=>'hält','pass'=>'passt'][$last['action']]) ?> <?= $last['value'] ?: '' ?></p></div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </section>
                    <?php endforeach; ?>
                </div>
                <section class="skat">
                    <div class="center-cards">
                        <div id="skatBox"><span>Skat</span><div id="skat"><?php humanCard(null,0,2); humanCard(null,1,2); ?></div></div>
                        <div id="trick"></div>

                    </div>
                </section>
                <section class="bot-seat" id="seat0">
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
                    <div class="hand"><?php foreach ($hand as $i=>$card) humanCard($card,$i,10); ?></div>
                </section>
            </div>
        </div>
        <aside class="scoreboard">
            <nav aria-label="Language" style="text-align:right;font-size:12px"><a href="?lang=de">Deutsch</a> | <a href="?lang=en">English</a></nav>
            <fieldset class="play-mode">
                <legend><?= tr('Spielmodus') ?></legend>
                <label><input type="checkbox" id="botMode"> Bot vs. Bot</label>
                <label><input type="checkbox" checked id="humanMode"> <?= tr('Mensch vs. Bot') ?></label>
            </fieldset>
            <div class="game-settings">
                <label for="cardSize"><?= tr('Kartengröße:') ?> <output id="cardSizeValue">100 %</output></label>
                <input type="range" id="cardSize" min="70" max="130" step="5" value="100">
            </div>
            <form method="post" action="index.php" class="game-controls">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <button type="submit"><?= tr('Neue Partie') ?></button>
            </form>
            <h2><?= tr('Spielübersicht') ?></h2>
            <p><?= tr('Reizwert') ?>: <?= $auction['bid'] ?></p>
            <?php if ($auction['done']): ?>
                <p role="status"><?= $auction['winner']===null ? humanText('Alle passen','All pass') : tr('Alleinspieler:').' '.($auction['winner']===0 ? humanText('Mensch','Human') : 'Bot '.($auction['winner']+1)) ?></p>
                <p><?= humanText('Skataufnahme folgt im nächsten Schritt.','Skat pickup follows in the next step.') ?></p>
            <?php else: ?>
                <p role="status"><?= $turn===0 ? humanText('Du bist am Zug','Your turn') : 'Bot '.($turn+1) ?></p>

            <?php endif; ?>
            <details><summary><?= tr('Reizprotokoll') ?></summary>
            <?php foreach ($auction['log'] as $entry): ?>
                <p><?= $entry['player']===0 ? humanText('Mensch','Human') : 'Bot '.($entry['player']+1) ?>: <?= tr(['bid'=>'reizt','hold'=>'hält','pass'=>'passt'][$entry['action']]) ?> <?= $entry['value'] ?: '' ?></p>
            <?php endforeach; ?></details>
        </aside>
    </div>
    <footer class="game-footer"><strong>Web Skat AI</strong><span>Version 0.9.2 – <?= tr('Entwicklung:') ?> ChatGPT / Dr. R. Urban</span><a href="assets/cards/README.md"><?= tr('Kartengrafiken:') ?> SVG-cards (LGPL-2.1)</a></footer>
</main>
<script>
document.getElementById('botMode').addEventListener('change', () => location.href='?play=bot');
document.getElementById('humanMode').addEventListener('change', () => location.href='?play=bot');
const size = document.getElementById('cardSize');
function resize() {
    document.documentElement.style.setProperty('--card-scale', Number(size.value)/100);
    document.getElementById('cardSizeValue').textContent = size.value+' %';
    try { localStorage.setItem('skat-card-size',size.value); } catch (e) {}
}
try { size.value=localStorage.getItem('skat-card-size') || '100'; } catch (e) {}
size.addEventListener('input',resize);
resize();
<?php if (!$auction['done'] && $turn!==0): ?>
setTimeout(() => document.getElementById('bidForm').submit(), 1000);
<?php endif; ?>
</script>
</body>
</html>
