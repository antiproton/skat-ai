<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    26.12.2026
 * Letzte Bearbeitung:  02.01.2027
 * Version:             0.9.9.141
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../engine/v6/player.php';
require_once __DIR__ . '/../engine/human_auction.php';
require_once __DIR__ . '/../engine/contract.php';

final class OnlineRound
{
    public static function start(int $dealer, int $humans): array
    {
        $round = [
            'deal' => SkatCards::deal(), 'auction' => HumanAuction::start($dealer),
            'botStrategy' => SkatV6::ID, 'phase' => 'auction', 'moves' => [], 'contract' => ['hand' => false],
            // Erster Bot-Sitz, alle folgenden Plätze sind ebenfalls Bots.
            'bot' => $humans < 3 ? $humans : null,
        ];
        self::bot($round);
        return $round;
    }

    public static function game(array $r): SkatGame
    {
        $game = new SkatGame($r['contract']['mode'], $r['auction']['dealer'], $r['deal']);
        foreach ($r['moves'] as $move) {
            $game->play($move['player'], $move['id']);
        }
        return $game;
    }

    public static function settlement(array $r, array $state): array
    {
        $solo = $r['auction']['winner'];
        $c = $r['contract'];
        $tricks = array_count_values(array_column($state['history'], 'winner'));
        $rest = !empty($r['gift']['toSolo']) ? $r['gift'] : null;
        return SkatSettlement::calculate(
            array_merge($r['deal']['hands'][$solo], $state['skat']), $c['mode'], $r['auction']['bid'],
            $state['points'][$solo] + SkatCards::countPoints($state['skat']) + ($rest['eyes'] ?? 0),
            ($tricks[$solo] ?? 0) + ($rest['tricks'] ?? 0),
            $c['hand'], $c['announcement']
        );
    }

    public static function turn(array $r): ?int
    {
        return match ($r['phase']) {
            'auction' => HumanAuction::turn($r['auction']),
            'play' => (isset($r['trickUntil']) || isset($r['offerRest'])) ? null : self::game($r)->turn(),
            'end' => null,
            default => $r['auction']['winner'],
        };
    }

    private static function bid(array &$r, int $seat, string $action): void
    {
        HumanAuction::act($r['auction'], $seat, $action);
        if ($r['auction']['done']) {
            $r['phase'] = $r['auction']['winner'] === null ? 'end' : 'choice';
        }
    }

    private static function play(array &$r, SkatGame $game, int $seat, string $id): void
    {
        if (!in_array($id, array_column($game->legalCards(), 'id'), true)) {
            throw new InvalidArgumentException();
        }
        $game->play($seat, $id);
        unset($r['displayUntil']);
        $r['moves'][] = ['player' => $seat, 'id' => $id];
        if ($game->finished()) {
            $r['phase'] = 'end';
        } elseif (count($r['moves']) % 3 === 0) {
            // Nur der Bot wartet mit dem Ausspiel. Menschen können sofort weiterspielen.
            $deadline = $game->turn() >= ($r['bot'] ?? 3) ? 'trickUntil' : 'displayUntil';
            $r[$deadline] = microtime(true) + SKAT_CONFIG['online']['trick_s'];
        }
    }

    private static function bot(array &$r, bool $step = false): void
    {
        // Am Einzeltisch fordert der Browser jede Botaktion separat an.
        if ($r['bot'] === 1 && !$step) return;
        $v6 = ($r['botStrategy'] ?? null) === SkatV6::ID;
        $remaining = $step ? 1 : PHP_INT_MAX;
        while ($remaining-- > 0 && isset($r['bot']) && ($seat = self::turn($r)) !== null && $seat >= $r['bot']) {
            $a = $r['auction'];
            if ($r['phase'] === 'play') {
                $c = $r['contract'];
                $game = self::game($r);
                $id = $v6
                    ? SkatV6::play($game, $c['mode'], $a['winner'], $a['bid'], $c['hand'], $c['announcement'])
                    : SkatBot::playCard($game, $c['mode'], $a['winner'], $c['announcement']);
                self::play($r, $game, $seat, $id);
                continue;
            }
            $cards = $r['deal']['hands'][$seat];
            if ($r['phase'] === 'auction') {
                $limit = $v6 ? SkatV6::bid($cards) : SkatBidding::evaluate($cards)['limit'];
                $actions = HumanAuction::actions($a);
                self::bid($r, $seat, count($actions) > 1 && $limit >= HumanAuction::value($a)
                    ? $actions[0] : 'pass');
                continue;
            }
            if ($v6) {
                [$mode, $hand] = V6Contract::declare($r['deal'], $seat, $a['bid'], $a['dealer']);
                $r['contract'] = ['mode'=>$mode, 'hand'=>$hand, 'announcement'=>'none'];
                $r['phase'] = 'play';
                continue;
            }
            $rating = SkatBidding::evaluate($cards);
            $mode = $rating['mode'] ?? 'grand';
            $hand = !empty($rating['hand']);
            if (!$hand) {
                $r['deal'] = SkatDiscard::apply($r['deal'], $seat, $mode);
            }
            $r['contract'] = [
                'mode' => $mode, 'hand' => $hand,
                'announcement' => SkatBidding::announcement($rating, $r['deal']['hands'][$seat]),
            ];
            $r['phase'] = 'play';
        }
    }

