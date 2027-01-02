<?php
// Web Skat AI 0.9.9.141 · 02.01.2027 · übernommen aus skat-bot-arena 0.8.0
declare(strict_types=1);
require_once __DIR__.'/../bot.php';

require_once __DIR__.'/contract.php';
require_once __DIR__.'/color.php';
require_once __DIR__.'/ending.php';

final class SkatV6
{
    public const ID='skat-ai-v6';

    public static function model(): ?array
    {
        static $loaded=false, $model=null;
        if ($loaded) return $model;
        $loaded=true;
        $root=dirname(__DIR__,2);
        foreach ([$root.'/data/v3.json',dirname($root).'/skat-bot-arena/.arena/v3.json'] as $file) {
            $m=json_decode((string)@file_get_contents($file,false,null,0,65536),true);
            $w=$m['weights']??null;
            if (($m['schema']??null)!==1 || !is_array($w) || !array_is_list($w) || count($w)!==9) continue;
            foreach ($w as $v) if ((!is_float($v) && !is_int($v)) || !is_finite($v)) continue 2;
            return $model=$m;
        }
        return null;
    }

    private static function features(array $cards): array
    {
        $lengths = array_fill_keys(SkatCards::SUITS,0);
        $ranks = array_count_values(array_column($cards,'rank'));
        $ids = array_flip(array_column($cards,'id'));
        $pairs = 0;
        foreach ($cards as $card) {
            if ($card['rank'] !== 'J') $lengths[$card['suit']]++;
            if ($card['rank'] === 'A' && isset($ids[$card['suit'].'10'])) $pairs++;
        }
        $jacks = $ranks['J'] ?? 0;
        return [1, max($lengths)+$jacks-5, ($ranks['A'] ?? 0)-1, $jacks-1,
            (int)isset($ids['CJ']), (int)isset($ids['SJ']), $ranks['10'] ?? 0,
            count(array_keys($lengths,0,true)), $pairs];
    }

    public static function bid(array $hand): int
    {
        $rating=SkatBidding::evaluate($hand);
        $limit=$rating['limit'];
        // Die Arena reizt ohne zusätzliche Ansagen.
        if (($rating['announcement']??'none')!=='none') {
            $base=SkatSettlement::details($hand,$rating['mode'],$rating['hand'],'none');
            $safe=$base['value'];
            if ($rating['mode']!=='null' && !$base['with']) $safe-=($base['matadors']-1)*$base['base'];
            $limit=min($limit,$safe);
        }
        if (!$limit || !empty($rating['hand']) || !($model=self::model())) return $limit;
        $expected=0;
        foreach (self::features($hand) as $i=>$v) $expected+=$v*$model['weights'][$i];
        if ($expected < -5) return 0;
        return $expected < 0 ? min(20,$limit) : $limit;
    }

    public static function play(SkatGame $game,string $mode,int $solo,int $bid,bool $hand,string $announcement): string
    {
        $legal=$game->legalCards();
        if (count($legal)===1) return $legal[0]['id'];
        // Zusatzansagen eines Menschen behalten die dafür vorgesehene Abwehr.
        if ($announcement!=='none') return SkatBot::playCard($game,$mode,$solo,$announcement);
        $state=$game->state();
        $me=$game->turn();
        $own=$state['hands'][$me];
        $known=$me===$solo && !$hand ? $state['skat'] : [];
        $n=count($state['history']);
        if (($n===7 || $n===8) && count($state['trick'])===2) {
            $prefix=[];
            foreach ([...array_column($state['history'],'plays'),$state['trick']] as $plays) {
                foreach ($plays as $play) $prefix[]=[$play['player'],$play['card']];
            }
            $solver=$n===7 ? V6Eighth::class : V6Ninth::class;
            $advice=$solver::choose($prefix,$own,$known,$mode,$solo,$bid,$hand);
            if ($advice['card']!==null) return $advice['card'];
        }
        $normal=SkatBot::playCard($game,$mode,$solo,'none');
        if ($me!==$solo || !in_array($mode,SkatCards::SUITS,true)) return $normal;
        return V6Color::choose($normal,$own,$known,$state['history'],$state['trick'],$mode,$solo,$game->positions()['dealer']);
    }

    public static function auctionGame(int $dealer=2,?array $deal=null): array
    {
        $deal??=SkatCards::deal();
        $auction=SkatAuction::run(array_map([self::class,'bid'],$deal['hands']),$dealer);
        $solo=$auction['declarer'];
        $mode=null;
        $select=null;
        if ($solo!==null) {
            $auction['originalDeal']=$deal;
            $bid=$auction['bid'];
            [$mode,$hand]=V6Contract::declare($deal,$solo,$bid,$dealer);
            $auction['hand']=$hand;
            $auction['announcement']='none';
            $auction['gameValue']=SkatSettlement::details([...$deal['hands'][$solo],...$deal['skat']],$mode,$hand,'none');
            $auction['overbidAtBaseValue']=$bid>$auction['gameValue']['value'];
            $select=static fn(SkatGame $g)=>self::play($g,$mode,$solo,$bid,$hand,'none');
        }
        $result=SkatBot::playAuction(compact('dealer','deal','auction','mode'),$select);
        $result['botBiddingVersion']=self::ID;
        if ($solo!==null) {
            if (!$hand) $result['botDiscardVersion']=self::ID;
            $result['botPlayStrategy']=self::ID;
        }
        return $result;
    }
}
