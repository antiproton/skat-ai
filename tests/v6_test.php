<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require_once __DIR__.'/../engine/v6/player.php';
require_once __DIR__.'/../engine/bot_protocol.php';
require_once __DIR__.'/../online/round.php';

mt_srand(141);
$deck=array_column(SkatCards::createDeck(),null,'id');
$parse=static fn($s)=>array_map(static fn($id)=>$deck[$id],explode(' ',$s));
$deal=['hands'=>array_map($parse,['CJ SJ HJ DJ CA C10 CK CQ SA HA','C7 C9 SK S9 S7 H10 H8 DA D9 D7',
    'C8 S8 SQ S10 H7 H9 HK D8 D10 DQ']),'skat'=>$parse('HQ DK')];
foreach ([2,0,1] as $dealer) {
    $game=SkatV6::auctionGame($dealer,$deal);
    $plan=skatBotProtocol(['mode'=>'auto','dealer'=>$dealer,'result'=>$game],str_repeat('1',24),'test');
    if ($plan['botPlayStrategy']!==SkatV6::ID || count($plan['moves'])!==30
        || $plan['moves'][0]['player']!==($dealer+1)%3) throw new LogicException('Wiedergabe');
    foreach ([1,2] as $humans) {
        if (OnlineRound::start($dealer,$humans)['botStrategy']!==SkatV6::ID) throw new LogicException('Tisch');
    }
    $a=SkatCards::deal();
    $b=$a;
    $seat=($dealer+1)%3;
    [$b['hands'][$dealer],$b['hands'][($dealer+2)%3]]=[$a['hands'][($dealer+2)%3],$a['hands'][$dealer]];
    $choose=static fn($cards)=>SkatV6::play(new SkatGame('H',$dealer,$cards),'H',$seat,18,false,'none');
    if ($choose($a)!==$choose($b)) throw new LogicException('Verdeckte Gegnerkarten');
    $g=new SkatGame('H',$dealer,$a);
    while (!$g->finished()) {
        $g->play($g->turn(),SkatV6::play($g,'H',$seat,18,true,'none'));
    }
}
echo "OK: V6, alle Geber, Farbspiel, Handspiel, Protokoll und Bot-Tische.\n";
