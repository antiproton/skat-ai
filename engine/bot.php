<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  19.12.2026
 * Version:             0.9.9.3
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
    // Bei Zusatzansagen gezielt spielen. Nur der offene Alleinspieler ist einsehbar.
    public static function playCard(SkatGame $game, string $mode, ?int $solo, string $announcement): string
    {
        $legal = $game->legalCards();
        if ($solo === null || $announcement === 'none' || count($legal) === 1) {
            return self::choose($legal);
        }
        $state = $game->state();
        $trick = array_column($state['trick'], 'card');
        $declarer = $game->turn() === $solo;
        $strength = static fn(array $c): int => SkatRules::strength($c, $mode)
            + (SkatRules::isTrump($c, $mode) ? 30 : 0);
        usort($legal, static fn(array $a, array $b): int => $strength($a) <=> $strength($b));
        if ($mode === 'null') {
            if (!$declarer) {
                // Bevorzugt unter der kleinsten offenen Karte einer Farbe anspielen.
                if (!$trick) {
                    foreach ($legal as $card) {
                        $same = array_filter($state['hands'][$solo],
                            static fn(array $c): bool => $c['suit'] === $card['suit']);
                        if ($same && $strength($card) < min(array_map($strength, $same))) {
                            return $card['id'];
                        }
                    }
                }
                return $legal[0]['id'];
            }
            if ($trick) {
                $lead = $trick[0]['suit'];
                $following = array_filter($trick, static fn(array $c): bool => $c['suit'] === $lead);
                $high = max(array_map($strength, $following));
                foreach (array_reverse($legal) as $card) {
                    if ($card['suit'] !== $lead || $strength($card) < $high) {
                        return $card['id'];
                    }
                }
            }
            return $legal[0]['id'];
        }
        // Bei Schwarz und Ouvert zuerst Trumpf ziehen. Als Gegenspieler
        // einen möglichen Stich mit der kleinsten ausreichenden Karte sichern.
        if (!$declarer && count($trick) === 2) {
            $partner = 3 - $solo - $game->turn();
            foreach ($legal as $card) {
                $winner = SkatRules::trickWinner([...$trick, $card], $mode);
                if ($winner === 2 || $state['trick'][$winner]['player'] === $partner) {
                    return $card['id'];
                }
            }
            return $legal[0]['id'];
        }
        return $legal[count($legal) - 1]['id'];
    }

    public static function simulate(string $mode, int $dealer = 2, ?array $deal = null,
        ?int $solo = null, string $announcement = 'none'): array
    {
        $game = new SkatGame($mode, $dealer, $deal);
        $frames = [$game->state()];
        while (!$game->finished()) {
            $game->play($game->turn(), self::playCard($game, $mode, $solo, $announcement));
            $frames[] = $game->state();
        }
        return $frames;
    }
    public static function auctionGame(int $dealer = 2, ?array $deal = null): array
    {
        $deal ??= SkatCards::deal();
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
        $announcement = SkatBidding::announcement($ratings[$winner], $deal['hands'][$winner]);
        $auction['announcement'] = $announcement;
        $cards = array_merge($deal['hands'][$winner], $deal['skat']);
        $auction['gameValue'] = SkatSettlement::details($cards, $mode, $hand, $announcement);
        $auction['overbidAtBaseValue'] = $auction['bid'] > $auction['gameValue']['value'];
        $frames = self::simulate($mode, $dealer, $deal, $winner, $announcement);
        $final = $frames[count($frames) - 1];
        $eyes = $final['points'][$winner] + SkatCards::countPoints($deal['skat']);
        $tricks = count(array_filter($final['history'], static fn(array $h): bool => $h['winner'] === $winner));
        $auction['settlement'] = SkatSettlement::calculate(
            $cards, $mode, $auction['bid'], $eyes, $tricks, $hand, $announcement
        );
        return ['mode' => $mode, 'auction' => $auction, 'frames' => $frames];
    }
}
