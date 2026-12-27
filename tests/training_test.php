<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    19.12.2026
 * Letzte Bearbeitung:  27.12.2026
 * Version:             0.9.9.52
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../engine/training.php';

function checkTraining(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

foreach ([0, 99, 101, 10001] as $target) {
    try {
        SkatTraining::start($target, 'test');
        throw new RuntimeException('Falsche Serienlänge akzeptiert.');
    } catch (InvalidArgumentException $expected) {
    }
}
foreach (SkatTraining::SIZES as $target) {
    $s = SkatTraining::start($target, 'test');
    checkTraining($s['target'] === $target && $s['elo'] === [1000, 1000, 1000], 'Startwerte');
}
$deals = 0;
$passed = SkatTraining::advance($s, static function (int $dealer) use (&$deals): array {
    checkTraining($dealer === ($deals++ + 2) % 3, 'Geberwechsel');
    return ['auction' => ['declarer' => null]];
});
checkTraining($passed['passed'] === $deals && $deals <= SkatTraining::BATCH
    && !$passed['played'] && $passed['elo'] === $s['elo'], 'Einpassen');

foreach ([true, false] as $won) {
    $s = SkatTraining::start(SkatTraining::DEFAULT_GAMES, 'test');
    $s['target'] = 100;
    $s['played'] = 99;
    $s = SkatTraining::advance($s, static fn(int $dealer): array => [
        'mode' => 'grand',
        'auction' => ['declarer' => 1, 'settlement' => ['won' => $won, 'score' => $won ? 48 : -96]],
    ]);
    checkTraining($s['played'] === 100 && $s['contracts']['grand'] === 1, 'Ziel');
    checkTraining($s['elo'] == ($won ? [992, 1016, 992] : [1008, 984, 1008]), 'Team-Elo');
    checkTraining(array_column($s['bots'], 'defenceWins') === ($won ? [0, 0, 0] : [1, 0, 1])
        && $s['bots'][1]['soloWins'] === (int) $won
        && $s['bots'][1]['score'] === ($won ? 48 : -96), 'Rollen und Punkte');
}

$s = SkatTraining::start(SkatTraining::DEFAULT_GAMES, 'test');
$s['target'] = 100;
do {
    $s = SkatTraining::advance($s);
} while ($s['played'] < $s['target']);
$soloWins = array_sum(array_column($s['bots'], 'soloWins'));
checkTraining(array_sum($s['contracts']) === 100 && array_sum(array_column($s['bots'], 'solo')) === 100
    && array_sum(array_column($s['bots'], 'defenceWins')) === 2 * (100 - $soloWins)
    && abs(array_sum($s['elo']) - 3000) < 0.00001 && $s['seconds'] > 0, 'Seriensummen');
checkTraining(SkatTraining::advance($s) === $s, 'Abgeschlossene Serie bleibt unverändert.');
echo "OK: Serienlängen, Geber, Einpassen, Rollen, Elo und 100 gewertete Spiele.\n";
