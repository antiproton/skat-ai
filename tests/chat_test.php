<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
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
require_once __DIR__ . '/../online/chat.php';

function checkChat(bool $ok): void
{
    if (!$ok) throw new RuntimeException('Chat-Test fehlgeschlagen');
}

$room = [];
$send = static function (int $seat, string $op, array $data = [], int $time = 10) use (&$room): array {
    return TableChat::apply($room, $seat, 3, $data + [
        'op' => $op, 'client' => str_repeat((string) $seat, 32),
    ], $time);
};
$reject = static function (int $seat, string $op, array $data = []) use ($send): void {
    try {
        $send($seat, $op, $data);
    } catch (InvalidArgumentException $expected) {
        return;
    }
    throw new RuntimeException('Ungültige Chataktion akzeptiert');
};
$reject(3, 'poll');
$reject(0, 'text', ['text' => str_repeat('a', SKAT_CONFIG['chat']['message_length'] + 1)]);
for ($i = 1; $i <= SKAT_CONFIG['chat']['history'] + 1; $i++) {
    $send(0, 'text', ['text' => "Grüße $i"]);
}
$list = $send(1, 'poll');
checkChat(count($list['messages']) === SKAT_CONFIG['chat']['history'] && $list['messages'][0]['text'] === 'Grüße 2');
$invite = $send(0, 'invite', ['mode' => 'video']);
$id = ['call' => $invite['call']['id']];
$reject(2, 'accept', ['call' => 'alt']);
$reject(1, 'invite', ['mode' => 'voice']);
checkChat(!$send(1, 'accept', $id)['call']['live']);
$signal = $id + ['to' => '1', 'sdp' => "v=0\r\n"];
$reject(0, 'signal', $signal);
checkChat($send(2, 'accept', $id)['call']['live']);
$send(0, 'signal', $signal);
$reject(0, 'signal', $signal);
checkChat($send(1, 'poll')['call']['signals'][0] === $signal['sdp']);
checkChat(!$send(2, 'poll')['call']['signals']);
checkChat(!$send(1, 'poll', ['client' => str_repeat('a', 32)])['call']['signals']);
checkChat($send(2, 'stop', $id)['call'] === null);
$send(1, 'invite', ['mode' => 'voice']);
checkChat($send(0, 'poll', [], 11 + SKAT_CONFIG['chat']['unreachable_s'])['call'] === null);
echo "OK: Textgrenze, Zustimmung, Tischplätze, Signale, Abbruch, Zeitablauf.\n";
