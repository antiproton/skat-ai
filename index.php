<?php
/** Web Skat AI | Erstellt: 15.12.2026 | Version: 0.1.4 | Ersteller: R. Urban / ChatGPT | MIT */
declare(strict_types=1);
$config=require __DIR__.'/config.php';
require_once __DIR__.'/engine/cards.php';
$deal=SkatCards::deal();
function cardSvg(string $id,string $label): void {
    echo '<svg class="card" viewBox="0 0 169.075 244.64" role="img" aria-label="'.htmlspecialchars($label,ENT_QUOTES,'UTF-8').'"><use href="assets/cards/svg-cards.svg#'.htmlspecialchars($id,ENT_QUOTES,'UTF-8').'"></use></svg>';
}
$suits=['C'=>'club','S'=>'spade','H'=>'heart','D'=>'diamond'];
$ranks=['A'=>'1','J'=>'jack','Q'=>'queen','K'=>'king'];
?><!doctype html>
<html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Web Skat AI</title><link rel="stylesheet" href="assets/css/style.css?v=0.1.4"></head>
<body><main><h1>Web Skat AI</h1><p>Version <?=htmlspecialchars($config['version'])?> – Kartenverteilung</p>
<div class="table"><div class="opponents"><?php foreach([1,2] as $bot): ?><section><h2>Bot <?=$bot?></h2><div class="backs"><?php for($i=0;$i<10;$i++) cardSvg('back','Verdeckte Karte'); ?></div></section><?php endforeach;?></div>
<section class="skat"><h2>Skat</h2><?php cardSvg('back','Verdeckte Skatkarte');cardSvg('back','Verdeckte Skatkarte');?></section>
<h2>Deine Karten</h2><div class="hand"><?php foreach($deal['hands'][0] as $card) cardSvg($suits[$card['suit']].'_'.($ranks[$card['rank']]??$card['rank']),$card['id']);?></div>
<form method="get"><button>Neue Partie</button></form></div><footer><a href="assets/cards/README.md">Kartengrafiken: SVG-cards (LGPL-2.1)</a></footer></main></body></html>
