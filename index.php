<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.3.8
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
$config=require __DIR__.'/config.php';
require_once __DIR__.'/engine/bot.php';
$mode=$_GET['mode']??'grand';
if (!is_string($mode) || !in_array($mode, SkatRules::GAMES, true)) {
    $mode = 'grand';
}
$frames=SkatBot::simulate($mode);
?>
<!doctype html>
<html lang="de">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Web Skat AI</title>
        <link rel="stylesheet" href="assets/css/style.css?v=0.3.8">
    </head>
    <body>
        <main>
            <div class="game-layout">
                <div class="table-column">
                    <div class="table">
                        <div class="opponents">
                            <?php foreach([1,2] as $p):?>
                            <section>

                                <h2 id="label<?= $p ?>">Bot <?= $p + 1 ?></h2>
                                <div class="backs" id="hand<?= $p ?>">
                                </div>
                            </section>
                            <?php endforeach;?>
                        </div>
                        <section class="skat">
                            <div class="center-cards">
                                <div>
                                    <h2>Skat</h2>
                                    <div id="skat">
                                    </div>
                                </div>
                                <div>
                                    <h2>Aktueller Stich</h2>
                                    <div id="trick">
                                    </div>
                                </div>
                            </div>

                        </section>

                        <h2 id="label0">Bot 1</h2>
                        <div class="hand" id="hand0">
                        </div>

                    </div>
                </div>
                <aside class="scoreboard">
                    <form method="get">
                        <label>Spielart
                        <select name="mode">
                            <?php foreach(['C'=>'Kreuz','S'=>'Pik','H'=>'Herz','D'=>'Karo','grand'=>'Grand','null'=>'Null'] as $key=>$name):?>
                            <option value="<?=$key?>" <?=$mode===$key?'selected':''?>><?=$name?></option>
                            <?php endforeach;?>
                        </select>
                        </label>
                        <button>Neue Partie</button>
                    </form>
                    <div class="game-settings">
                        <label for="cardSize">Kartengröße: <output id="cardSizeValue">100 %</output></label>
                        <input type="range" id="cardSize" min="70" max="130" step="5" value="100">
                        <label for="gameSpeed">Spielgeschwindigkeit: <output id="gameSpeedValue">0,9 s/Zug</output></label>
                        <input type="range" id="gameSpeed" min="100" max="3000" step="100" value="900">
                    </div>
                    <div class="game-controls">
                        <button id="start" type="button">Start / Fortsetzen</button>
                        <button id="pause" type="button">Pause</button>
                        <button id="step" type="button">Einzelschritt</button>
                    </div>
                    <h2>Spielübersicht</h2>
                    <p>Spielart: <strong><?=htmlspecialchars(['C'=>'Kreuz','S'=>'Pik','H'=>'Herz','D'=>'Karo','grand'=>'Grand','null'=>'Null'][$mode])?></strong></p>
                    <p id="activeBot"></p>
                    <p id="status" aria-live="polite"></p>
                    <table>
                        <thead>
                            <tr>
                                <th>Spieler</th><th>Stiche</th><th>Augen</th>
                            </tr>
                        </thead>
                        <tbody id="scores">
                        </tbody>
                    </table>
                    <p id="remaining"></p>
                    <p><a id="protocolLink" href="protokoll.php" target="_blank" rel="noopener">Spielprotokoll öffnen</a></p>
                </aside>
            </div>
            <footer class="game-footer">
                <strong>Web Skat AI</strong><span>Version <?=htmlspecialchars($config['version'])?> – Bot gegen Bot gegen Bot</span><a href="assets/cards/README.md">Kartengrafiken: SVG-cards (LGPL-2.1)</a>
            </footer>
        </main>
        <script type="application/json" id="frames"><?=json_encode($frames,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR)?></script>
        <script src="assets/js/game.js?v=0.3.8"></script>
    </body>
</html>
