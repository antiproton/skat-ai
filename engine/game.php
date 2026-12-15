<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.3.0
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

declare(strict_types=1);
require_once __DIR__.'/rules.php';
final class SkatGame {
    private array $hands;
    private array $skat;
    private array $trick=[];
    private array $history=[];
    private array $points=[0,0,0];
    private int $turn;
    private int $dealer;
    private string $game;
    public function __construct(string $game,int $dealer=2,?array $deal=null) {
        if(!in_array($game,SkatRules::GAMES,true)||$dealer<0||$dealer>2) throw new InvalidArgumentException('Ungültige Spielparameter');
        $deal=$deal??SkatCards::deal();
        $deck=array_column(SkatCards::createDeck(),null,'id');
        if(!isset($deal['hands'],$deal['skat'])||array_keys($deal['hands'])!==[0,1,2]||count($deal['skat'])!==2) throw new InvalidArgumentException('Ungültige Verteilung');
        $seen=[];
        foreach(array_merge($deal['hands'],[$deal['skat']]) as $i=>$cards) {
            if(count($cards)!==($i===3?2:10)) throw new InvalidArgumentException('Ungültige Kartenanzahl');
            foreach($cards as $card) {
                $id=$card['id']??'';
                if(!isset($deck[$id])||isset($seen[$id])||$card!==$deck[$id]) throw new InvalidArgumentException('Ungültige oder doppelte Karte');
                $seen[$id]=true;
            }
        }
        $this->hands=$deal['hands'];
        $this->skat=$deal['skat'];
        $this->game=$game;
        $this->dealer=$dealer;
        $this->turn=($dealer+1)%3;
    }
    public function positions(): array {
        return ['dealer'=>$this->dealer,'forehand'=>($this->dealer+1)%3,'middlehand'=>($this->dealer+2)%3,'rearhand'=>$this->dealer];
    }
    public function nextDealer(): int {
        return ($this->dealer+1)%3;
    }
    public function finished(): bool {
        return count($this->history)===10;
    }
    public function turn(): ?int {
        return $this->finished()?null:$this->turn;
    }
    public function legalCards(): array {
        return $this->finished()?[]:SkatRules::legalCards($this->hands[$this->turn],array_column($this->trick,'card'),$this->game);
    }
    public function play(int $player,string $id): void {
        if($this->finished()||$player!==$this->turn) throw new LogicException('Spieler nicht am Zug');
        if(!in_array($id,array_column($this->legalCards(),'id'),true)) throw new LogicException('Unzulässiger Zug');
        foreach($this->hands[$player] as $i=>$card) if($card['id']===$id) {
            array_splice($this->hands[$player],$i,1);
            $this->trick[]=['player'=>$player,'card'=>$card];
            break;
        }
        if(count($this->trick)<3) {
            $this->turn=($player+1)%3;
            return;
        }
        $cards=array_column($this->trick,'card');
        $winner=$this->trick[SkatRules::trickWinner($cards,$this->game)]['player'];
        $points=SkatCards::countPoints($cards);
        $this->points[$winner]+=$points;
        $this->history[]=['plays'=>$this->trick,'winner'=>$winner,'points'=>$points];
        $this->trick=[];
        $this->turn=$winner;
    }
    /** Internal state for simulation; not a public player view. */
    public function state(): array {
        return ['hands'=>$this->hands,'skat'=>$this->skat,'trick'=>$this->trick,'history'=>$this->history,'points'=>$this->points,'turn'=>$this->turn(),'finished'=>$this->finished()];
    }
}