    // Die Pause für den Zwischenstand beginnt erst nach der Anzeige des letzten Stichs.
    public static function advance(array &$r, float $now): bool
    {
        if (isset($r['offerRest'])) return false;
        if (isset($r['trickUntil'])) {
            if ($now < $r['trickUntil']) {
                return false;
            }
            unset($r['trickUntil']);
            self::bot($r);
            return true;
        }
        $series = $r['series'] ?? null;
        if ($r['phase'] !== 'end' || isset($r['seriesResignedBy'])) {
            return false;
        }
        // Fehlendes Protokoll vor dem nächsten Geben ergänzen, ohne erneut zu werten.
        $restored = false;
        if ($series && !isset($series['games'][$series['number']]) && !isset($r['gameResignedBy'])
            && ($r['auction']['winner'] === null || isset($r['gift']) || count($r['moves']) === 30)) {
            $series['games'][$series['number']] = self::record($r);
            $r['series'] = $series;
            $restored = true;
        }
        if ($series && $series['number'] >= $series['limit']) return $restored;
        if (!isset($r['nextAt'])) {
            $r['nextAt'] = max($now, $r['resultAt'] ?? 0) + SKAT_CONFIG['online']['standings_s'];
            return true;
        }
        if ($now < $r['nextAt']) {
            return $restored;
        }
        $r = self::start(($r['auction']['dealer'] + 1) % 3, $r['bot'] ?? 3);
        if ($series) {
            $series['number']++;
            $r['series'] = $series;
        }
        return true;
    }

    // Serien bleiben getrennt. Nur für die Anzeige die Punkte am Tisch addieren.
    public static function totals(array $series): array
    {
        $totals = $series['scores'];
        foreach ($series['previous'] ?? [] as $past) {
            foreach ($past['scores'] as $seat => $score) $totals[$seat] += $score;
        }
        return $totals;
    }

    public static function canReveal(array $r, int $seat): bool
    {
        return $r['phase'] === 'play' && empty($r['revealed'][$seat])
            && !($seat === $r['auction']['winner'] && $r['contract']['announcement'] === 'ouvert')
            && count(array_keys(array_column($r['moves'], 'player'), $seat, true)) < 10;
    }

    public static function partner(array $r, int $seat): ?int
    {
        $solo = $r['auction']['winner'];
        if ($seat === $solo) return null;
        $other = 3 - $solo - $seat;
        return $other < ($r['bot'] ?? 3) ? $other : null;
    }

    private static function giveRest(array &$r, int $from): void
    {
        $state = self::game($r)->state();
        // Der laufende Stich gehört zum Rest. Der Skat bleibt beim Alleinspieler.
        $r['gift'] = [
            'by' => $from, 'toSolo' => $from !== $r['auction']['winner'],
            'tricks' => 10 - count($state['history']),
            'eyes' => 120 - array_sum($state['points']) - SkatCards::countPoints($state['skat']),
        ];
        unset($r['offerRest'], $r['trickUntil'], $r['displayUntil']);
        $r['phase'] = 'end';
        self::book($r);
    }

