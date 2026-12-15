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
require_once __DIR__.'/game.php';
final class SkatBot {
    public static function choose(array $legal): string {
        if(!$legal) throw new LogicException('Keine zulässige Karte');
        return $legal[array_rand($legal)]['id'];
    }
    public static function simulate(string $mode,int $dealer=2): array {
        $game=new SkatGame($mode,$dealer);
        $frames=[$game->state()];
        while(!$game->finished()) {
            $game->play($game->turn(),self::choose($game->legalCards()));
            $frames[]=$game->state();
        }
        return $frames;
    }
}
