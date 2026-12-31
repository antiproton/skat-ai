<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  31.12.2026
 * Version:             0.9.9.124
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

declare(strict_types=1);
if(PHP_SAPI!=='cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__.'/../engine/bot.php';
foreach ([0 => [SkatBot1::class, SkatBot2::class, SkatBot3::class],
          1 => [SkatBot1::class, SkatBot2::class], 2 => [SkatBot1::class]] as $humans => $bots) {
    foreach ($bots as $index => $expected) {
        if (SkatBot::forSeat($humans + $index, $humans) !== $expected) {
            throw new RuntimeException('Falscher Bot am Tisch');
        }
    }
}
foreach ([[0, 1], [2, 3], [3, 0]] as [$seat, $humans]) {
    try {
        SkatBot::forSeat($seat, $humans);
        throw new RuntimeException('Ungültiger Bot-Platz akzeptiert');
    } catch (InvalidArgumentException) {
        // Erwartet.
    }
}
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
