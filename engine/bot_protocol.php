<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    18.12.2026
 * Letzte Bearbeitung:  01.01.2027
 * Version:             0.9.9.133
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/game.php';

// Wiedergabe-Frames nicht mehrfach abspeichern: Kartenverteilung und Züge genügen.
function skatBotProtocol(array $saved, string $id, string $version): array
{
    $result = $saved['result'];
    $dealer = $saved['dealer'] ?? 2;
    $auction = $result['auction'];
    $frames = $result['frames'];
    $first = $frames[0];
    $final = $frames[count($frames) - 1];
    if (!$final['finished']) {
        throw new LogicException('Bot-Partie noch nicht abgeschlossen.');
    }
    $deal = ['hands' => $first['hands'], 'skat' => $first['skat']];
    $passed = $saved['mode'] === 'auto' && $auction['declarer'] === null;
    $original = $auction['originalDeal'] ?? (($passed || $auction === null || !empty($auction['hand'])) ? $deal : null);
    $moves = [];
    $analysis = [];
    $wonTricks = [0, 0, 0];
    if (!$passed) {
        $replay = new SkatGame($result['mode'], $dealer, $deal);
        foreach ($final['history'] as $entry) {
            $wonTricks[$entry['winner']]++;
            foreach ($entry['plays'] as $play) {
                $player = $play['player'];
                $card = $play['card']['id'];
                $moves[] = ['player' => $player, 'id' => $card];
                $analysis[] = [
                    'number' => count($moves),
                    'player' => $player,
                    'card' => $card,
                    'legalCards' => array_column($replay->legalCards(), 'id'),
                ];
                $replay->play($player, $card);
            }
        }
        if ($replay->state() !== $final) {
            throw new LogicException('Abweichung beim Bot-Replay.');
        }
    }
    return [
        'schema' => 'web-skat-ai/bot-game-protocol',
        'schemaVersion' => 1,
        'programVersion' => $version,
        'simulationVersion' => $saved['program_version'] ?? null,
        'gameId' => $id,
        'exportedAtUtc' => gmdate('c'),
        'status' => $passed ? 'passed' : 'finished',
        'players' => ['Bot 1', 'Bot 2', 'Bot 3'],
        'positions' => ['dealer' => $dealer, 'forehand' => ($dealer + 1) % 3, 'middlehand' => ($dealer + 2) % 3, 'rearhand' => $dealer],
        'auction' => $auction,
        'contract' => $passed ? null : [
            'mode' => $result['mode'],
            'hand' => $auction['hand'] ?? false,
            'announcement' => $auction['announcement'] ?? 'none',
        ],
        'moves' => $moves,
        'tricks' => $final['history'],
        'points' => $final['points'],
        'wonTricks' => $wonTricks,
        'settlement' => $auction['settlement'] ?? null,
        // Ältere Sitzungen und manuelle Simulationen enthalten keine Strategiekennung.
        'botDiscardVersion' => $result['botDiscardVersion'] ?? null,
        'botBiddingVersion' => $result['botBiddingVersion'] ?? null,
        'botPlayStrategy' => $passed ? null : ($result['botPlayStrategy']
            ?? (($auction['announcement'] ?? 'none') === 'none' ? 'random-legal' : 'announcement-v1')),
        'hiddenCardsRevealed' => true,
        'originalDeal' => $original,
        'originalDealAvailable' => $original !== null,
        'dealAtPlayStart' => $deal,
        'skatEyes' => SkatCards::countPoints($deal['skat']),
        'moveAnalysis' => $analysis,
    ];
}
