<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.4.0
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

declare(strict_types=1);
if(PHP_SAPI!=='cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__.'/../engine/game.php';
$runs = in_array('--quick', $argv ?? [], true) ? 10 : 100;
$n=0;
function check(bool $ok,string $label):void {
    global $n;
    if(!$ok) {
        fwrite(STDERR,"FAIL: $label\n");
        exit(1);
    }
    ++$n;
    echo "OK: $label\n";
}
foreach([0,1,2] as $d) {
    $g=new SkatGame('grand',$d);
    check($g->turn()===($d+1)%3&&$g->nextDealer()===($d+1)%3,'Positionen und Geber '.$d);
}
$g=new SkatGame('grand');
$before=$g->state();
try {
    $g->play(1,'CJ');
    $ok=false;
}
catch(LogicException $e) {
    $ok=true;
}
check($ok&&$before===$g->state(),'Falscher Spieler abgelehnt');
try {
    $g->play(0,'invalid');
    $ok=false;
}
catch(LogicException $e) {
    $ok=true;
}
check($ok&&$before===$g->state(),'Ungültige Karte abgelehnt');
foreach(SkatRules::GAMES as $mode) {
    $ok=true;
    for($run=0;$run<$runs;$run++) {
        $g=new SkatGame($mode,$run%3);
        $ids=[];
        for($i=0;$i<30;$i++) {
            $p=$g->turn();
            $legal=$g->legalCards();
            $card=$legal[array_rand($legal)];
            $ids[]=$card['id'];
            $g->play($p,$card['id']);
            $s=$g->state();
            if($i%3===2&&$i<29&&$g->turn()!==$s['history'][count($s['history'])-1]['winner'])$ok=false;
        }
        $s=$g->state();
        if(!$g->finished()||$g->turn()!==null||count($s['history'])!==10||count(array_unique($ids))!==30||$s['hands']!==[[],[],[]]||array_sum($s['points'])+SkatCards::countPoints($s['skat'])!==120||$g->legalCards()!==[])$ok=false;
        try {
            $g->play(0,'CJ');
            $ok=false;
        }
        catch(LogicException $e) {
        }
    }
    check($ok,$runs.' vollständige Partien: '.$mode);
}
echo "$n Tests erfolgreich.\n";
