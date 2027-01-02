<?php
// Web Skat AI 0.9.9.141 · 02.01.2027 · übernommen aus skat-bot-arena 0.8.0
declare(strict_types=1);
require_once __DIR__.'/../bot.php';

// Hinterhand im achten Stich. Für jede mögliche Aufteilung werden die letzten
// zwei Stiche mit optimalem Spiel beider Parteien durchgerechnet.
final class V6Eighth
{
    private static function pairs(array $pool, array $void, string $mode): Generator
    {
        $allowed = array_filter($pool, static fn($c)=>!isset($void[SkatRules::effectiveSuit($c,$mode)]));
        foreach ($allowed as $x=>$one) {
            unset($allowed[$x]);
            foreach ($allowed as $y=>$two) yield [$x=>$one,$y=>$two];
        }
    }

    private static function search(SkatGame $game, array $owned, string $mode, int $solo, int $bid, bool $hand): int
    {
        if ($game->finished()) {
            $s=$game->state();
            return SkatSettlement::calculate($owned,$mode,$bid,
                $s['points'][$solo]+SkatCards::countPoints($s['skat']),
                count(array_keys(array_column($s['history'],'winner'),$solo,true)),$hand)['score'];
        }
        $seat=$game->turn();
        $values=[];
        foreach ($game->legalCards() as $card) {
            $next=clone $game;
            $next->play($seat,$card['id']);
            $values[]=self::search($next,$owned,$mode,$solo,$bid,$hand);
        }
        return $seat===$solo ? max($values) : min($values);
    }

    public static function choose(array $prefix, array $own, array $knownSkat, string $mode,
                                  int $solo, int $bid, bool $hand): array
    {
        $a=$prefix[21][0];
        $b=$prefix[22][0];
        $me=($b+1)%3;
        if ($knownSkat && ($me!==$solo || $hand)) throw new LogicException('Skat nicht sichtbar');
        $pool=array_column(SkatCards::createDeck(),null,'id');
        $played=[[],[],[]];
        $void=[];
        foreach ($prefix as $i=>[$seat,$card]) {
            $played[$seat][]=$card;
            unset($pool[$card['id']]);
            $suit=SkatRules::effectiveSuit($card,$mode);
            if ($i%3===0) $lead=$suit;
            elseif ($suit!==$lead) $void[$seat][$lead]=true;
        }
        foreach ([...$own,...$knownSkat] as $card) unset($pool[$card['id']]);
        $sum=[];
        $cases=0;
        foreach (self::pairs($pool,$void[$a]??[],$mode) as $first) {
            $rest=array_diff_key($pool,$first);
            foreach (self::pairs($rest,$void[$b]??[],$mode) as $second) {
                $skat=$knownSkat ?: array_values(array_diff_key($rest,$second));
                $hands=$played;
                foreach ([$a=>$first,$b=>$second,$me=>$own] as $p=>$cards) {
                    $hands[$p]=array_merge($hands[$p],array_values($cards));
                }
                $game=new SkatGame($mode,($prefix[0][0]+2)%3,compact('hands','skat'));
                foreach ($prefix as [$seat,$card]) $game->play($seat,$card['id']);
                $owned=array_merge($hands[$solo],$skat);
                foreach ($game->legalCards() as ['id'=>$id]) {
                    $next=clone $game;
                    $next->play($me,$id);
                    $sum[$id]=($sum[$id]??0)+self::search($next,$owned,$mode,$solo,$bid,$hand);
                }
                $cases++;
            }
        }
        if (!$cases) throw new LogicException('Keine mögliche Verteilung im achten Stich');
        $best=array_keys($sum,$me===$solo ? max($sum) : min($sum),true);
        return ['card'=>count($best)===count($sum) ? null : $best[0],'cases'=>$cases,'sum'=>$sum];
    }
}

// Der Entscheider erhält nur die ersten 26 Züge, die eigenen Karten und ggf. den gedrückten Skat.
final class V6Ninth
{
    private static function score(array $plays, array $last, array $skat, string $mode, int $solo,
                                  int $bid, bool $hand, int $eyes, int $tricks, array $owned): int
    {
        for ($round=9; $round<=10; $round++) {
            $cards = array_column($plays, 1);
            $winner = $plays[SkatRules::trickWinner($cards, $mode)][0];
            foreach ($plays as [$seat,$card]) if ($seat === $solo) $owned[] = $card;
            if ($winner === $solo) {
                $eyes += SkatCards::countPoints($cards);
                $tricks++;
            }
            if ($round === 9) {
                $plays = [];
                for ($i=0; $i<3; $i++) {
                    $p = ($winner+$i)%3;
                    $plays[] = [$p,$last[$p]];
                }
            }
        }
        return SkatSettlement::calculate(array_merge($owned,$skat), $mode, $bid,
            $eyes + SkatCards::countPoints($skat), $tricks, $hand)['score'];
    }

    public static function choose(array $prefix, array $own, array $knownSkat, string $mode,
                                  int $solo, int $bid, bool $hand): array
    {
        $unseen = array_column(SkatCards::createDeck(), null, 'id');
        $void = $owned = [];
        $eyes = $tricks = 0;
        foreach (array_chunk($prefix,3) as $plays) {
            $lead = SkatRules::effectiveSuit($plays[0][1],$mode);
            foreach ($plays as [$seat,$card]) {
                unset($unseen[$card['id']]);
                if (SkatRules::effectiveSuit($card,$mode) !== $lead) $void[$seat][$lead] = true;
                if ($seat === $solo && count($plays) === 3) $owned[] = $card;
            }
            if (count($plays) === 3) {
                $cards = array_column($plays,1);
                if ($plays[SkatRules::trickWinner($cards,$mode)][0] === $solo) {
                    $eyes += SkatCards::countPoints($cards);
                    $tricks++;
                }
            }
        }
        [$a,$b] = array_column($plays,0);
        $me = ($b+1)%3;
        foreach (array_merge($own,$knownSkat) as $card) unset($unseen[$card['id']]);
        $sum = [0,0];
        $cases = 0;
        // Beide Mitspieler haben je eine Karte. Die übrigen unbekannten Karten liegen im Skat.
        foreach ($unseen as $x=>$first) foreach ($unseen as $y=>$second) {
            if ($x === $y || isset($void[$a][SkatRules::effectiveSuit($first,$mode)])
                || isset($void[$b][SkatRules::effectiveSuit($second,$mode)])) continue;
            $skat = $knownSkat ?: array_values(array_diff_key($unseen,[$x=>1,$y=>1]));
            foreach ($own as $i=>$card) {
                $sum[$i] += self::score([...$plays,[$me,$card]], [$a=>$first,$b=>$second,$me=>$own[1-$i]],
                    $skat,$mode,$solo,$bid,$hand,$eyes,$tricks,$owned);
            }
            $cases++;
        }
        if (!$cases) throw new LogicException('Keine mögliche Verteilung');
        $delta = ($sum[1]-$sum[0])*($me === $solo ? 1 : -1);
        return ['card'=>$delta === 0 ? null : $own[(int)($delta>0)]['id'], 'cases'=>$cases];
    }
}
