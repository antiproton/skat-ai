<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.6.3
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/game_value.php';

final class SkatSettlement
{
    public static function calculate(array $cards, string $mode, int $bid, int $eyes, int $tricks, bool $hand = false, string $announcement = 'none'): array
    {
        if ($eyes < 0 || $eyes > 120 || $tricks < 0 || $tricks > 10 || $bid < 18 || count($cards) !== 12) {
            throw new InvalidArgumentException('Ungültige Abrechnungsdaten');
        }
        if (!in_array($announcement, ['none', 'schneider', 'schwarz', 'ouvert'], true)
            || ($mode === 'null' && !in_array($announcement, ['none', 'ouvert'], true))
            || ($mode !== 'null' && !$hand && $announcement !== 'none')) {
            throw new InvalidArgumentException('Unzulässige Spielansage');
        }
        if ($mode === 'null') {
            $nullValue = $announcement === 'ouvert' ? ($hand ? 59 : 46) : ($hand ? 35 : 23);
            $overbid = $bid > $nullValue;
            $won = $tricks === 0 && !$overbid;
            return ['won' => $won, 'eyes' => $eyes, 'opponentEyes' => 120 - $eyes,
                'schneider' => false, 'schwarz' => false, 'overbid' => $overbid,
                'gameValue' => $nullValue, 'chargedValue' => $nullValue, 'score' => $won ? $nullValue : -2 * $nullValue];
        }
        $schwarz = $tricks === 0 || $tricks === 10;
        $schneider = $eyes <= 30 || $eyes >= 90;
        $value = SkatGameValue::calculate($cards, $mode, $hand, $schneider, $schwarz);
        $announcedSchneider = $announcement !== 'none';
        $announcedSchwarz = in_array($announcement, ['schwarz', 'ouvert'], true);
        $extra = (int)$announcedSchneider + (int)$announcedSchwarz + (int)($announcement === 'ouvert');
        $value = SkatGameValue::calculate($cards, $mode, $hand,
            $schneider || $announcedSchneider, $schwarz || $announcedSchwarz);
        $value['value'] += $extra * $value['base'];
        $overbid = $bid > $value['value'];
        $fulfilled = (!$announcedSchneider || $eyes >= 90) && (!$announcedSchwarz || $tricks === 10);
        $won = $eyes >= 61 && $fulfilled && !$overbid;
        $charged = $overbid ? max($value['value'], intdiv($bid + $value['base'] - 1, $value['base']) * $value['base']) : $value['value'];
        return [
            'won' => $won, 'eyes' => $eyes, 'opponentEyes' => 120 - $eyes,
            'schneider' => $schneider || $schwarz, 'schwarz' => $schwarz,
            'overbid' => $overbid, 'announcement' => $announcement, 'fulfilled' => $fulfilled, 'gameValue' => $value['value'],
            'chargedValue' => $charged, 'score' => $won ? $charged : -2 * $charged,
        ];
    }
}
