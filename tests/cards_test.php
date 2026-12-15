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
    exit('CLI only');
}
require_once __DIR__.'/../engine/cards.php';
$runs = in_array('--quick', $argv ?? [], true) ? 100 : 1000;
$passed=0;
$failed=0;
function check(bool $ok,string $name):void {
    global $passed,$failed;
    if($ok) {
        $passed++;
        echo '[OK] ';
    }
    else {
        $failed++;
        echo '[FEHLER] ';
    }
    echo $name.PHP_EOL;
}
$d=SkatCards::createDeck();
$g=SkatCards::deal();
check(count($d)===32,'32 Karten');
check(count(array_unique(array_column($d,'id')))===32,'Eindeutige Karten');
check(SkatCards::countPoints($d)===120,'120 Augen');
check(count($g['hands'])===3,'Drei Spieler');
foreach($g['hands'] as $i=>$h)check(count($h)===10,'Spieler '.($i+1));
check(count($g['skat'])===2,'Skat');
$a=array_merge(...array_merge($g['hands'],[$g['skat']]));
check(count($a)===32 && count(array_unique(array_column($a,'id')))===32,'Vollstaendige Verteilung');
check(SkatCards::countPoints($a)===120,'Augensumme');
$ok=true;
for($i=0;$i<$runs;$i++) {
    $g=SkatCards::deal();
    $a=array_merge(...array_merge($g['hands'],[$g['skat']]));
    if(array_map('count',$g['hands'])!==[10,10,10]||count($g['skat'])!==2||count(array_unique(array_column($a,'id')))!==32||SkatCards::countPoints($a)!==120) {
        $ok=false;
        break;
    }
}
check($ok,$runs.' Verteilungen');
echo "Bestanden: $passed\nFehlgeschlagen: $failed\n";
exit($failed?1:0);
