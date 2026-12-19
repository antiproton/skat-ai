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
require_once __DIR__ . '/game_value.php';
require_once __DIR__ . '/contract.php';

final class SkatSettlement
{
    public static function calculate(array $cards, string $mode, int $bid, int $eyes, int $tricks, bool $hand = false, string $announcement = 'none'): array
    {
        if ($eyes < 0 || $eyes > 120 || $tricks < 0 || $tricks > 10 || $bid < 18 || count($cards) !== 12) {
            throw new InvalidArgumentException('Ungültige Abrechnungsdaten');
        }
        if (!in_array($announcement, SkatContract::announcements($mode, $hand), true)) {
            throw new InvalidArgumentException('Unzulässige Spielansage');
        }
        if ($mode === 'null') {
            $nullValue = SkatContract::nullValue($hand, $announcement);
            $overbid = $bid > $nullValue;
            $won = $tricks === 0 && !$overbid;
            return ['won' => $won, 'eyes' => $eyes, 'opponentEyes' => 120 - $eyes,
                'schneider' => false, 'schwarz' => false, 'overbid' => $overbid,
                'announcement' => $announcement, 'fulfilled' => $tricks === 0,
                'gameValue' => $nullValue, 'chargedValue' => $nullValue, 'score' => $won ? $nullValue : -2 * $nullValue];
        }
        $schwarz = $tricks === 0 || $tricks === 10;
        $schneider = $eyes <= 30 || $eyes >= 90;
        $value = self::details($cards, $mode, $hand, $announcement, $schneider, $schwarz);
        $overbid = $bid > $value['value'];
        $fulfilled = match ($announcement) {
            'schneider' => $eyes >= 90,
            'schwarz', 'ouvert' => $tricks === 10,
            default => true,
        };
        $won = $eyes >= 61 && $fulfilled && !$overbid;
        $charged = $overbid ? max($value['value'], intdiv($bid + $value['base'] - 1, $value['base']) * $value['base']) : $value['value'];
        return [
            'won' => $won, 'eyes' => $eyes, 'opponentEyes' => 120 - $eyes,
            'schneider' => $schneider || $schwarz, 'schwarz' => $schwarz,
            'overbid' => $overbid, 'announcement' => $announcement, 'fulfilled' => $fulfilled, 'details' => $value, 'gameValue' => $value['value'],
            'chargedValue' => $charged, 'score' => $won ? $charged : -2 * $charged,
        ];
    }

    // Die angesagten Stufen zählen auch bei Nichterfüllung. Erreichte Stufen nur einmal zählen.
    public static function details(array $cards, string $mode, bool $hand, string $announcement,
        bool $schneider = false, bool $schwarz = false): array
    {
        if (!in_array($announcement, SkatContract::announcements($mode, $hand), true)) {
            throw new InvalidArgumentException('Unzulässige Spielansage');
        }
        if ($mode === 'null') {
            return ['value' => SkatContract::nullValue($hand, $announcement)];
        }
        $extra = match ($announcement) {
            'schneider' => 1,
            'schwarz' => 2,
            'ouvert' => 3,
            default => 0,
        };
        $value = SkatGameValue::calculate($cards, $mode, $hand,
            $schneider || $extra >= 1, $schwarz || $extra >= 2);
        $value['factor'] += $extra;
        $value['value'] = $value['factor'] * $value['base'];
        return $value;
    }
}
