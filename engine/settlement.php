<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.6.1
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/game_value.php';

final class SkatSettlement
{
    public static function calculate(array $cards, string $mode, int $bid, int $eyes, int $tricks): array
    {
        if ($eyes < 0 || $eyes > 120 || $tricks < 0 || $tricks > 10 || $bid < 18 || count($cards) !== 12) {
            throw new InvalidArgumentException('Ungültige Abrechnungsdaten');
        }
        if ($mode === 'null') {
            $overbid = $bid > 23;
            $won = $tricks === 0 && !$overbid;
            return ['won' => $won, 'eyes' => $eyes, 'opponentEyes' => 120 - $eyes,
                'schneider' => false, 'schwarz' => false, 'overbid' => $overbid,
                'gameValue' => 23, 'chargedValue' => 23, 'score' => $won ? 23 : -46];
        }
        $schwarz = $tricks === 0 || $tricks === 10;
        $schneider = $eyes <= 30 || $eyes >= 90;
        $value = SkatGameValue::calculate($cards, $mode, false, $schneider, $schwarz);
        $overbid = $bid > $value['value'];
        $won = $eyes >= 61 && !$overbid;
        $charged = $overbid ? max($value['value'], intdiv($bid + $value['base'] - 1, $value['base']) * $value['base']) : $value['value'];
        return [
            'won' => $won, 'eyes' => $eyes, 'opponentEyes' => 120 - $eyes,
            'schneider' => $schneider || $schwarz, 'schwarz' => $schwarz,
            'overbid' => $overbid, 'gameValue' => $value['value'],
            'chargedValue' => $charged, 'score' => $won ? $charged : -2 * $charged,
        ];
    }
}
