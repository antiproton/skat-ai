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
require_once __DIR__ . '/../config.php';

// Unter derselben Sperre wie der Spieltisch. Keine Änderung der Spielrevision.
final class TableChat
{
    public static function apply(array &$room, int $seat, int $size, array $post, int $now): array
    {
        $chat = SKAT_CONFIG['chat'];
        $room += ['seq' => 0, 'messages' => [], 'open' => null, 'call' => null];
        $op = $post['op'] ?? '';
        $client = $post['client'] ?? '';
        if (!is_string($client) || !preg_match('/^[a-f0-9]{32}$/D', $client) || $seat < 0 || $seat >= $size) {
            throw new InvalidArgumentException();
        }
        $call = &$room['call'];
        if ($call && ($now - min($call['seen']) > $chat['unreachable_s']
            || (!$call['live'] && $now - $call['start'] > $chat['invitation_s']))) {
            $call = null;
        }
        if ($op === 'open' || $op === 'text') {
            $text = $post['text'] ?? '';
            if ($op === 'text' && (!is_string($text) || !preg_match('/^.{1,' . $chat['message_length'] . '}$/usD', trim($text)))) {
                throw new InvalidArgumentException();
            }
            $room['open'] = ['id' => ++$room['seq'], 'from' => $seat];
            if ($op === 'text') {
                $room['messages'][] = $room['open'] + ['text' => trim($text)];
                $room['messages'] = array_slice($room['messages'], -$chat['history']);
            }
        } elseif ($op === 'invite' && !$call && in_array($post['mode'] ?? '', ['video', 'voice'], true)) {
            $call = [
                'id' => bin2hex(random_bytes(12)), 'mode' => $post['mode'], 'from' => $seat,
                'start' => $now, 'clients' => [$seat => $client], 'seen' => [$seat => $now],
                'live' => false, 'signals' => [],
            ];
        } elseif ($op !== 'poll') {
            if (!$call || ($post['call'] ?? '') !== $call['id']
                || ($call['clients'][$seat] ?? $client) !== $client) {
                throw new InvalidArgumentException();
            }
            if ($op === 'stop') {
                $call = null;
            } elseif ($op === 'accept' && !$call['live']) {
                $call['clients'][$seat] = $client;
                $call['seen'][$seat] = $now;
                $call['live'] = count($call['clients']) === $size;
            } elseif ($op === 'signal' && $call['live']) {
                $to = $post['to'] ?? '';
                $sdp = $post['sdp'] ?? '';
                if (!is_string($to) || !in_array($to, ['0','1','2'], true) || (int) $to >= $size
                    || (int) $to === $seat || !is_string($sdp) || strlen($sdp) > 65536
                    || !str_starts_with($sdp, 'v=0') || isset($call['signals'][$to][$seat])) {
                    throw new InvalidArgumentException();
                }
                $call['signals'][$to][$seat] = $sdp;
            } else {
                throw new InvalidArgumentException();
            }
        }
        $public = null;
        if ($call) {
            $mine = ($call['clients'][$seat] ?? '') === $client;
            if ($mine && $now - $call['seen'][$seat] >= 5) {
                $call['seen'][$seat] = $now;
            }
            $public = [
                'id' => $call['id'], 'mode' => $call['mode'], 'from' => $call['from'],
                'live' => $call['live'], 'mine' => $mine, 'accepted' => array_keys($call['clients']),
                'signals' => $mine && ($post['known'] ?? '') !== $call['id'] ? ($call['signals'][$seat] ?? []) : [],
            ];
        }
        return ['open' => $room['open'], 'messages' => $room['messages'], 'call' => $public];
    }
}