    public static function act(array &$r, int $seat, string $action, array $post): void
    {
        $humans = $r['bot'] ?? 3;
        if ($seat < 0 || $seat >= $humans) {
            throw new InvalidArgumentException();
        }
        if ($action === 'botStep') {
            if ($humans !== 1 || !in_array(self::turn($r), [1, 2], true)) {
                throw new InvalidArgumentException();
            }
            self::bot($r, true);
            self::book($r);
            return;
        }
        // Erst nach der letzten menschlichen Zusage neu geben. Keine erneute Wertung.
        if ($action === 'rematch') {
            $series = $r['series'] ?? null;
            if ($r['phase'] !== 'end' || !$series || $series['number'] !== $series['limit']
                || isset($r['seriesResignedBy']) || isset($r['rematch'][$seat])
                || ($r['resultAt'] ?? 0) > microtime(true)) {
                throw new InvalidArgumentException();
            }
            $requested = $post['nextGames'] ?? (string) $series['limit'];
            if (!in_array($requested, array_map('strval', SKAT_CONFIG['online']['games']), true)) {
                throw new InvalidArgumentException();
            }
            // Die erste Zusage legt die Länge fest, auch bei gleichzeitigen Anfragen.
            $nextLimit = (int) $requested;
            if (!empty($r['rematch']) && $nextLimit !== ($r['nextLimit'] ?? $series['limit'])) {
                throw new InvalidArgumentException('nextLimit');
            }
            $r['nextLimit'] = $nextLimit;
            $r['rematch'][$seat] = true;
            if (count($r['rematch']) === $humans) {
                $r = self::start(($r['auction']['dealer'] + 1) % 3, $humans);
                // Flache Liste ohne Kopien der jeweils älteren Serien.
                $previous = $series['previous'] ?? [];
                unset($series['previous']);
                $previous[] = $series;
                $r['series'] = [
                    'limit' => $nextLimit, 'number' => 1,
                    'scores' => [0, 0, 0], 'previous' => $previous,
                ];
            }
            return;
        }
        if ($r['phase'] === 'play') {
            if (isset($r['offerRest'])) {
                $from = $r['offerRest'];
                $partner = self::partner($r, $from);
                if ($action === 'acceptRest' && $seat === $partner) {
                    self::giveRest($r, $from);
                } elseif (($action === 'rejectRest' && $seat === $partner)
                    || ($action === 'cancelRest' && $seat === $from)) {
                    unset($r['offerRest']);
                } else {
                    throw new InvalidArgumentException();
                }
                return;
            }
            if ($action === 'giftRest') {
                if (self::partner($r, $seat) === null) {
                    self::giveRest($r, $seat);
                } else {
                    $r['offerRest'] = $seat;
                }
                return;
            }
            if ($action === 'revealHand' && self::canReveal($r, $seat)) {
                $r['revealed'][$seat] = true;
                return;
            }
        }
        if (self::turn($r) !== $seat) {
            throw new InvalidArgumentException();
        }
        $phase = $r['phase'];
        if ($phase === 'auction') {
            self::bid($r, $seat, $action);
        } elseif ($phase === 'choice' && in_array($action, ['hand', 'pickup'], true)) {
            $r['contract']['hand'] = $action === 'hand';
            $r['phase'] = $action === 'hand' ? 'declare' : 'discard';
        } elseif ($phase === 'discard' && $action === 'discard') {
            $ids = $post['cards'] ?? null;
            $cards = array_merge($r['deal']['hands'][$seat], $r['deal']['skat']);
            if (!is_array($ids) || count($ids) !== 2 || !is_string($ids[0] ?? null)
                || !is_string($ids[1] ?? null) || $ids[0] === $ids[1]
                || array_diff($ids, array_column($cards, 'id'))) {
                throw new InvalidArgumentException();
            }
            $r['deal']['hands'][$seat] = [];
            $r['deal']['skat'] = [];
            foreach ($cards as $card) {
                if (in_array($card['id'], $ids, true)) {
                    $r['deal']['skat'][] = $card;
                } else {
                    $r['deal']['hands'][$seat][] = $card;
                }
            }
            $r['phase'] = 'declare';
        } elseif ($phase === 'declare' && $action === 'declare' && is_string($post['mode'] ?? null)) {
            $choices = SkatContract::choices($r['contract']['hand'], $r['auction']['bid']);
            $choice = $choices[$post['mode']] ?? null;
            if (empty($choice['allowed'])) {
                throw new InvalidArgumentException();
            }
            $r['contract'] = $choice;
            $r['phase'] = 'play';
        } elseif ($phase === 'play' && $action === 'play' && is_string($post['card'] ?? null)) {
            self::play($r, self::game($r), $seat, $post['card']);
        } else {
            throw new InvalidArgumentException();
        }
        self::bot($r);
        self::book($r);
    }

    private static function book(array &$r): void
    {
        // Wertung und Protokoll nur beim Abschluss gemeinsam buchen.
        if (isset($r['series']) && $r['phase'] === 'end') {
            $entry = self::record($r);
            if ($entry['solo'] !== null) {
                $r['series']['scores'][$entry['solo']] += $entry['result']['score'];
            }
            $entry['scores'] = $r['series']['scores'];
            $r['series']['games'][$r['series']['number']] = $entry;
        }
    }

    // Auch nach einem Update kann das noch vorhandene Endspiel protokolliert werden.
    private static function record(array $r): array
    {
        $a = $r['auction'];
        $entry = ['dealer' => $a['dealer'], 'solo' => $a['winner'], 'bid' => $a['bid'], 'log' => $a['log']];
        if ($a['winner'] !== null) {
            $state = self::game($r)->state();
            $entry['contract'] = $r['contract'];
            $entry['result'] = self::settlement($r, $state);
            $entry['history'] = [];
            if (isset($r['gift'])) $entry['gift'] = $r['gift'];
            $entry['points'] = $state['points'];
            $entry['skat'] = $state['skat'];
            foreach ($state['history'] as $trick) {
                // Für das abgeschlossene Stichprotokoll genügen die Kartenkennungen.
                foreach ($trick['plays'] as $i => $play) {
                    $trick['plays'][$i]['card'] = ['id' => $play['card']['id']];
                }
                $entry['history'][] = $trick;
            }
        }
        $entry['scores'] = $r['series']['scores'];
        return $entry;
    }
}
