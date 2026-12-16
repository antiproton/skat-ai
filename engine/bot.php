<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.7.12
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

declare(strict_types=1);
require_once __DIR__.'/game.php';
require_once __DIR__ . '/bidding.php';
require_once __DIR__ . '/auction.php';
require_once __DIR__ . '/discard.php';
require_once __DIR__ . '/settlement.php';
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
        $hand = $ratings[$winner]['hand'] ?? false;
        $auction['hand'] = $hand;
        $auction['originalDeal'] = $deal;
        if (!$hand) $deal = SkatDiscard::apply($deal, $winner, $mode);
        $auction['gameValue'] = $mode === 'null' ? ['value' => 23] : SkatGameValue::calculate(
            array_merge($deal['hands'][$winner], $deal['skat']), $mode, $hand
        );
        $auction['overbidAtBaseValue'] = $auction['bid'] > $auction['gameValue']['value'];
        $frames = self::simulate($mode, $dealer, $deal);
        $final = $frames[count($frames) - 1];
        $eyes = $final['points'][$winner] + SkatCards::countPoints($deal['skat']);
        $tricks = count(array_filter($final['history'], static fn(array $h): bool => $h['winner'] === $winner));
        $auction['settlement'] = SkatSettlement::calculate(array_merge($deal['hands'][$winner], $deal['skat']), $mode, $auction['bid'], $eyes, $tricks, $hand);
        return ['mode' => $mode, 'auction' => $auction, 'frames' => $frames];
    }
}
