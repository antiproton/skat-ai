<?php
/**
 * Projekt: Web Skat AI
 * Erstellungsdatum: 16.12.2026
 * Letzte Bearbeitung: 16.12.2026
 * Version: 0.9.1
 * Ersteller: ChatGPT / Dr. R. Urban
 * Lizenz: MIT
 */
declare(strict_types=1);
require_once __DIR__.'/auction.php';
final class HumanAuction
{
    public static function start(int $dealer): array
    {
        return ['dealer'=>$dealer,'holder'=>($dealer+1)%3,'challenger'=>($dealer+2)%3,
            'round'=>0,'bid'=>0,'phase'=>'bid','done'=>false,'winner'=>null,'log'=>[]];
    }
    public static function turn(array $s): int
    {
        return $s['phase']==='bid' ? $s['challenger'] : $s['holder'];
    }
    public static function value(array $s): int
    {
        if ($s['phase']==='final') return 18;
        if ($s['phase']==='hold') return $s['bid'];
        foreach (SkatAuction::values() as $v) if ($v>$s['bid']) return $v;
        return 0;
    }
    public static function actions(array $s): array
    {
        if ($s['done']) return [];
        if ($s['phase']==='bid' && self::value($s)===0) return ['pass'];
        return [$s['phase']==='bid'?'bid':'hold','pass'];
    }
    private static function advance(array &$s): void
    {
        if ($s['round']===0) {
            $s['round']=1;
            $s['challenger']=$s['dealer'];
            $s['phase']='bid';
        } elseif ($s['bid']===0) {
            $s['phase']='final';
        } else {
            $s['done']=true;
            $s['winner']=$s['holder'];
        }
    }
    public static function act(array &$s, int $player, string $action): void
    {
        if ($s['done'] || self::turn($s)!==$player || !in_array($action,self::actions($s),true))
            throw new InvalidArgumentException('Invalid bidding action');
        $value=self::value($s);
        $s['log'][]=['player'=>$player,'action'=>$action,'value'=>$value];
        if ($s['phase']==='final') {
            $s['done']=true;
            if ($action==='hold') { $s['bid']=18; $s['winner']=$player; }
        } elseif ($s['phase']==='bid') {
            if ($action==='pass') self::advance($s);
            else { $s['bid']=$value; $s['phase']='hold'; }
        } elseif ($action==='pass') {
            $s['holder']=$s['challenger'];
            self::advance($s);
        } else {
            $s['phase']='bid';
        }
    }
}
