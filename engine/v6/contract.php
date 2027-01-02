<?php
// Web Skat AI 0.9.9.141 · 02.01.2027 · übernommen aus skat-bot-arena 0.8.0
declare(strict_types=1);
require_once __DIR__.'/../bot.php';

final class V6Contract
{
    // Nur die zwölf bekannten Karten. Die Spitzen zählen auch im gedrückten Skat.
    private static function select(array $pool, int $bid, string $mode, array $kept, array $buried): array
    {
        $best = [$mode, $kept, $buried];
        $value = SkatSettlement::details($pool, $mode, false, 'none')['value'];
        $threshold = $value >= $bid ? self::quality($mode, $kept, $buried, $value) + 2.0 : -INF;
        foreach (SkatRules::GAMES as $candidate) {
            $base = SkatSettlement::details($pool, $candidate, false, 'none')['value'];
            if ($base < $bid) continue;
            for ($i=0; $i<11; $i++) {
                for ($j=$i+1; $j<12; $j++) {
                    $cards = $pool;
                    unset($cards[$i], $cards[$j]);
                    $pair = [$pool[$i], $pool[$j]];
                    $score = self::quality($candidate, $cards, $pair, $base);
                    if ($score > $threshold) {
                        $threshold = $score;
                        $best = [$candidate, array_values($cards), $pair];
                    }
                }
            }
        }
        return $best;
    }

    // Heuristische Vergleichswerte, keine gemessenen Gewinnwahrscheinlichkeiten.
    private static function quality(string $mode, array $cards, array $pair, int $base): float
    {
        $suits = [];
        $trumps = 0;
        $control = 0;
        foreach ($cards as $card) {
            if (SkatRules::isTrump($card, $mode)) {
                $trumps++;
                $control += match ($card['id']) {
                    'CJ'=>3, 'SJ'=>2.4, 'HJ'=>1.7, 'DJ'=>1.3,
                    default=>match($card['rank']) {'A'=>1.4, '10'=>1, default=>0}
                };
            } else {
                $suits[$card['suit']][$card['rank']] = true;
            }
        }
        if ($mode === 'null') {
            $risk = 0;
            foreach ($suits as $ranks) {
                $missing = 0;
                foreach (['7','8','9','10','J','Q','K','A'] as $rank) {
                    if (!isset($ranks[$rank])) $missing++;
                    else $risk += $missing;
                }
            }
            return $risk > 3 ? -1000 : 23 - 7*$risk;
        }
        $winners = 0;
        $aces = 0;
        $exposed = 0;
        foreach ($suits as $ranks) {
            if (isset($ranks['A'])) {
                $aces++;
                $winners++;
                if (isset($ranks['10'])) {
                    $winners++;
                    if (isset($ranks['K'])) $winners += 0.6;
                }
            } elseif (isset($ranks['10'])) {
                if (count($ranks) === 1) $exposed++;
                else $winners += 0.35;
            }
        }
        $eyes = SkatCards::countPoints($pair);
        if ($mode === 'grand') {
            if ($trumps < 2 || $aces < 2 || $trumps + $winners < 6) return -1000;
            $margin = 1.6*$trumps + $control + 2.1*$winners - 16;
        } else {
            if ($trumps < 4) return -1000;
            $margin = 2.1*$trumps + $control + 2.4*$winners + 0.7*(3-count($suits)) - 17;
        }
        $margin += 0.14*$eyes - 1.8*$exposed;
        // Doppelte Verlustwertung: ein hoher Spielwert allein rechtfertigt keinen Wechsel.
        $weight = 1 / (1 + exp(-0.45*$margin));
        return $base * (3*$weight - 2) + 0.12*$eyes;
    }

    // Schnelle Vorauswahl der Drückpaare. Für Grand sind lange geschlossene Farben wertvoll.
    private static function rank(string $mode,array $cards,array $pair): float
    {
        $suits = [];
        $color = !in_array($mode,['grand','null'],true);
        $trumps = 0;
        $rank = 0.0;
        foreach ($cards as $card) {
            if (SkatRules::isTrump($card,$mode)) {
                $rank += 3 + match($card['rank']) {'J'=>4,'A'=>2,'10'=>1.5,default=>0};
                if ($color) {
                    $trumps++;
                    if ($card['rank']==='J') $rank += match ($card['suit']) {'C'=>4,'S'=>3,'H'=>2,default=>1};
                    if ($card['rank']==='A') $rank += 2;
                }
            } else $suits[$card['suit']][$card['rank']]=true;
        }
        // Ab fünf Trümpfen lassen sich freie Nebenfarben besser zum Stechen nutzen.
        if ($color) $rank += min(6,$trumps)*1.5 + (3-count($suits))*($trumps>=5 ? 3 : 1);
        foreach ($suits as $suit) {
            if ($mode==='null') {
                $missing=0;
                foreach (['7','8','9','10','J','Q','K','A'] as $face) {
                    if (isset($suit[$face])) $rank -= $missing*$missing;
                    else $missing++;
                }
                continue;
            }
            $rank -= 1.4;
            if ($color && isset($suit['10']) && !isset($suit['A'])) {
                $rank -= match(count($suit)) {1=>5,2=>2,default=>0};
            }
            if (isset($suit['A'])) {
                $rank += 4;
                if (isset($suit['10'])) $rank += 4 + (isset($suit['K']) ? 2 : 0);
            } elseif (isset($suit['10'])) $rank += count($suit)>1 ? .7 : -1.5;
        }
        return $rank + ($mode==='null' ? 0 : .18*SkatCards::countPoints($pair));
    }

