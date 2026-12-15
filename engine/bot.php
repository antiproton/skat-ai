<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.5.2
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

declare(strict_types=1);
require_once __DIR__.'/game.php';
require_once __DIR__ . '/bidding.php';
require_once __DIR__ . '/auction.php';
require_once __DIR__ . '/discard.php';
final class SkatBot {
    public static function choose(array $legal): string {
        if(!$legal) throw new LogicException('Keine zulässige Karte');
        return $legal[array_rand($legal)]['id'];
    }
    public static function simulate(string $mode,int $dealer=2, ?array $deal=null): array {
        $game=new SkatGame($mode,$dealer,$deal);
        $frames=[$game->state()];
        while(!$game->finished()) {
            $game->play($game->turn(),self::choose($game->legalCards()));
            $frames[]=$game->state();
        }
        return $frames;
    }
    public static function auctionGame(int $dealer = 2): array
    {
        $deal = SkatCards::deal();
        $ratings = array_map([SkatBidding::class, 'evaluate'], $deal['hands']);
        $auction = SkatAuction::run(array_column($ratings, 'limit'), $dealer);
        $winner = $auction['declarer'];
        if ($winner === null) {
            $state = (new SkatGame('grand', $dealer, $deal))->state();
            $state['finished'] = true;
            $state['turn'] = null;
            return ['mode' => null, 'auction' => $auction, 'frames' => [$state]];
        }
        $mode = $ratings[$winner]['mode'];
        $deal = SkatDiscard::apply($deal, $winner, $mode);
        $auction['gameValue'] = SkatGameValue::calculate(
            array_merge($deal['hands'][$winner], $deal['skat']), $mode
        );
        $auction['overbidAtBaseValue'] = $auction['bid'] > $auction['gameValue']['value'];
        return ['mode' => $mode, 'auction' => $auction, 'frames' => self::simulate($mode, $dealer, $deal)];
    }
}
