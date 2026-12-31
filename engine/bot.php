<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  20.12.2026
 * Version:             0.9.9.13
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

declare(strict_types=1);
require_once __DIR__.'/game.php';
require_once __DIR__ . '/bidding.php';
require_once __DIR__ . '/tactics.php';
require_once __DIR__ . '/auction.php';
require_once __DIR__ . '/discard.php';
require_once __DIR__ . '/settlement.php';
final class SkatBot {
    public static function choose(array $legal): string {
        if(!$legal) throw new LogicException('Keine zulässige Karte');
        return $legal[array_rand($legal)]['id'];
    }
    // Ohne Alleinspieler hat die freie Simulation keine vorgegebenen Parteien.
    public static function playCard(
        SkatGame $game, string $mode, ?int $solo, string $announcement, string $strategy = SkatTacticsV5::ID
    ): string {
        $legal = $game->legalCards();
        if (count($legal) === 1) {
            return $legal[0]['id'];
        }
        if ($solo === null || !$legal || ($announcement === 'none' && $strategy === 'random-legal')) {
            return self::choose($legal);
        }
        $state = $game->state();
        if ($announcement === 'none') {
            $tactics = match ($strategy) {
                SkatTacticsV2::ID => SkatTacticsV2::class,
                SkatTacticsV3::ID => SkatTacticsV3::class,
                SkatTacticsV4::ID => SkatTacticsV4::class,
                SkatTacticsV5::ID => SkatTacticsV5::class,
                default => throw new InvalidArgumentException('Unbekannte Spielstrategie'),
            };
            return $tactics::choose(
                $legal, $state['trick'], $mode, $game->turn(), $solo, $state['history']
            );
        }
        // Zusatzansagen behalten ihre eigene Strategie. Nur offene Karten sind einsehbar.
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
        ?int $solo = null, string $announcement = 'none', ?callable $select = null): array
    {
        $game = new SkatGame($mode, $dealer, $deal);
        $frames = [$game->state()];
        while (!$game->finished()) {
            $card = $select === null
                ? self::playCard($game, $mode, $solo, $announcement)
                : $select($game);
            $game->play($game->turn(), $card);
            $frames[] = $game->state();
        }
        return $frames;
    }
    public static function auctionGame(int $dealer = 2, ?array $deal = null): array
    {
        $result = self::playAuction(self::prepareAuction($dealer, $deal ?? SkatCards::deal()));
        $result['botBiddingVersion'] = SkatBidding::CURRENT;
        if ($result['mode'] !== null) {
            if (!$result['auction']['hand']) {
                $result['botDiscardVersion'] = SkatDiscard::CURRENT;
            }
            $result['botPlayStrategy'] = $result['auction']['announcement'] === 'none'
                ? SkatTacticsV5::ID : 'announcement-v1';
        }
        return $result;
    }

    // Der Strategievergleich übernimmt dieselbe Reizung und denselben gedrückten Skat.
    public static function prepareAuction(int $dealer, array $deal, bool $previousDiscard = false): array
    {
        $ratings = array_map([SkatBidding::class, 'evaluate'], $deal['hands']);
        return self::prepareRatedAuction($dealer, $deal, $ratings, $previousDiscard);
    }

    // Beim Reizvergleich ändert sich nur die Blattbewertung am Testplatz.
    public static function prepareRatedAuction(
        int $dealer, array $deal, array $ratings, bool $previousDiscard = false
    ): array {
        $auction = SkatAuction::run(array_column($ratings, 'limit'), $dealer);
        $winner = $auction['declarer'];
        if ($winner === null) {
            return ['dealer' => $dealer, 'deal' => $deal, 'auction' => $auction, 'mode' => null];
        }
        $mode = $ratings[$winner]['mode'];
        $hand = $ratings[$winner]['hand'] ?? false;
        $auction['hand'] = $hand;
        $auction['originalDeal'] = $deal;
        if (!$hand) {
            $deal = SkatDiscard::apply($deal, $winner, $mode, $previousDiscard);
        }
        $announcement = SkatBidding::announcement($ratings[$winner], $deal['hands'][$winner]);
        $auction['announcement'] = $announcement;
        $cards = array_merge($deal['hands'][$winner], $deal['skat']);
        $auction['gameValue'] = SkatSettlement::details($cards, $mode, $hand, $announcement);
        $auction['overbidAtBaseValue'] = $auction['bid'] > $auction['gameValue']['value'];
        return compact('dealer', 'deal', 'auction', 'mode');
    }

    public static function playAuction(array $prepared, ?callable $select = null): array
    {
        ['dealer' => $dealer, 'deal' => $deal, 'auction' => $auction, 'mode' => $mode] = $prepared;
        $winner = $auction['declarer'];
        if ($winner === null) {
            $state = (new SkatGame('grand', $dealer, $deal))->state();
            $state['finished'] = true;
            $state['turn'] = null;
            return ['mode' => null, 'auction' => $auction, 'frames' => [$state]];
        }
        $hand = $auction['hand'];
        $announcement = $auction['announcement'];
        $cards = array_merge($deal['hands'][$winner], $deal['skat']);
        $frames = self::simulate($mode, $dealer, $deal, $winner, $announcement, $select);
        $final = $frames[count($frames) - 1];
        $eyes = $final['points'][$winner] + SkatCards::countPoints($deal['skat']);
        $tricks = count(array_filter($final['history'], static fn(array $h): bool => $h['winner'] === $winner));
        $auction['settlement'] = SkatSettlement::calculate(
            $cards, $mode, $auction['bid'], $eyes, $tricks, $hand, $announcement
        );
        return ['mode' => $mode, 'auction' => $auction, 'frames' => $frames];
    }
}
