<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    31.12.2026
 * Letzte Bearbeitung:  31.12.2026
 * Version:             0.9.9.124
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */

declare(strict_types=1);

// Gemeinsame Vorgaben. Jeder Bot kann die Entscheidungen einzeln überschreiben.
abstract class SkatBotPlayer
{
    public static function evaluate(array $hand, bool $previous = false): array
    {
        return SkatBidding::evaluate($hand, $previous);
    }

    public static function discard(array $deal, int $seat, string $mode, bool $previous = false): array
    {
        return SkatDiscard::apply($deal, $seat, $mode, $previous);
    }

    public static function announcement(array $rating, array $hand): string
    {
        return SkatBidding::announcement($rating, $hand);
    }

    public static function playCard(
        SkatGame $game, string $mode, ?int $solo, string $announcement, ?string $strategy = null
    ): string {
        return SkatBot::playCard($game, $mode, $solo, $announcement, $strategy ?? static::TACTIC);
    }
}