    // Reproduzierbare Aufteilungen aus den 20 unbekannten Karten ohne Einfluss auf die nächste Gebung.
    private static function samples(array $pool,int $seat): Generator
    {
        $ids=array_column($pool,'id');
        sort($ids);
        $seed=implode(',',$ids);
        $unknown=array_diff_key(array_column(SkatCards::createDeck(),null,'id'),array_flip($ids));
        for ($i=0;$i<32;$i++) {
            $order=[];
            foreach ($unknown as $id=>$card) $order[$id]=hash('sha256',"$seed/$i/$id");
            asort($order,SORT_STRING);
            $cards=array_values(array_replace($order,$unknown));
            $hands=[[],[],[]];
            $hands[($seat+1)%3]=array_slice($cards,0,10);
            $hands[($seat+2)%3]=array_slice($cards,10);
            yield $hands;
        }
    }

    private static function rollout(array $hands,int $seat,array $candidate,int $bid,int $dealer): array
    {
        [$mode,$kept,$buried]=$candidate;
        $hands[$seat]=$kept;
        $game=new SkatGame($mode,$dealer,['hands'=>$hands,'skat'=>$buried]);
        while (!$game->finished()) {
            $game->play($game->turn(),SkatBot::playCard($game,$mode,$seat,'none'));
            if ($mode==='null' && $game->turn()===$seat && !$game->state()['trick']) break;
        }
        $s=$game->state();
        return SkatSettlement::calculate(array_merge($kept,$buried),$mode,$bid,
            $s['points'][$seat]+SkatCards::countPoints($buried),
            count(array_keys(array_column($s['history'],'winner'),$seat,true)),false);
    }

    public static function declare(array &$deal,int $seat,int $bid,int $dealer): array
    {
        $rating=SkatBidding::evaluate($deal['hands'][$seat]);
        $mode=$rating['mode'] ?? 'grand';
        if (!empty($rating['hand'])) return [$mode,true];
        $pool=array_merge($deal['hands'][$seat],$deal['skat']);
        $local=['hands'=>self::samples($pool,$seat)->current(),'skat'=>$deal['skat']];
        $local['hands'][$seat]=$deal['hands'][$seat];
        $local=SkatDiscard::apply($local,$seat,$mode);
        [$original,$local['hands'][$seat],$local['skat']]=self::select($pool,$bid,$mode,$local['hands'][$seat],$local['skat']);
        $choices=[[$original,$local['hands'][$seat],$local['skat']]];
        foreach (SkatRules::GAMES as $mode) {
            if (SkatSettlement::details($pool,$mode,false,'none')['value']<$bid) continue;
            $best=-INF;
            for ($i=0;$i<11;$i++) for ($j=$i+1;$j<12;$j++) {
                $kept=$pool;
                unset($kept[$i],$kept[$j]);
                $pair=[$pool[$i],$pool[$j]];
                $rank=self::rank($mode,$kept,$pair);
                if ($rank>$best) {
                    $best=$rank;
                    $option=[$mode,array_values($kept),$pair];
                }
            }
            if ($mode===$original && !array_diff(array_column($option[2],'id'),array_column($choices[0][2],'id'))) continue;
            $choices[]=$option;
        }
        $active=array_keys($choices);
        $stats=array_fill(0,count($choices),['n'=>0,'wins'=>0,'points'=>0]);
        $mean=static fn($s)=>$s['points']/$s['n'];
        foreach (self::samples($pool,$seat) as $i=>$hands) {
            foreach ($active as $k) {
                $r=self::rollout($hands,$seat,$choices[$k],$bid,$dealer);
                $stats[$k]['n']++;
                $stats[$k]['wins']+=(int)$r['won'];
                $stats[$k]['points']+=$r['score'];
            }
            if ($i===7) {
                usort($active,static fn($a,$b)=>$stats[$b]['points']<=>$stats[$a]['points']);
                $active=array_unique([0,...array_slice($active,0,2)]);
            }
        }
        // Auch eine ursprüngliche Null-Wahl muss die Sicherheitsgrenze schaffen.
        $safe = static fn($k)=>$choices[$k][0]!=='null' || 5*$stats[$k]['wins']>=4*$stats[$k]['n'];
        $winner=0;
        $target=$safe(0) ? $mean($stats[0])+3 : -INF;
        foreach ($active as $k) {
            if ($safe($k) && $mean($stats[$k])>$target) {
                $winner=$k;
                $target=$mean($stats[$k]);
            }
        }
        [$mode,$deal['hands'][$seat],$deal['skat']]=$choices[$winner];
        return [$mode,false];
    }
}
