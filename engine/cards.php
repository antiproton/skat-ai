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
final class SkatCards {
    public const SUITS=['C','S','H','D'];
    public const RANKS=['7','8','9','J','Q','K','10','A'];
    public const VALUES=['7'=>0,'8'=>0,'9'=>0,'J'=>2,'Q'=>3,'K'=>4,'10'=>10,'A'=>11];
    public static function createDeck(): array {
        $deck=[];
        foreach(self::SUITS as $suit) foreach(self::RANKS as $rank) $deck[]=['id'=>$suit.$rank,'suit'=>$suit,'rank'=>$rank,'value'=>self::VALUES[$rank]];
        return $deck;
    }
    public static function deal(): array {
        $deck=self::createDeck();
        shuffle($deck);
        $hands=[[],[],[]];
        for($i=0;$i<3;$i++) $hands[$i]=array_splice($deck,0,3);
        $skat=array_splice($deck,0,2);
        foreach([4,3] as $n) for($i=0;$i<3;$i++) $hands[$i]=array_merge($hands[$i],array_splice($deck,0,$n));
        return ['hands'=>$hands,'skat'=>$skat];
    }
    public static function countPoints(array $cards): int {
        return array_sum(array_column($cards,'value'));
    }
}
