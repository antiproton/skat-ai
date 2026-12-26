# Architecture

[Deutsch](ARCHITECTURE.md) · **English**

**0.9.9.15** Removed MySQL integration. PHP stores sessions, games and bot ratings under `data/`. [File storage](../storage/README.en.md). Earlier versions follow.

Conceptual overview as of 16 December 2026.

PHP handles cards, rules, game state, bidding, evaluation, discarding, scoring and bot simulation. JavaScript replays precomputed bot games and handles display, controls, speech and the local log. The PHP session holds the game. The browser stores playback progress. Players can choose German or English. Python provides an independent rules engine, comparisons, experimental strategies and parallel benchmarks. MySQL was planned for persistent storage.

Bot observation can reveal all cards. Playing against bots requires server-side state and validation, filtered responses, CSRF protection and resume support. Hidden cards must stay off the client. The Python AI was separate from web play. Full rule compliance and security had yet to be verified.

**0.9.0** — `human.php` renders only the player’s cards and generic card backs. Human mode receives no bot frames. Its separate `human_deal` session data supports CSRF-protected redeals. Interactive state transitions were still pending.

**0.9.1** — The PHP session stores bidding state and bot limits. Bid actions check CSRF and the log revision. The existing bid table is reused. Full rule validation remained open.

## 0.9.3 – Picking up the skat and discarding

Humans can play Hand or pick up the skat. After pickup, the server validates and stores two distinct discards from 12 cards. Bots use the existing evaluation and discard heuristics with a Hand option. The session tracks `choice`, `discard` and `announce`. Contract selection was scheduled for 0.9.4. Bot actions initially had no animation. Browser and system checks were pending.

## 0.9.5 – Interactive card play

Humans and bots use `SkatGame`. The server replays moves and checks CSRF tokens, game IDs, revisions and legal cards. Bots initially play randomly. The display tracks tricks and card points over ten tricks. Early termination of Null, scoring, browser checks and system acceptance were pending.

## 0.9.6.0 – Asynchronous human mode

Fetch sends a POST with `X-Skat-Async` and receives server-rendered HTML inside JSON. The browser replaces the main area without navigating. External `human.js` initialises controls, manages timers and prevents concurrent POSTs. Errors trigger a GET reload without repeating the POST. Fine-grained DOM updates and a state-only API were still absent. Browser and system checks pending.

## 0.9.7.7 – JSON game log

In human mode the game log now includes bidding, moves and a JSON download also available in the results dialog. Version 1 of `web-skat-ai/human-game-protocol` records a stable random game ID, program version, UTC export time, seats, contract, tricks, points and score. Only after completion does the export include full deals, skat, bot bid limits and legal cards per move from replay. During play it contains public history and the human hand. The original deal is saved before pickup and is null for older games that cannot be reconstructed reliably. The export excludes session tokens, credentials and discarded branches of play. Browser and system checks pending.

## 0.9.8.0 – Database foundation (17 December 2026)

The local target was MariaDB 11.8.10 at `127.0.0.1:3307` with PHP 8.3.37. The SQL schema covers strategies, players, bot ratings, game records with JSON logs and Elo history. Three random bots start at 1000 Elo. Reinstallation should preserve ratings. PDO reads private settings outside the web root. A separate read-only CLI test uses two logical queries out of 20 per connection object. There is no global rate limiter. IONOS limits were unknown. Game integration, live Elo, training storage and further tables were planned. SQL import and local acceptance were pending. Synchronisation uses GitHub Desktop.

## 0.9.8.1 – Elo display (17 December 2026)

The user’s screenshot confirmed local acceptance of 0.9.8.0 with MariaDB 11.8.10 on port 3307, maintenance mode 0, three bots at 1000 Elo with zero games, CLI `ok=true` and two logical queries out of 20. The local `skat_ai` user has database-specific grants. Configuration stays outside `htdocs`. Both modes now display ratings using one combined SELECT per game and mode. The PHP session stores a snapshot across moves and reloads. If the connection fails, the game remains available and shows “Elo –”. Rating updates and storage were still pending, as were browser acceptance for 0.9.8.1, global query and connection limits and IONOS plan limits.

## 0.9.8.2 – Game storage (18 December 2026)

A user screenshot confirmed 1000 Elo for each bot in 0.9.8.1. In the existing `games` table, `mode` identifies bot or human play. The JSON field `contract.mode` identifies the contract. `declarer` is a zero-based seat index and `score` is the declarer’s game score. Passed-in deals and manual simulations without bidding have SQL NULL scores and no Elo updates. The server completes bot simulations on creation and stores them independently of playback. Human games are finalised by ending play or starting a new game after completion or passing in. Until then players can undo without writing data. Storage uses the downloadable JSON format. On failure, human mode retains the state and offers a retry or explicit continuation without saving.

A stable primary key and `INSERT ... ON DUPLICATE KEY UPDATE id=id` prevent duplicate records and overwrites. Session state suppresses repeat access on reload. A successful archive uses one logical write in addition to the initial Elo SELECT. Moves require no SQL. Explicit retries after errors count as extra requests.

The schema is unchanged. Storage requires INSERT and UPDATE on `games`. Writes default to local Windows loopback only. Enable `enable_game_writes=true` in the private IONOS configuration only after checking global limits. There is no global rate limiter. The new storage test uses a simulated writer. Static checks covered PHP tokens and brackets. PHP and MariaDB were unavailable in the assistant environment at that stage, so runtime, browser and SQL checks under XAMPP were pending.

