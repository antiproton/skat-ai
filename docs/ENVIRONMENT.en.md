# Development environment

[Deutsch](ENVIRONMENT.md) · **English**

**0.9.9.15** Removed MySQL integration. PHP stores sessions, games and bot ratings under `data/`. [File storage](../storage/README.en.md). Earlier versions follow.

Initial snapshot on 16 December 2026.

Windows/XAMPP with a local repository at `C:\xampp\htdocs\skat-ai`, GitHub Desktop (Fetch origin / Pull origin), PHP and JavaScript. The reported local Python version was 3.13.17. Earlier benchmarks used six logical processors. IONOS managed hosting runs the [live demo](https://netreal.de/skat-ai/). Python 3.13.5 was reported there. Keep credentials out of documentation.

A new Acer Nitro V 17 AI was expected with Ryzen 5 240, 64 GB RAM and RTX 5050. SSD capacity, delivery and setup were unconfirmed at the time. Plans covered Windows, drivers, XAMPP, a Python virtual environment, GitHub Desktop, VS Code and reproducible hardware benchmarks.

## 0.9.8.0 – Database foundation (17 December 2026)

The local target was MariaDB 11.8.10 at `127.0.0.1:3307` with PHP 8.3.37. The SQL schema covers strategies, players, bot ratings, game records with JSON logs and Elo history. Three random bots start at 1000 Elo. Reinstallation should preserve ratings. PDO reads private settings outside the web root. A separate read-only CLI test uses two logical queries out of 20 per connection object. There is no global rate limiter. IONOS limits were unknown. Game integration, live Elo, training storage and further tables were planned. SQL import and local acceptance were pending. Synchronisation uses GitHub Desktop.

## 0.9.8.1 – Elo display (17 December 2026)

The user’s screenshot confirmed local acceptance of 0.9.8.0 with MariaDB 11.8.10 on port 3307, maintenance mode 0, three bots at 1000 Elo with zero games, CLI `ok=true` and two logical queries out of 20. The local `skat_ai` user has database-specific grants. Configuration stays outside `htdocs`. Both modes now display ratings using one combined SELECT per game and mode. The PHP session stores a snapshot across moves and reloads. If the connection fails, the game remains available and shows “Elo –”. Rating updates and storage were still pending, as were browser acceptance for 0.9.8.1, global query and connection limits and IONOS plan limits.

## 0.9.8.2 – Game storage (18 December 2026)

A user screenshot confirmed 1000 Elo for each bot in 0.9.8.1. In the existing `games` table, `mode` identifies bot or human play. The JSON field `contract.mode` identifies the contract. `declarer` is a zero-based seat index and `score` is the declarer’s game score. Passed-in deals and manual simulations without bidding have SQL NULL scores and no Elo updates. The server completes bot simulations on creation and stores them independently of playback. Human games are finalised by ending play or starting a new game after completion or passing in. Until then players can undo without writing data. Storage uses the downloadable JSON format. On failure, human mode retains the state and offers a retry or explicit continuation without saving.

A stable primary key and `INSERT ... ON DUPLICATE KEY UPDATE id=id` prevent duplicate records and overwrites. Session state suppresses repeat access on reload. A successful archive uses one logical write in addition to the initial Elo SELECT. Moves require no SQL. Explicit retries after errors count as extra requests.

The schema is unchanged. Storage requires INSERT and UPDATE on `games`. Writes default to local Windows loopback only. Enable `enable_game_writes=true` in the private IONOS configuration only after checking global limits. There is no global rate limiter. The new storage test uses a simulated writer. Static checks covered PHP tokens and brackets. PHP and MariaDB were unavailable in the assistant environment at that stage, so runtime, browser and SQL checks under XAMPP were pending.

## 0.9.9.1 – IONOS system test (18 December 2026)

The planned test folder was `skat-ai-test` with private `settings.ionos-test.php`. See the [guide](IONOS_TEST.en.md). IONOS forwarding of `REMOTE_USER` and the `CREATE TEMPORARY TABLES` privilege had yet to be confirmed.

## 0.9.9.2 – IONOS authentication (18 December 2026)

User diagnostics on IONOS showed web PHP 8.3.38 with HTTPS, no `REMOTE_USER`, a populated `REDIRECT_REMOTE_USER` and tests enabled. The CLI connected to MariaDB 11.8.10. Temporary tables were still untested on IONOS.

### Web acceptance update (18 December 2026)

Results provided by the user confirmed PHP 8.3.38 with PDO MySQL, MariaDB 11.8.10 with JSON, five InnoDB tables and successful use of temporary tables on IONOS. See [web acceptance results](DEVELOPMENT_HISTORY.en.md#ionos-web-acceptance-18-december-2026).

## 0.9.9.3 – Test environment (19 December 2026)

The isolated Linux test used PHP 8.4.28, Python 3.13.5 and Chromium Headless Shell. XAMPP and IONOS with PHP 8.3 remain the targets. The update needs no new packages, private settings or tables. Include the new file `engine/contract.php` in the upload.

## 0.9.9.4 (19 December 2026)

Training runs on Windows via localhost or in the protected IONOS test directory with `enable_ionos_tests`. No new dependencies.
