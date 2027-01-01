<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    01.01.2027
 * Letzte Bearbeitung:  01.01.2027
 * Version:             0.9.9.133
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../online/bots.php';

function checkSeries(bool $ok): void
{
    if (!$ok) throw new RuntimeException('Fehler am Zuschauertisch');
}
function command(array $table, string $action): array
{
    return ['action' => $action, 'id' => $table['id'], 'revision' => (string) $table['revision']];
}
$table = BotSeries::request(null, ['action' => 'startBots', 'games' => '3']);
$totals = [0,0,0];
foreach ([2,0,1] as $i => $dealer) {
    $plan = $table['plan'];
    checkSeries($plan['positions']['dealer'] === $dealer);
    // Ein Testlauf soll keine Trainings- oder Wertungsdaten schreiben.
    $_SESSION['skat_saved_game_bot'] = ['id' => $plan['gameId'], 'status' => 'disabled'];
    for ($step = 0; $step < 200 && $table['round']['phase'] !== 'end'; $step++) {
        $post = command($table, 'tick');
        $table = BotSeries::request($table, $post);
        checkSeries(BotSeries::request($table, $post) === $table);
        $r = $table['round'];
        if (isset($r['contract']['mode'])) {
            $state = OnlineRound::game($r)->state();
            checkSeries(count($state['history']) === intdiv(count($r['moves']), 3));
        }
    }
    checkSeries($r['phase'] === 'end' && $r['auction']['log'] === $plan['auction']['log']);
    if ($plan['contract']) {
        checkSeries($state['finished'] && OnlineRound::settlement($r, $state) === $plan['settlement']);
        $totals[$r['auction']['winner']] += $plan['settlement']['score'];
    }
    checkSeries($r['series']['scores'] === $totals && count($r['series']['games']) === $i + 1);
    $table['round']['resultAt'] = $table['round']['nextAt'] = 0;
    $table = BotSeries::request($table, command($table, 'tick'));
}
checkSeries($table['round']['series']['scores'] === $totals);
$table = BotSeries::request($table, command($table, 'rematch') + ['nextGames' => '6']);
checkSeries($table['round']['series']['limit'] === 6 && $table['round']['series']['number'] === 1);
checkSeries(BotSeries::request($table, command($table, 'resignSeries')) === null);
echo "OK: Zuschauer, Geberwechsel, Wiedergabe, Wertung und Folgeserie.\n";