## 0.9.9.0 – Dynamic bot Elo (18 December 2026)

`engine/elo.php` uses an Elo scale of 400 to estimate the declarer’s chance of winning against the defenders’ arithmetic mean. Each defender receives half the opposite change. The half amount is rounded to four decimal places before doubling. Ratings reflect relative results influenced by the deal, fixed seats and assigned roles. The model has yet to be calibrated empirically for these roles.

The server simulation counts when saved even if playback stops. For a new `games` key, one InnoDB transaction locks and reads all three ratings, performs a combined INSERT into `elo_history` and updates all three statistics in one UPDATE. Errors trigger rollback. Unchanged duplicates only retrieve historical ratings. This relies on PDO’s default behaviour without `MYSQL_ATTR_FOUND_ROWS`. The session retains before and after values for playback.

## 0.9.9.1 – IONOS system test (18 December 2026)

The `skat-ai-test` directory selects separate settings without falling back to `SKAT_DB_CONFIG`. In this version `ionos/index.php` requires HTTPS, `REMOTE_USER` and explicit permission. Only a POST with a session token starts a test. CLI and web share the temporary Elo check.

## 0.9.9.2 – IONOS authentication (18 December 2026)

The test page still requires HTTPS and permission in private settings. Authentication can arrive in `REMOTE_USER` or `REDIRECT_REMOTE_USER`. Empty values and HTTP headers alone are insufficient.

## 0.9.9.3 – Announcements and visibility (19 December 2026)

`SkatContract` supplies valid combinations and Null values. The form submits the contract type and optional announcement. The session supplies Hand status and the bid. Trick rules for all six types remain unchanged. `SkatSettlement::details()` returns the multiplier and value. `contract.announcement` holds `none`, `schneider`, `schwarz` or `ouvert`. Older sessions default to `none` when the field is absent.

In human mode, replay determines the remaining exposed cards. During an ouvert game, JSON adds `openHand` with the seat and cards. The skat and hidden opponents’ cards stay private until the end. Bot observation continues to show every hand. The existing JSON column is sufficient.

## 0.9.9.4 (19 December 2026)

`engine/training.php` uses SkatBot and SkatElo with rotating dealers. Each POST runs up to 50 deals. Session locking, a CSRF token and a revision protect progress. No SQL queries.

## 0.9.9.5 (19 December 2026)

`engine/comparison.php` shares bidding, contract, deal and random draws per seat and trick. Only the test seat changes its card play. Every nine pairs cover all seat and dealer combinations.

## 0.9.9.7 (19 December 2026)

`engine/tactics.php` receives legal cards, game type, seat, declarer and public tricks. On lead the bot infers missing suits and outstanding high cards from the current history. Undo and redo need no separate memory. The strategy reads neither hidden hands nor the skat.

`botPlayStrategy` records `tactics-v2` for new ordinary games. Special announcements retain `announcement-v1` and simulations without a declarer retain `random-legal`. Games already declared keep their previous strategy. The database and existing Elo ratings are preserved.

## 0.9.9.8 (19 December 2026)

New regular games use `tactics-v3`. In suit games, defenders evaluate leads, responses to partner leads and trumping in third seat. Reaching 60 points takes priority. Other decisions use `tactics-v2`. Both strategies derive card memory from the current play history. Games in progress retain their strategy ID.

## 0.9.9.10 (20 December 2026)

New ordinary games use `tactics-v4`. When leading, the declarer counts trumps in hand. In middlehand, the bot checks whether the suit has been led before and rearhand could still ruff. It uses only legal cards and public tricks. Other decisions follow `tactics-v3`. Games in progress keep their strategy.

## 0.9.9.11 (20 December 2026)

Bidding uses only the ten cards in hand. With the jack of clubs, the skat can only maintain or extend the run of matadors. Without it, only one is guaranteed. `engine/bidding.php` calculates the limit directly. The bidding comparison in `engine/comparison.php` runs two auctions with the same dealer and cards. Passed-out rounds count towards the target. JSON includes `bidding` with results for A and B, without Elo.

## 0.9.9.12 (20 December 2026)

`SkatTacticsV5` uses only legal cards, the current trick and public trick history. `SkatDefenceComparison` plays each eligible deal twice with the same auction and skat. Both defenders switch together. The declarer and the existing comparisons keep their prior tactics. JSON stores team wins, total card points and paired results under `defence`. `passed` counts passed-out deals and `defence.skipped` counts other excluded deals.

## 0.9.9.13 (20 December 2026)

`SkatDiscard` chooses using only the declarer’s twelve cards. `SkatDiscardComparison` uses the same auction and original deal for A and B. Only suit games with skat pickup count, including identical choices. All bots use Tactics 5. JSON stores differing choices (`changed`), wins, total card points including the skat (`eyes`), discarded card points (`skatEyes`) and game scores (`score`) under `discard`.

## 0.9.9.14 (20 December 2026)

`game_view.php` renders the existing settlement in both modes. `game.js` opens the dialog after the final trick or when all players pass. The JSON download checks the game ID and uses `skatBotProtocol` without another database query.

## 0.9.9.16 (26 December 2026)

PHP checks session, table, revision and turn under a file lock. Browsers poll for updates and receive only their own view. Ouvert exposes the declarer’s cards. Up to 80 tables, no database.
