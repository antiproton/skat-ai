<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  19.12.2026
 * Version:             0.9.9.3
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../engine/bot.php';

$runs = in_array('--quick', $argv, true) ? 30 : 300;
$played = 0;
for ($i = 0; $i < $runs; $i++) {
    $result = SkatBot::auctionGame($i % 3);
    $auction = $result['auction'];
    $frames = $result['frames'];
    $winner = $auction['declarer'];
    if ($winner === null) {
        if (count($frames) !== 1 || !$frames[0]['finished'] || $auction['bid'] !== 0) {
            throw new RuntimeException('Ungültiges Einpassen');
        }
        continue;
    }
    $played++;
    $initial = $frames[0];
    $final = $frames[count($frames) - 1];
    if (count($frames) !== 31 || !$final['finished'] || count($final['history']) !== 10 || $final['turn'] !== null) {
        throw new RuntimeException('Unvollständige Partie');
    }
    $ids = [];
    $points = [0, 0, 0];
    $game = new SkatGame($result['mode'], $i % 3, ['hands' => $initial['hands'], 'skat' => $initial['skat']]);
    foreach ($final['history'] as $trick) {
        foreach ($trick['plays'] as $play) {
            $ids[] = $play['card']['id'];
            $game->play($play['player'], $play['card']['id']);
        }
        $points[$trick['winner']] += SkatCards::countPoints(array_column($trick['plays'], 'card'));
    }
    $ids = array_merge($ids, array_column($final['skat'], 'id'));
    if (count(array_unique($ids)) !== 32 || $points !== $final['points'] || $game->state() !== $final || array_sum($points) + SkatCards::countPoints($final['skat']) !== 120) {
        throw new RuntimeException('Kartenbestand, Zugfolge oder Augen fehlerhaft');
    }
    $settlement = $auction['settlement'];
    $eyes = $points[$winner] + SkatCards::countPoints($final['skat']);
    $tricks = count(array_filter($final['history'], static fn(array $h): bool => $h['winner'] === $winner));
    $target = match ($auction['announcement']) {
        'schneider' => $eyes >= 90,
        'schwarz', 'ouvert' => $tricks === 10,
        default => $eyes >= 61,
    };
    $won = !$settlement['overbid'] && ($result['mode'] === 'null' ? $tricks === 0 : $target);
    if ($settlement['eyes'] !== $eyes || $settlement['opponentEyes'] !== 120 - $eyes || $settlement['won'] !== $won || $settlement['score'] !== ($won ? $settlement['chargedValue'] : -2 * $settlement['chargedValue'])) {
        throw new RuntimeException('Abrechnung inkonsistent');
    }
}
if ($played === 0) throw new RuntimeException('Keine Partie zustande gekommen');
echo "OK: $runs Reizdurchläufe, $played vollständige Partien, " . ($runs - $played) . " eingepasst.\n";
