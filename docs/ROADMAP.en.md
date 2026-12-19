# Roadmap

[Deutsch](ROADMAP.md) · **English**

## Status on 19 December 2026

- Version 0.9.9.3 adds the announcements pending since 0.9.4, exposed hands and Null bid checks. XAMPP passed all 15 modules and the user checked both menus. Both [IONOS database tests](DEVELOPMENT_HISTORY.en.md#ionos-database-tests-on-19-december-2026) passed. The IONOS test site now displays [version 0.9.9.3](DEVELOPMENT_HISTORY.en.md#version-check-on-the-ionos-test-site-on-19-december-2026). The user documented [one game through scoring](DEVELOPMENT_HISTORY.en.md#scoring-on-ionos-on-19-december-2026). The IONOS screenshot shows [15 of 22 Hand contracts](DEVELOPMENT_HISTORY.en.md#hand-menu-on-ionos-on-19-december-2026). The remaining 7 entries and the menu after picking up the skat still need a visual check. Null games still run through all ten tricks.
- Version 0.9.9.4 is planned to run training series of 100, 1,000 or 10,000 games without animation and track Elo, results and elapsed time. Evolutionary optimisation will follow later.

## Original plan and intermediate milestones

Preliminary plan as of 16 December 2026.

Completed work included the bot demo, rules engine, Python comparison, experimental MC32 reference and benchmark infrastructure.

The original plan assigned 0.9.0 to human play against two bots with hidden cards, 0.9.1 to interactive bidding, 0.9.2 to pickup and discards, 0.9.3 to declarations, 0.9.4 to card selection, 0.9.5 to bot turns, 0.9.6 to scoring, 0.9.7 to strategic AI, 0.9.8 to Monte Carlo, 0.9.9 to system tests and 1.0.0 to the first fully playable release. Version numbers were provisional.

Parallel research plans included independent validation of Memory MC, stronger opponents, deal selection through bidding, adaptive and evolutionary methods and new hardware benchmarks.

Version 0.9.0 was implemented and awaited acceptance. Interactive bidding was next.

Version 0.9.1 had its core functionality. Browser acceptance, speech and moving speech bubbles remained open.

## 0.9.2 – Bidding controls

The human seat shows the bid prompt and buttons. Each bot’s latest bid appears at its seat. A screenshot of 0.9.1 showed a human bidding action. Full acceptance was pending. Version 0.9.2 was an extra interface release and deferred picking up the skat to the next version. Browser checks and speech remained open.

## 0.9.3 – Picking up the skat and discarding

Humans can play Hand or pick up the skat. After pickup, the server validates and stores two distinct discards from 12 cards. Bots use the existing evaluation and discard heuristics with a Hand option. The session tracks `choice`, `discard` and `announce`. Contract selection was scheduled for 0.9.4. Bot actions initially had no animation. Browser and system checks were pending.

## 0.9.4 – Contract selection

Back and Declare controls lead to a separate choice of six basic contracts. The server validates and saves the choice. Bid checks, additional announcements, the start of play and browser acceptance were pending.

## 0.9.5 – Interactive card play

Humans and bots use `SkatGame`. The server replays moves and checks CSRF tokens, game IDs, revisions and legal cards. Bots initially play randomly. The display tracks tricks and card points over ten tricks. Early termination of Null, scoring, browser checks and system acceptance were pending.

## 0.9.7.0 – End of game (17 December 2026)

After ten tricks or a passed-in deal, human mode opens a results dialog. It uses the existing `SkatSettlement` calculation and shows matadors, base value, multiplier, overbidding, Schneider, Schwarz, card points including the skat, trick history and score. A new round rotates the dealer and redeals. Ending play freezes the completed game in the session. Players can reopen results or close the dialog to review moves. Cumulative series scoring, early termination of Null and a fresh formal review of scoring rules were outside this release. Browser and system checks pending.

## 0.9.8.0 – Database foundation (17 December 2026)

The local target was MariaDB 11.8.10 at `127.0.0.1:3307` with PHP 8.3.37. The SQL schema covers strategies, players, bot ratings, game records with JSON logs and Elo history. Three random bots start at 1000 Elo. Reinstallation should preserve ratings. PDO reads private settings outside the web root. A separate read-only CLI test uses two logical queries out of 20 per connection object. There is no global rate limiter. IONOS limits were unknown. Game integration, live Elo, training storage and further tables were planned. SQL import and local acceptance were pending. Synchronisation uses GitHub Desktop.
