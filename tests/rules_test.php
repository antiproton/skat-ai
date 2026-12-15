<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.3.0
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

declare(strict_types=1);
if(PHP_SAPI!=='cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__.'/../engine/rules.php';
$deck=array_column(SkatCards::createDeck(),null,'id');
$c=static fn(string $id):array=>$deck[$id];
$n=0;
$check=static function(bool $ok,string $label)use(&$n):void {
    if(!$ok) {
        fwrite(STDERR,"FAIL: $label\n");
        exit(1);
    }
    ++$n;
    echo "OK: $label\n";
};
foreach(SkatCards::SUITS as $s) $check(count(array_filter($deck,static fn($card)=>SkatRules::isTrump($card,$s)))===11,"Trumpfzahl $s");
$check(count(array_filter($deck,static fn($card)=>SkatRules::isTrump($card,'grand')))===4,'Grand Trumpfzahl');
$check(count(array_filter($deck,static fn($card)=>SkatRules::isTrump($card,'null')))===0,'Null Trumpfzahl');
$check(SkatRules::trickWinner([$c('DJ'),$c('CJ'),$c('SJ')],'grand')===1,'Bubenrang');
$check(SkatRules::trickWinner([$c('HA'),$c('H10'),$c('SA')],'grand')===0,'Farbbedienung und Ass');
$check(SkatRules::trickWinner([$c('HA'),$c('D7'),$c('H10')],'D')===1,'Trumpf sticht');
$check(SkatRules::trickWinner([$c('H10'),$c('HJ'),$c('H9')],'null')===1,'Null Rangfolge');
$check(SkatRules::legalCards([$c('HJ'),$c('HA'),$c('D7')],[$c('H7')],'grand')===[$c('HA')],'Bube ist kein Farbblatt im Grand');
$check(SkatRules::legalCards([$c('HJ'),$c('HA'),$c('D7')],[$c('CJ')],'D')===[$c('HJ'),$c('D7')],'Trumpf bedienen');
$check(SkatRules::legalCards([$c('HA'),$c('D7')],[$c('S7')],'grand')===[$c('HA'),$c('D7')],'Abwerfen erlaubt');
$check(SkatRules::legalCards([$c('HJ'),$c('D7')],[$c('H7')],'null')===[$c('HJ')],'Null Bube bedient Farbe');
$check(SkatRules::legalCards([$c('HA'),$c('D7')],[],'grand')===[$c('HA'),$c('D7')],'Freies Ausspiel');
echo "$n Tests erfolgreich.\n";
