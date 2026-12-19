<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  19.12.2026
 * Version:             0.9.9.7
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

declare(strict_types=1);
require_once __DIR__.'/cards.php';
final class SkatRules {
    public const GAMES=['C','S','H','D','grand','null'];
    private static function validateGame(string $game): void {
        if (!in_array($game,self::GAMES,true)) throw new InvalidArgumentException('Ungültige Spielart');
    }
    public static function isTrump(array $card,string $game): bool {
        self::validateGame($game);
        return $game!=='null' && ($card['rank']==='J' || $card['suit']===$game);
    }
    public static function effectiveSuit(array $card,string $game): string {
        return self::isTrump($card,$game)?'trump':$card['suit'];
    }
    public static function strength(array $card,string $game): int {
        self::validateGame($game);
        if ($game!=='null' && $card['rank']==='J') return 20-array_search($card['suit'],SkatCards::SUITS,true);
        $order=$game==='null'?['7','8','9','10','J','Q','K','A']:['7','8','9','Q','K','10','A'];
        return (int)array_search($card['rank'],$order,true);
    }
    public static function legalCards(array $hand,array $trick,string $game): array {
        self::validateGame($game);
        if (!$trick) return array_values($hand);
        $lead=self::effectiveSuit($trick[0],$game);
        $matching=array_values(array_filter($hand,static fn(array $c):bool=>self::effectiveSuit($c,$game)===$lead));
        return $matching?:array_values($hand);
    }
    // Die bisher höchste Karte ist immer in der angespielten Farbe oder Trumpf.
    public static function beats(array $card, array $high, string $game): bool
    {
        $suit = self::effectiveSuit($card, $game);
        $leading = self::effectiveSuit($high, $game);
        return $suit === $leading
            ? self::strength($card, $game) > self::strength($high, $game)
            : $suit === 'trump';
    }
    /** Returns the winning card index in play order (0..2). */
    public static function trickWinner(array $trick,string $game): int {
        self::validateGame($game);
        if (count($trick)!==3 || array_keys($trick)!==[0,1,2]) throw new InvalidArgumentException('Ein Stich benötigt drei Karten in Ausspielreihenfolge');
        $winner=0;
        for($i=1;$i<3;$i++) {
            if (self::beats($trick[$i], $trick[$winner], $game)) {
                $winner = $i;
            }
        }
        return $winner;
    }
}
