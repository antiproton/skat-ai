<?php
/** Web Skat AI | Erstellt: 15.12.2026 | Version: 0.1.0 | Ersteller: R. Urban / ChatGPT | MIT */
declare(strict_types=1);
$config=require __DIR__.'/config.php';require_once __DIR__.'/engine/cards.php';$deal=SkatCards::deal();
?><!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Web Skat AI</title><link rel="stylesheet" href="assets/css/style.css"></head><body><main><h1>Web Skat AI</h1><p>Version 0.1.0 – Kartenverteilung</p><div class="table"><p>Bot 1: 10 Karten</p><p>Skat: 2 verdeckte Karten</p><p>Bot 2: 10 Karten</p><div class="hand"><?php foreach($deal['hands'][0] as $card): ?><span class="card"><?=htmlspecialchars($card['rank'].' '.['C'=>'♣','S'=>'♠','H'=>'♥','D'=>'♦'][$card['suit']],ENT_QUOTES,'UTF-8')?></span><?php endforeach;?></div><form method="get"><button>Neue Partie</button></form></div></main><script src="assets/js/game.js" defer></script></body></html>
