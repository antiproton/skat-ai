<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.4.0
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

declare(strict_types=1);
if(PHP_SAPI!=='cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__.'/../engine/bot.php';
$runs = in_array('--quick', $argv ?? [], true) ? 10 : 100;
foreach(SkatRules::GAMES as $mode) {
    for($i=0;$i<$runs;$i++) {
        $frames=SkatBot::simulate($mode,$i%3);
        $last=$frames[30]??[];
        if(count($frames)!==31||!$last['finished']||count($last['history'])!==10||array_sum($last['points'])+SkatCards::countPoints($last['skat'])!==120)throw new RuntimeException('Fehler: '.$mode);
    }
    echo "OK: $mode – $runs Bot-Partien\n";
}
echo ($runs * 6)." Bot-Partien erfolgreich.\n";
