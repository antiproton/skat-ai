<?php
/**
 * Projekt: Web Skat AI
 * Erstellungsdatum: 15.12.2026
 * Letzte Bearbeitung: 25.12.2026
 * Version: 0.9.9.15
 * Ersteller: ChatGPT / Dr. R. Urban
 * Lizenz: MIT
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../engine/game.php';
$root = dirname(__DIR__);
$python = getenv('SKAT_PYTHON') ?: (PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3');
function runPython(array $command, string $root): void {
    $process = proc_open($command, [0 => ['pipe','r'], 1 => STDOUT, 2 => STDERR], $pipes, $root, null, ['bypass_shell'=>true]);
    if (!is_resource($process)) throw new RuntimeException('Python konnte nicht gestartet werden.');
    fclose($pipes[0]);
    if (proc_close($process) !== 0) throw new RuntimeException('Python-Test fehlgeschlagen. Python-Pfad gegebenenfalls über SKAT_PYTHON setzen.');
}
runPython([$python, '-B', $root . '/python/test_engine.py'], $root);
$cases = [];
$runs = in_array('--quick', $argv, true) ? 5 : 50;
foreach (SkatRules::GAMES as $mode) {
    for ($i = 0; $i < $runs; $i++) {
        $deal = SkatCards::deal();
        $game = new SkatGame($mode, $i % 3, $deal);
        $case = ['mode'=>$mode, 'dealer'=>$i%3, 'hands'=>array_map(static fn($h)=>array_column($h,'id'),$deal['hands']), 'skat'=>array_column($deal['skat'],'id'), 'steps'=>[]];
        while (!$game->finished()) {
            $player = $game->turn();
            $legal = array_column($game->legalCards(), 'id');
            $card = $legal[array_rand($legal)];
            $game->play($player, $card);
            $state = $game->state();
            $case['steps'][] = ['player'=>$player,'legal'=>$legal,'card'=>$card,'points'=>$state['points'],'next'=>$state['turn']];
        }
        $case['winners'] = array_column($game->state()['history'], 'winner');
        $cases[] = $case;
    }
}
require_once $root . '/storage/files.php';
$file = skatDataPath() . '/compare-' . bin2hex(random_bytes(12)) . '.tmp';
try {
    if (file_put_contents($file, json_encode($cases, JSON_THROW_ON_ERROR)) === false) throw new RuntimeException('JSON konnte nicht geschrieben werden');
    runPython([$python, '-B', $root . '/python/compare_engine.py', $file], $root);
} finally {
    if (is_file($file)) {
        unlink($file);
    }
}
