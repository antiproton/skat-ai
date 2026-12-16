<?php
/**
 * Projekt: Web Skat AI
 * Erstellungsdatum: 16.12.2026
 * Letzte Bearbeitung: 16.12.2026
 * Version: 0.9.0
 * Ersteller: ChatGPT / Dr. R. Urban
 * Lizenz: MIT
 */
declare(strict_types=1);
// Wird ausschließlich über index.php mit aktiver Sitzung geladen.
if (session_status() !== PHP_SESSION_ACTIVE) {
    http_response_code(404);
    exit;
}
$_SESSION['human_csrf'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['human_csrf'], $_POST['csrf'])) {
        http_response_code(403);
        exit;
    }
    unset($_SESSION['human_deal']);
    header('Location: index.php', true, 303);
    exit;
}
$_SESSION['human_deal'] ??= SkatCards::deal();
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
    <link rel="stylesheet" href="assets/css/style.css?v=0.9.0">
</head>
<body>
<main>
    <div class="game-layout">
        <div class="table-column">
            <div class="table">
                <div class="opponents">
                    <?php foreach ([1,2] as $p): ?>
                    <section class="bot-seat" id="seat<?= $p ?>">
                        <h2>Bot <?= $p+1 ?></h2>
                        <div class="hand"><?php for ($i=0;$i<10;$i++) humanCard(null,$i,10); ?></div>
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
                    <h2><?= humanText('Mensch','Human') ?></h2>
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
            <p role="status"><?= humanText('Karten verteilt. Interaktives Reizen folgt in Version 0.9.1.','Cards dealt. Interactive bidding follows in version 0.9.1.') ?></p>
        </aside>
    </div>
    <footer class="game-footer"><strong>Web Skat AI</strong><span>Version 0.9.0 – <?= tr('Entwicklung:') ?> ChatGPT / Dr. R. Urban</span><a href="assets/cards/README.md"><?= tr('Kartengrafiken:') ?> SVG-cards (LGPL-2.1)</a></footer>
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
</script>
</body>
</html>
