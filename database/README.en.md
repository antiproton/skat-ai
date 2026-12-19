# Database setup and game storage

[Deutsch](README.md) · **English**

For **0.9.9.3** follow the [main installation guide](../README.en.md#installation) and use the dynamic Elo privileges introduced in 0.9.9.0. The sections below trace the changes by release.

## Initial setup from 0.9.8.0

Local MariaDB 11.8.10 runs at `127.0.0.1:3307`. These installation steps originated in 0.9.8.0. Later sections cover integration with the game.

1. Sign in with an administrative MariaDB account on port 3307. Create a database called `skat_ai` using utf8mb4 and a separate user `skat_ai` for 127.0.0.1 with a dedicated password. Use the administrator for schema installation and initially grant the application only SELECT on `skat_ai.*`.
2. Import `database/schema.sql` into the selected database once. Reinstallation should preserve existing Elo ratings.
3. Copy `database/settings.example.php` to `C:\xampp\skat-private\settings.local.php` outside htdocs. Enter the local username and password there. Alternatively set `SKAT_DB_CONFIG` to an absolute path. Keep credentials out of commits.
4. Run the following in PowerShell.

   ```powershell
   Set-Location C:\xampp\htdocs\skat-ai
   & C:\xampp\php83\php.exe database\check.php
   ```

   Expect JSON with three bots, each starting at 1000 Elo and zero games on a fresh installation. The check uses two logical SQL queries.

Each `SkatDatabase` instance has a local budget of 20 logical queries including failed attempts. This excludes separate network protocol commands such as Prepare and Execute, connection setup and other processes. It cannot enforce server-wide limits. Check IONOS plan limits before production use. Training writes, per-move writes and live Elo were absent in this initial version. This read-only check runs separately from the general test centre.

## 0.9.8.1 – Elo display (17 December 2026)

The user’s screenshot confirmed local acceptance of 0.9.8.0 with MariaDB 11.8.10 on port 3307, maintenance mode 0, three bots at 1000 Elo with zero games, CLI `ok=true` and two logical queries out of 20. The local `skat_ai` user has database-specific grants. Configuration stays outside `htdocs`. Both modes now display ratings using one combined SELECT per game and mode. The PHP session stores a snapshot across moves and reloads. If the connection fails, the game remains available and shows “Elo –”. Rating updates and storage were still pending, as were browser acceptance for 0.9.8.1, global query and connection limits and IONOS plan limits.

## 0.9.8.2 – Game storage (18 December 2026)

A user screenshot confirmed 1000 Elo for each bot in 0.9.8.1. In the existing `games` table, `mode` identifies bot or human play. The JSON field `contract.mode` identifies the contract. `declarer` is a zero-based seat index and `score` is the declarer’s game score. Passed-in deals and manual simulations without bidding have SQL NULL scores and no Elo updates. The server completes bot simulations on creation and stores them independently of playback. Human games are finalised by ending play or starting a new game after completion or passing in. Until then players can undo without writing data. Storage uses the downloadable JSON format. On failure, human mode retains the state and offers a retry or explicit continuation without saving.

A stable primary key and `INSERT ... ON DUPLICATE KEY UPDATE id=id` prevent duplicate records and overwrites. Session state suppresses repeat access on reload. A successful archive uses one logical write in addition to the initial Elo SELECT. Moves require no SQL. Explicit retries after errors count as extra requests.

The schema is unchanged. Storage requires INSERT and UPDATE on `games`. Writes default to local Windows loopback only. Enable `enable_game_writes=true` in the private IONOS configuration only after checking global limits. There is no global rate limiter. The new storage test uses a simulated writer. Static checks covered PHP tokens and brackets. PHP and MariaDB were unavailable in the assistant environment at that stage, so runtime, browser and SQL checks under XAMPP were pending.

### Local acceptance

1. In GitHub Desktop select Fetch origin and Pull origin.
2. Check storage logic without real writes at [local tests](http://localhost/skat-ai/tests/) or use PowerShell in the project directory.
   `& C:\xampp\php83\php.exe tests\game_storage_test.php`
3. Open `skat_ai.games` in phpMyAdmin. Start a new bot game. Exactly one new row should appear. Reload the same page and verify that no additional row appears for that game.
4. Finish a human game or let all players pass. No row should appear before confirmation. End the game and check for exactly one additional row. Compare the log and `gameId` with the JSON download. Reloading must leave the count unchanged.
5. In 0.9.8.2, Elo stays at 1000 and `elo_history` stays unchanged. No reinstallation or SQL reimport is needed.

## 0.9.9.0 – Dynamic bot Elo (18 December 2026)

The existing schema and values are retained. The game additionally needs SELECT and INSERT on `elo_history` and UPDATE on `bot_ratings`. Local and IONOS defaults stay unchanged.

A new rated bot game uses four logical SQL statements plus transaction control. This includes the previously separate Elo SELECT. Animated moves require no SQL. Check the global IONOS limit separately from the per-connection budget.

### Testing under XAMPP

Run these commands in PowerShell from the project directory.

```powershell
& C:\xampp\php83\php.exe tests\elo_test.php
& C:\xampp\php83\php.exe database\check_elo.php
```

The second test uses connection-local temporary InnoDB tables, needs CREATE TEMPORARY TABLES and runs 17 logical SQL statements. It checks duplicate protection, statistics and rollback. Next, start an automatic bot game with a declarer. In phpMyAdmin verify three `elo_history` rows for this `games.id`. F5 must leave game counts and history unchanged. Starting at 1000 each, a declarer win gives 1016, 992 and 992. A loss gives 984, 1008 and 1008, with the declarer first in both cases. Storage uses four decimal places. The display rounds to integers.

## 0.9.9.1 – IONOS system test (18 December 2026)

For the separate IONOS test installation, follow the [guide](../docs/IONOS_TEST.en.md). The template `settings.ionos-test.example.php` disables web tests and persistent writes by default.
