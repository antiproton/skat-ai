<?php
// Web Skat AI 0.9.9.141 · 02.01.2027 · übernommen aus skat-bot-arena 0.8.0
declare(strict_types=1);
require_once __DIR__.'/../bot.php';

final class V6Color
{
    // Nur sichtbare Informationen. Auch bei Handspielen bleibt der Skat unbekannt.
    public static function choose(string $normal,array $own,array $buried,array $history,array $trick,string $mode,int $solo,int $dealer): string
    {
        if (count($own)<2) return $normal;
        $pool=array_column(SkatCards::createDeck(),null,'id');
        foreach ([...$own,...$buried] as $c) unset($pool[$c['id']]);
        $played=[[],[],[]];
        $void=[];
        foreach ([...array_column($history,'plays'),$trick] as $plays) {
            foreach ($plays as $i=>$play) {
                $c=$play['card'];
                $p=$play['player'];
                $played[$p][]=$c;
                unset($pool[$c['id']]);
                $suit=SkatRules::effectiveSuit($c,$mode);
                if (!$i) $lead=$suit;
                elseif ($suit!==$lead) $void[$p][$lead]=true;
            }
        }
        // Alternativen: Trumpf von oben oder klein, sichere Volle, billiger Abwurf und Stechen.
        $options=[$normal=>0];
        $groups=[];
        $table=array_column($trick,'card');
        foreach (SkatRules::legalCards($own,$table,$mode) as $card) {
            $suit=SkatRules::effectiveSuit($card,$mode);
            $rank=SkatRules::strength($card,$mode);
            if ($table) {
                $high=$table[0];
                if (isset($table[1]) && SkatRules::beats($table[1],$high,$mode)) $high=$table[1];
                $winning=SkatRules::beats($card,$high,$mode);
                $key=($winning?'win':'lose').($suit==='trump'?'trump':'side');
                $value=$winning && $suit!=='trump' ? $rank : -($card['value']*3+$rank);
                if ($winning && $suit==='trump') $value=-$rank;
                if ($value>($groups[$key][0]??-INF)) $groups[$key]=[$value,$card['id']];
                if ($winning && count($table)===1 && $suit==='trump') $groups['high'.$rank]=[$rank,$card['id']];
            } else {
                if ($suit==='trump') {
                    if ($rank>($groups['top'][0]??-INF)) $groups['top']=[$rank,$card['id']];
                    $cheap=-($card['value']*3+$rank);
                    if ($cheap>($groups['low'][0]??-INF)) $groups['low']=[$cheap,$card['id']];
                } elseif ($card['value']>=10) $groups[$card['id']]=[$rank,$card['id']];
                elseif (-$rank>($groups[$suit][0]??-INF)) $groups[$suit]=[-$rank,$card['id']];
            }
        }
        foreach ($groups as [,$id]) $options[$id]=0;
        if (count($options)<2) return $normal;
        $a=($solo+1)%3;
        $b=($solo+2)%3;
        $seed=implode(',',array_keys($pool)).$mode;
        $n=0;
        for ($i=0;$i<48 && $n<10;$i++) {
            $keys=[];
            foreach ($pool as $id=>$card) $keys[$id]=hash('sha256',"$seed/$i/$id");
            asort($keys,SORT_STRING);
            $rest=array_values(array_replace($keys,$pool));
            $skat=$buried ?: array_splice($rest,0,2);
            $hands=$played;
            $hands[$solo]=array_merge($hands[$solo],$own);
            $free=[];
            foreach ($rest as $c) {
                $suit=SkatRules::effectiveSuit($c,$mode);
                if (isset($void[$a][$suit],$void[$b][$suit])) continue 2;
                if (isset($void[$a][$suit])) $hands[$b][]=$c;
                elseif (isset($void[$b][$suit])) $hands[$a][]=$c;
                else $free[]=$c;
            }
            if (count($hands[$a])>10 || count($hands[$b])>10) continue;
            foreach ($free as $c) $hands[count($hands[$a])<10?$a:$b][]=$c;
            $game=new SkatGame($mode,$dealer,compact('hands','skat'));
            foreach ([...array_column($history,'plays'),$trick] as $plays) {
                foreach ($plays as $play) $game->play($play['player'],$play['card']['id']);
            }
            foreach ($options as $id=>$score) {
                $g=clone $game;
                $g->play($solo,$id);
                while (!$g->finished()) $g->play($g->turn(),SkatBot::playCard($g,$mode,$solo,'none'));
                $eyes=$g->state()['points'][$solo]+SkatCards::countPoints($skat);
                $options[$id]+=$eyes+($eyes>=61?90:0)+($eyes>=90?15:0)-($eyes<=30?30:0);
            }
            $n++;
        }
        if ($n<4 || max($options)<=$options[$normal]+3*$n) return $normal;
        return array_search(max($options),$options,true);
    }
}
