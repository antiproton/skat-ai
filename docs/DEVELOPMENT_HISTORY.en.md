# Development history

[Deutsch](DEVELOPMENT_HISTORY.md) · **English**

Web Skat AI — ChatGPT / Dr. R. Urban. Initial overview as of 16 December 2026.

The project investigates autonomous programming under human supervision, adaptive Skat AI and reproducible research. [Live demo](https://netreal.de/skat-ai/).

## Timeline

- **0.1** Card model, dealing, SVG cards and basic graphics.
- **0.2** Rules engine, tricks, three bots, game overview and log.
- **0.3** Source conventions, layout, sliders and controls.
- **0.4** Bidding, hand evaluation, seat indicators, session persistence and visual changes.
- **0.5** Discarding, matadors and game value.
- **0.6** Scoring, speech and integration tests.
- **0.7** Independent Python engine, PHP/Python comparisons, parallel benchmarks and interface refinements. Version 0.7.15 added German and English.
- **0.8** Heuristics, card memory, probabilities, Monte Carlo, parallel execution and experimental variants. Version 0.8.8 added selective benchmarks and exports.
- **0.9** At the time of this overview, play against two bots was still planned.

## Sources and limitations

This reconstruction draws on project conversations and available commit metadata. Some early decisions and test records remain incomplete. See the [commit history](CHANGELOG.en.md), [research log](RESEARCH_LOG.en.md) and [benchmarks](BENCHMARK_HISTORY.en.md).

## 0.9.0 – 16 December 2026

Human mode now has a server-side deal and its own session state. It hides opponents’ cards and the skat, and offers language selection and a card size slider. The bot game remains separate. Bidding, card play and local acceptance were pending.

On 16 December 2026 the user reported that everything worked in 0.9.0. This confirmed browser functionality. There is no record of a separate security review.

## 0.9.1 – Interactive bidding

The server tracks bidding states, bot limits, dealer rotation, human actions and the bid log. Bots act after one second via POST and redirect. Speech, moving speech bubbles and acceptance testing were pending.

## 0.9.2 – Bidding controls

The human seat shows the bid prompt and buttons. Each bot’s latest bid appears at its seat. A screenshot of 0.9.1 showed a human bidding action. Full acceptance was pending. Version 0.9.2 was an extra interface release and deferred picking up the skat to the next version. Browser checks and speech remained open.

## 0.9.3 – Picking up the skat and discarding

Humans can play Hand or pick up the skat. After pickup, the server validates and stores two distinct discards from 12 cards. Bots use the existing evaluation and discard heuristics with a Hand option. The session tracks `choice`, `discard` and `announce`. Contract selection was scheduled for 0.9.4. Bot actions initially had no animation. Browser and system checks were pending.

## 0.9.3.1 – Readable discards

A browser screenshot showed cropped cards during discarding. A grid now shows upright cards sorted by suit and rank without overlap, in six columns on narrow screens. Browser check pending.

## 0.9.3.2 – Automatic discarding

Selecting the second card triggers server validation and discarding. A counter replaces the confirmation button. A screenshot of the previous version confirmed highlighting and the counter. Browser verification of automatic discarding was pending.

## 0.9.3.3 – Prompt to declare

After discarding or choosing Hand, the human seat prompts the player to declare. Contract selection was a separate upcoming change. Browser check pending.

## 0.9.3.4 – Back

Before declaring, players can return to their 12 cards or, for Hand, to the pickup decision. Browser check pending.

## 0.9.4 – Contract selection

Back and Declare controls lead to a separate choice of six basic contracts. The server validates and saves the choice. Bid checks, additional announcements, the start of play and browser acceptance were pending.

## 0.9.4.1 – Sorting the hand

The hand stays sorted throughout human play. Selecting a contract reorders trumps and ranks without reloading. Null uses its own ranking. Browser check pending.

## 0.9.4.2 – Direct return

Back from contract selection skips the intermediate prompt and returns to discarding or the pickup decision for Hand. Browser check pending.

## 0.9.4.3 – Contract selection without Back

At the user’s request, only the contract selection screen lost its Back action, including the server route. The previous screen retains Back and Declare. This superseded 0.9.4.2. Browser check pending.

## 0.9.4.4 – Speech

Browser speech covers ongoing bidding and the human declaration in German and English. A sound switch and a bounded wait precede bot actions. Autoplay and voices depend on the system. The bot declaration and final bid still needed speech. A screenshot confirmed a human Clubs declaration and sorting in the previous version. Browser check pending.

## 0.9.4.5 – Discard position

Small face-down discards appear at the human or bot declarer’s seat after discarding. In Hand games the untouched skat stays in the centre. Browser check pending.

## 0.9.4.6 – Skat pile

The face-down discards overlap slightly at the declarer’s seat. Width increased from 27 to 42 pixels. Browser check pending.

## 0.9.4.7 – Angled discards

Following the user’s example, the 46-pixel cards overlap at angles of −17 and +14 degrees. Original artwork remains unchanged. Browser check pending. Trick piles were planned for the play phase.

## 0.9.5 – Interactive card play

Humans and bots use `SkatGame`. The server replays moves and checks CSRF tokens, game IDs, revisions and legal cards. Bots initially play randomly. The display tracks tricks and card points over ten tricks. Early termination of Null, scoring, browser checks and system acceptance were pending.

## 0.9.5.1 – Undo a human turn

Undo removes the last human play and subsequent bot plays. Replay restores hands, tricks, points and the next player. Repeated undo works even after the game ends. A new ID invalidates old automated requests. Random bots can play differently on replay. Browser and system checks pending.

## 0.9.5.2 – Undo a single card

At the user’s request each undo removes exactly one card, whoever played it. Replay restores the position. Bots pause until Resume or a human play. Browser check pending.

## 0.9.5.3 – Redo

A server-side last-in, first-out stack restores undone plays exactly. Both controls remain visible and are disabled when unavailable. Navigation pauses play. A fresh move clears the redo history, as does a new game. Browser and system checks pending.

## 0.9.5.4 – Trick piles and navigation

Back and Forward now have arrows. The winner gets a symbolic pile of three face-down cards and a trick count on the left. The current trick stays in the centre. Replay history keeps the pile in sync with navigation. No collection animation. Browser check pending.

## 0.9.5.5 – Arrows showing the source of each card

The user clarified that static arrows should identify the seat that played each card. The human sat below, Bot 2 at upper left and Bot 3 at upper right. Navigation stayed unchanged. Browser check pending.

## 0.9.5.6 – Compact corner piles

Small, nearly aligned piles show discards and tricks on the right of each seat. When both appear, they stack vertically. Browser check pending.

## 0.9.5.7 – Human seat piles

The human player’s piles moved to the lower right. Bot piles stayed in place. Browser check pending.

## 0.9.5.8 – Longer arrows

Arrows grew 45% along their axes. Colours and the rest of the interface stayed unchanged. Browser check pending.

## 0.9.5.9 – Showing the complete trick

The view no longer overwrites the last completed trick. All three cards remain until the next play. A bot follows after 2.5 seconds. The pile already counts the completed trick. Browser check pending.

## 0.9.5.10 – Highlighting the trick winner

The trick winner message uses bold dark text on gold. Other messages are unchanged. Browser check pending.

## 0.9.5.11 – Last trick

Tricks won by the human disappear immediately from the centre. The Last trick dialog shows the three cards, players, winner and points from the active replay. Bots wait while it is open. Browser check pending.

## 0.9.6.0 – Asynchronous human mode

Fetch sends a POST with `X-Skat-Async` and receives server-rendered HTML inside JSON. The browser replaces the main area without navigating. External `human.js` initialises controls, manages timers and prevents concurrent POSTs. Errors trigger a GET reload without repeating the POST. Fine-grained DOM updates and a state-only API were still absent. Browser and system checks pending.

## 0.9.6.1 – AJAX fix

Local testing of 0.9.6.0 reported a connection error. A field named `action` can mask `form.action` and send Fetch to the wrong URL. The fix uses `getAttribute`, checks the JSON content type and displays specific errors. Browser network logs had yet to confirm the cause. Retest pending.

## 0.9.6.2 – Highlighting the winning bidder

After bidding, a gold seat border, bold gold name and star permanently identify the declarer in human mode. Passed-in deals have no marker. Browser check pending.

## 0.9.6.3 – Persistent contract display

The declarer’s seat and game overview retain the contract, including Hand, in German or English during navigation. Browser check pending.

## 0.9.6.4 – Larger played cards

Trick cards grew from 82 to 110 CSS pixels wide. The trick area has a minimum height of 165 pixels. Browser check pending.

## 0.9.6.5 – Parallel cards

Played cards stand upright in a row with 14-pixel gaps and no overlap or rotation. Width remains 110 pixels and arrows are unchanged. Browser check pending.

## 0.9.7.0 – End of game (17 December 2026)

After ten tricks or a passed-in deal, human mode opens a results dialog. It uses the existing `SkatSettlement` calculation and shows matadors, base value, multiplier, overbidding, Schneider, Schwarz, card points including the skat, trick history and score. A new round rotates the dealer and redeals. Ending play freezes the completed game in the session. Players can reopen results or close the dialog to review moves. Cumulative series scoring, early termination of Null and a fresh formal review of scoring rules were outside this release. Browser and system checks pending.

## 0.9.7.1 – Declarer’s star

A large gold star (32 CSS pixels) after the declarer’s name replaces the seat border and extra name emphasis. The contract and turn indicator remain. Browser check pending.

## 0.9.7.2 – Long arrows

SVG arrows run from the hand area to each visible played card in human mode. They replace short text arrows, match bot mode geometry, width and colours, and update after AJAX refreshes and resizing. Browser check pending.

## 0.9.7.3 – Visible moves

Tricks won by the human now remain visible. Bots play 1.8 seconds apart. During normal play the complete trick stays for at least 3 seconds, blocking the next human play. Human wins then clear from the centre. The final dialog waits until the last trick has been displayed. Paused navigation keeps the trick visible. Browser check pending.

## 0.9.7.4 – Combined message

One panel at the human seat shows the trick winner, contract and turn. It turns gold after a trick and resumes normal status after clearing a human win. Scoring and timing are unchanged. Browser check pending.

## 0.9.7.5 – Slight overlap

Parallel cards in human mode now overlap by 18 CSS pixels, replacing the 14-pixel gap. Size, order and dynamic arrows remain unchanged. Browser check pending.

## 0.9.7.6 – Small bot icons

Both modes show 25 CSS pixel robot heads beside the bot names. They match arrow colours, with blue for Bot 1, orange for Bot 2 and purple for Bot 3. A CSS pseudo-element persists through name updates without external artwork. The human has no bot icon. Browser check pending.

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

## 0.9.8.3 – Table after the game (18 December 2026)

A screenshot confirmed two distinct bot games stored in MariaDB under 0.9.8.2. Duplicate and human storage tests were pending. In human mode the final trick stays for three seconds. Cards and arrows clear when results open. A confirmed game immediately shows a clear centre while keeping the end status, result, last trick and log available. Rules and SQL storage stayed unchanged. JavaScript passed a simulated DOM test. Local browser check pending.

## 0.9.8.4 – Bot 2 trick pile (18 December 2026)

The human-mode trick pile for Bot 2 (`seat1`) moved from upper right to upper left at a fixed top offset regardless of discards. The skat remained on the right. Human and Bot 3 piles stayed unchanged. Static checks covered the selector and CSS cascade. Local visual check pending.

## 0.9.8.5 – Naming the two opponents (18 December 2026)

The left opponent in seat 1 is Bot 1 and the right opponent in seat 2 is Bot 2. At the left seat, skat and trick piles stack at upper left. Names now agree across the table, bidding, declarations, scoring, trick log and JSON. Elo uses `bot-1` and `bot-2`. JSON `playerCodes` maps seats to database codes. Archives remain intact and bot mode retains three bots. Tests covered speech in a simulated DOM and static PHP name mapping and CSS checks. Local visual check pending.

## 0.9.9.0 – Dynamic bot Elo (18 December 2026)

A screenshot from 0.9.8.5 confirmed one human and two bot games in `games`. Team Elo uses K = 32 and splits the defenders’ share equally. ChatGPT checked JavaScript syntax, display in a simulated DOM, PHP tokens and brackets, and 10,000 independent calculations. PHP and MariaDB runtime tests and browser acceptance were pending.

## 0.9.9.1 – IONOS system test (18 December 2026)

IONOS checks were prepared. Static checks covered PHP tokens, brackets and the order of access checks and test steps. PHP and MariaDB runtime tests, local Elo acceptance, IONOS installation and hosting limits remained open. The live demo stayed unchanged.

## 0.9.9.2 – IONOS authentication (18 December 2026)

User screenshots confirmed local tests and Elo updates after two games. The IONOS CLI read test returned three bots at 1000 Elo each. The web test returned 404 because it checked only `REMOTE_USER`. Diagnostics showed `REDIRECT_REMOTE_USER`. The fix passed static checks. PHP execution and web acceptance were pending.

### IONOS web acceptance (18 December 2026)

The protected page opened after the update to 0.9.9.2. Dr. R. Urban confirmed both results with screenshots.

| Check | Result | Duration | Logical SQL queries |
|---|---|---:|---:|
| Read test | 5 of 5 InnoDB tables, three bots at 1000 Elo each | 16 ms | 3 of 20 |
| Elo test | Elo, statistics, duplicate protection and rollback passed | 34.2 ms | 17 of 20 |

The tested login no longer produced a 404. The Elo test used temporary tables. Permanent IONOS write permissions and hosting load limits remained unverified.

The [installation guide](../README.en.md#installation) covers separate environments and [updates with FileZilla](../README.en.md#update-with-filezilla).

## Local acceptance of 0.9.9.2 on 18 December 2026

Dr. R. Urban reported that all 14 modules passed on Windows/XAMPP. After correcting the private settings, he confirmed the browser display. Reported MariaDB output showed two and then three rated games per bot. Total Elo stayed at 3000. The increase is consistent with a single rating update. The number of manual reloads was not independently confirmed.

## 0.9.9.3 – Contract announcements on 19 December 2026

A screenshot showed only six basic contracts. Scoring already supported additional announcements, but the menu lacked them and the displayed multiplier omitted them. This release connects selection, bot decisions, open hands, speech text, scoring and logs. Completing announcements took priority over training series.

**ChatGPT ran the following checks on isolated Linux** with PHP 8.4.28 and Python 3.13.5.

- All 15 full CLI modules passed. The PHP/Python comparison covered 300 games and 9,000 moves. PHP and JavaScript syntax checks covered the changed files.
- Starting from a preset bidding outcome, all 29 variants ran to completion with 30 cards each on a local PHP web server. JSON checks covered announcements, Hand status and scoring. The server returned HTTP 400 for 58 invalid combinations and Null ouvert Hand at a bid of 60.
- Chromium and Playwright checked selection after pickup and in Hand games, German and English displays, and an open bot declarer while the second bot’s hand stayed hidden. HTTP tests also checked the cards after undo and redo. The initial launch failed because the Chromium executable was missing. Chromium Headless Shell worked on the next attempt.
- SQL write logic used a simulated writer without a production database connection. Practical XAMPP/PHP 8.3 and IONOS acceptance were pending at this point. Audio playback was not checked by ear.

### Acceptance checks for 0.9.9.3 on 19 December 2026

Dr. R. Urban’s screenshots and reports

- **XAMPP** passed 15/15 modules in 6.054 s. At bid 20, all 7 pickup options were visible. The Hand menu was partially visible.
- **IONOS** initially showed 0.9.9.2, then 0.9.9.3. After 10 tricks the score was 86–34 (73 + 13 vs. 20 + 14). The displayed +18 cannot be verified without the contract and bid.
- **Pending on IONOS** are 7 of 22 Hand entries and the pickup menu.

Both IONOS database tests passed with PHP 8.3.38, PDO MySQL and MariaDB 11.8.10. The game version at test time is unknown.

| Test | Result | Time | SQL queries |
|---|---|---:|---:|
| Read | JSON, 5/5 InnoDB tables, 3 bots at 1000 Elo each | 9.5 ms | 3/20 |
| Elo | Statistics, duplicate protection and rollback in temporary tables | 32.2 ms | 17/20 |

Persistent writes and load limits remain untested.

## 0.9.9.4 (19 December 2026)

Internal Linux tests with PHP 8.4.28 passed 16/16 modules and all 29 contracts over HTTP. Chromium covered German and English, pause, reload, resume and JSON export. Stale requests were rejected.

The user’s screenshots show 63 declarer wins and 37 defending team wins in 100 games, and 6,845 and 3,155 respectively in 10,000 games. Win rates and total Elo (3000) match in both series. The full XAMPP test and IONOS checks remain pending.

## 0.9.9.5 (19 December 2026)

Internal Linux tests with PHP 8.4.28 passed 17/17 modules, 29 contracts over HTTP and 100,000 games per mode. Chromium covered pause, resume, language switching and JSON.

The user’s screenshot shows 100,000 games in 109.23 s. A won 44.30% and B won 56.99%. The full XAMPP test and IONOS checks remain pending.

## 0.9.9.6 (19 December 2026)

Internal Linux tests with PHP 8.4.28 passed 17/17 modules, 50,000 games per mode and previous series export. Larger series were rejected. XAMPP and IONOS checks are pending.

## 0.9.9.7 (19 December 2026)

Local tests on Linux with PHP 8.4.28 passed all 18 modules, 29 contract variants over HTTP and 50,000 games in each training mode. Another 1,000 fixed Grand and 1,000 fixed Null games checked gameplay. Chromium covered German and English, pause, resume and JSON export for old and new series.

A test for returning a suit had the seats in the wrong order. The checks passed with corrected test data. [Playing strength and limitations](BENCHMARK_HISTORY.en.md#0997-19-december-2026). XAMPP and IONOS remain untested.

## 0.9.9.8 (19 December 2026)

Tested on Linux with PHP 8.4.28. All 18 modules, 29 HTTP variants and 50,000 games per training mode passed. Tactics 2 matched 0.9.9.7 on 45,000 moves. Both strategies played 1,000 Grand and 1,000 Null games identically. Chromium covered German and English, pause, resume and JSON export for old and new series. [Playing strength](BENCHMARK_HISTORY.en.md#0998-19-december-2026). XAMPP and IONOS checks remain open.

User screenshot with 25,000 pairs. Tactics 2 won 42.16% and Tactics 3 won 46.59%. All 1,107 additional wins came from defence.

## 0.9.9.9 (19 December 2026)

Tested on Linux with PHP 8.4.28. All 18 modules and 20,000 games per training mode passed. After correcting the browser path in the test script, Chromium confirmed 10,000 pairs, resuming a 50,000-game series and JSON export of earlier results. XAMPP and IONOS checks remain open.

## 0.9.9.10 (20 December 2026)

Development tests on Linux with PHP 8.4.28. After completing missing trick data in one test, all 18 modules and 29 game variants over HTTP passed. Tactics 3 matched 0.9.9.9 across 45,000 moves. Both training modes ran with 20,000 and 50,000 games each. The [strategy comparison](BENCHMARK_HISTORY.en.md#09910-20-december-2026) gave identical results in training and the CLI.

Chromium covered German and English, win rates by role, pause, resume and JSON export for old and new series. XAMPP and IONOS checks are pending.

User screenshot of 25,000 pairs on 20 December 2026. Tactics 3 won 45.08% and Tactics 4 won 46.69%. The additional 403 wins were all as declarer.

## 0.9.9.11 (20 December 2026)

Development tests on Linux with PHP 8.4.28 passed 18 modules, 29 game variants over HTTP and all three training modes at 20,000 and 50,000 rounds each. The reference matched 0.9.9.10 on 7,500 hands. Both existing and new auctions were checked through the end of play. Chromium covered both languages, pause, resume and JSON export. [Results](BENCHMARK_HISTORY.en.md#09911-20-december-2026). XAMPP and IONOS checks are pending.

User screenshots on 20 December 2026 with 10,000 pairs each. In the strategy comparison, Tactics 3 won 42.37% overall and Tactics 4 won 44.11%. In the bidding comparison, points per deal rose from 1.52 to 4.00 and the declarer win rate rose from 69.10% to 81.57%.

## 0.9.9.12 (20 December 2026)

Development tests on Linux with PHP 8.4.28. One test still expected the Tactics 4 opening in new games. It now checks both tactics separately. All 18 modules and 29 game variants over HTTP passed. All four training modes ran at 20,000 and 50,000 games or rounds. The earlier comparisons remained reproducible with the same seed. [Defence comparison](BENCHMARK_HISTORY.en.md#09912-20-december-2026)

Chromium confirmed both languages, pause, resume and JSON export including earlier series. After a wrapping fix, win counts stayed on one line even at 320 pixels. XAMPP and IONOS remain untested.

User screenshot on 20 December 2026 with 10,000 pairs in the defence comparison. Tactics 4 won 1,952 games (19.52%) and Tactics 5 won 2,359 (23.59%), a gain of 407 wins.

## 0.9.9.13 (20 December 2026)

Development tests on Linux with PHP 8.4.28. A new test now checks forehand on the first turn because the game state has no dealer field. All 18 modules, 66 pair positions and 29 game variants over HTTP passed. The reference matched the original on 7,500 hands. All five training modes ran at 20,000 and 50,000 games or rounds. [Discard comparison](BENCHMARK_HISTORY.en.md#09913-20-december-2026)

Chromium confirmed both languages, pause, resume and JSON export of earlier and current series.

User screenshots on 20 December 2026. In the local discard comparison, wins rose from 7,606 to 8,141 across 10,000 pairs (+5.35 percentage points). IONOS passed the read and temporary Elo tests with 3 and 17 SQL statements respectively. The 500-pair comparison produced 365 and 401 wins. The human game finished correctly. The user requested the same results dialog for three bots.

## 0.9.9.14 (20 December 2026)

Development tests on Linux with PHP 8.4.28. All 19 modules and 29 game variants over HTTP passed. Chromium covered German and English, autoplay, single steps, passing, overbidding, JSON export, reopening results and starting a new round. The two-tab test passed after the test script switched to a shared browser context. The update was applied locally to the 0.9.9.13 package. XAMPP and IONOS checks remain open.

Public version 0.9.9.14 was subsequently checked on netreal.de. The result dialog showed ten tricks and 14 skat points. Persistent recording was disabled.

## 0.9.9.15 (25 December 2026)

Local Linux checks with PHP 8.4.28 without PDO passed 19 modules, 29 game variants over HTTP, nine bot scenarios in Chromium and a 100-game training run. The external test fixture needed the updated directory path. Apache blocked test files with HTTP 403. A total of 120 concurrent requests for 40 distinct games produced 40 rating updates. Recovery from a simulated interruption passed. XAMPP and IONOS checks are pending.

## 0.9.9.16 (26 December 2026)

Linux, PHP 8.4.28 without PDO. All 20 modules passed. Three simultaneous requests for two open seats admitted two players. Checked reload, hidden cards, invalid moves and stale requests. The first browser run required adapting the test script to the content security policy. Initially, concurrent rematch votes blocked each other with three humans. After the fix, both modes passed through the next deal in separate Chromium sessions. XAMPP, Firefox and IONOS are pending.

## 0.9.9.17 (26 December 2026)

Linux with PHP 8.4.28 and Chromium. All 20 test modules passed. Checked German and English dialogs, Cancel, Escape and widths of 320, 375, 390 and 1200 pixels. Both offers led to completed games and rematches. Firefox, XAMPP and IONOS are pending.

## 0.9.9.18 (26 December 2026)

Linux with PHP 8.4.28 and Chromium. All 20 test modules passed. Checked empty lists, new and withdrawn offers, duplicate names, switching tables, cancelling and both game types through the next deal. The dialog fits at 320 pixels. Firefox, XAMPP and IONOS are pending.

## 0.9.9.19 (26 December 2026)

Linux with PHP 8.4.28 and Chromium. All 20 test modules passed. Checked both online modes from waiting through the next deal, leaving and cancelling, the last trick and training restart. Widened the total points column and checked it again at 375 pixels. Firefox, XAMPP and IONOS are pending.

## 0.9.9.20 (26 December 2026)

Linux with PHP 8.4.28 and Chromium. All 20 test modules passed. Confirmed direct return for both variants, including a three-person table with one guest. Guests cannot withdraw the offer. Firefox, XAMPP and IONOS are pending.

## 0.9.9.21 (26 December 2026)

Linux with PHP 8.4.28 and Chromium. All 20 test modules passed. The header initially overflowed by one pixel. After the fix both game modes passed at widths of 320, 375, 1024 and 1440 pixels. Firefox, XAMPP and IONOS are pending.

## 0.9.9.22 (26 December 2026)

Linux with PHP 8.4.28 and Chromium. All 20 test modules passed. Checked both online modes with 20-character names at 320, 375 and 1440 pixels. Withdrawing an offer returns directly to the table. Firefox, XAMPP and IONOS are pending.

## 0.9.9.23 (26 December 2026)

Linux with PHP 8.4.28 and Chromium. All 20 test modules passed. The highlight initially disappeared after a turn in human mode. After the fix we checked both sidebars and the lobby with offers, joining, withdrawal and reduced motion. Firefox, XAMPP and IONOS are pending.

## 0.9.9.24 (26 December 2026)

Linux with PHP 8.4.28 and Chromium. All 20 test modules passed. Checked centering at 320 and 1440 pixels in both modes. The header and footer return when play starts or the lobby reopens. Firefox, XAMPP and IONOS are pending.

## 0.9.9.25 (26 December 2026)

Linux with PHP 8.4.28 and Chromium. All 20 test modules passed. Checked both online modes at 320 and 1440 pixels, including the table preview, game start and withdrawal. Firefox, XAMPP and IONOS are pending.

## 0.9.9.26 (26 December 2026)

Linux with PHP 8.4.28 and Chromium. All 21 test modules passed. Two and three browser profiles with simulated devices. Checked text, reload, turns, access control, cleanup, decline, consent, media capture, SDP exchange, mute and hang-up. Receiving media timed out without usable ICE candidates. Real audio and video, read-aloud, Firefox, XAMPP and IONOS remain unverified.

## 0.9.9.27 (26 December 2026)

Linux with PHP 8.4.28 and Chromium. All 21 test modules passed. Checked thresholds at 119, 120, 299 and 300 seconds. Tested countdown, chat, reload, move, lobby return and file cleanup with simulated timestamps in both online modes. Firefox, XAMPP and IONOS are pending.

## 0.9.9.28 (26 December 2026)

Linux with PHP 8.4.28 and Chromium. All 21 test modules passed. Checked chat and game layout for both table sizes at eight widths from 320 to 1440 pixels, including 899 and 900 pixels. Video tiles simulated. Real media delivery, Firefox, XAMPP and IONOS remain unverified.

## 0.9.9.29 (26 December 2026)

Linux with PHP 8.4.28 and Chromium. All 21 test modules passed. Checked the revised chat controls and seats for both table sizes at eight widths from 320 to 1440 pixels, including 899 and 900 pixels. Played the first trick with three browser profiles. Video tiles simulated. Real media delivery, Firefox, XAMPP and IONOS remain unverified.

## 0.9.9.30 (26 December 2026)

Linux with PHP 8.4.28 and Chromium. All 21 test modules passed. Checked bidding and the first trick in three browser profiles with simulated German and English speech. Two simulated bot moves, sound toggles and reloads produced no repeats. The test browser had no voices. Listening tests, Firefox, XAMPP and IONOS remain pending.

## 0.9.9.31 (26 December 2026)

Linux with PHP 8.4.28 and Chromium. All 21 test modules passed. Checked initial label and toggle state and both transitions in German and English. Firefox, XAMPP and IONOS are pending.

## 0.9.9.32 (26 December 2026)

Linux with PHP 8.4.28 and Chromium. All 21 test modules passed. Checked section order and mode switching at 320, 375, 1024 and 1440 pixels in German and English. Firefox, XAMPP and IONOS are pending.

## 0.9.9.33 (26 December 2026)

Linux with PHP 8.4.28 and Chromium. All 21 test modules passed. Checked three sessions, duplicate tabs, guests, player names, bot exclusion, table closure, simulated expiry and CSRF. Firefox, XAMPP and IONOS are pending.

## 0.9.9.34 (26 December 2026)

Linux with PHP 8.4.28 and Chromium. All 21 test modules passed. First keyboard test failed during a round change. After preserving focus and waiting for the refreshed view, checked both game modes at 320 and 1440 pixels using mouse and keyboard. Firefox, XAMPP and IONOS are pending.

## 0.9.9.35 (26 December 2026)

Linux with PHP 8.4.28 and Chromium. All 21 test modules passed. Checked first load, expanding, in-game updates and refresh in both modes at 320 and 1440 pixels. Firefox, XAMPP and IONOS are pending.

## 0.9.9.36 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed, covering all series lengths in both modes. Chromium completed a three-game series with three browser profiles and retained the final scores on reload. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.37 (27 December 2026)

Linux, PHP 8.4.28. All 21 test modules passed. Chromium with simulated devices and a mock WebRTC connection covered both table types, voice and video calls, camera selection, video across three games and device release on exit. Native WebRTC produced no ICE candidates. Real media transmission, Firefox, XAMPP and IONOS remain untested.

## 0.9.9.38 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Chromium with three players at 360, 900 and 1280 px. Verified bidding up to 20 and skat pickup. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.39 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Chromium at 360, 900 and 1680 px. Checked all three seat perspectives and turn highlighting, tested bidding through the first card played. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.40 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Chromium at 360, 900 and 1680 px. Verified declaration placement for all three seats and play through the first card. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.41 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Chromium with three players at 360–1680 px. Verified German and English Clubs labels, bid and placement through the first card played. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.42 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Chromium with three players at 360–1680 px. Verified the first lead, both following turns and the next lead by the trick winner in both languages. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.43 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Chromium with three players covered cancellation, resigning during bidding and play, zero points, next game, early series end and reload. First run rejected a stale request, rerun after sync passed. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.44 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Chromium with both table types and simulated media connections. Verified cancellation, closure, table and chat file removal, lobby and reload. Real media, Firefox, XAMPP and IONOS remain untested.

## 0.9.9.45 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Chromium with both table types and simulated media connections. Verified the combined button, cancellation, closure, lobby and regular series end. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.46 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Tested both table types in Chromium and server rejection of early moves. Initial sampling was late. Browser traces confirmed the countdown and the reload response confirmed remaining time. Checked exit, rejoin and next game. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.47 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Chromium with prepared endgames in both modes. Verified human and bot final cards, countdown, early confirmation rejection, interim and final scores and reload. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.48 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Five Chromium profiles covered both local modes, lobby, preselection, dismissal, reload, joining, withdrawal and an active online game. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.49 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Chromium with prepared endgames in both modes. Verified automatic transition, passed-out deal, reload and series end. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.50 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Chromium with prepared tricks in both online modes. Corrected card selection in the browser test and verified blocked cards, reload and delayed bot lead. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.51 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Chromium with prepared endgames in both online modes. Checked standings, passed-out deal, round change and final scores in German and English, including a 360 px viewport. Firefox, XAMPP and IONOS remain untested.

Additional three-player check. The 21 PHP test modules now include compact results at every seat in both modes. Three separate Chromium sessions played ten tricks and two passed-out games with matching scores. After correcting move selection and confirmation in the browser test, we also checked text chat, simulated voice and video connections and room closure by seat three. No real media transmission tested.

## 0.9.9.52 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Additional checks passed with custom timing, series sizes and chat limits. Four invalid configurations rejected. Chromium with local modes, three online sessions and simulated media. Firefox, real media transmission, XAMPP and IONOS remain untested.

## 0.9.9.53 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Chromium with three players at 320, 360, 768 and 1440 px. Verified position, selection of exactly two cards and transition to declaration. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.54 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Chromium with three players at 320, 360, 768 and 1440 px. Verified bidding, holding, passing and discarding. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.55 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Chromium with three players at 320, 360, 768 and 1440 px. Verified skat pickup, discarding and hand play. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.56 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Chromium with three players at 320, 360, 768 and 1440 px. Verified declaration after discarding and in hand play with Schneider announced. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.57 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Chromium with prepared tricks in both online modes. Verified clearing, reload and the next bot lead. The pause expired during reload in the parallel run. The separate bot test passed. Firefox, XAMPP and IONOS remain untested.

Additional check with three separate Chromium sessions. Played ten tricks, verified clearing after the pause and on reload, then passed out two deals. All 21 test modules passed. The online test checks the displayed trick cards before and after the pause at each human seat in both modes.

## 0.9.9.58 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Chromium with prepared tricks. Verified five seconds with three humans and on the final trick with a bot. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.59 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. Chromium with prepared tricks. Verified early lead, clearing after five seconds, reload and bot lead. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.60 (27 December 2026)

Linux with PHP 8.4.28. All 21 test modules passed. After fixing the upper seat positions, checked the skat, card fan, discarding, hand play and opening lead in Chromium. Firefox, XAMPP and IONOS remain untested.

## 0.9.9.61 (27.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. Chromium with three players covered pickup and hand play, including Cancel, Escape and confirmation. Firefox, XAMPP and IONOS pending.

## 0.9.9.62 (27.12.2026)

Reproduced the reported arrow click hitting the label in Chromium. After the fix the arrow opened the menu at 320 and 1440 pixels for pickup and hand play. All 21 PHP test modules passed on Linux. Firefox, XAMPP and IONOS pending.

## 0.9.9.63 (27.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. Chromium with three players covered mouse, keyboard and reload. Mock speech received 50% volume for bids and cards. Listening, Firefox, XAMPP and IONOS checks pending.

## 0.9.9.64 (27.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. Chromium covered both online modes. With three human seats, game 2 totals matched the game 1 result. Firefox, XAMPP and IONOS pending.

## 0.9.9.65 (27.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. Checked countdown at simulated idle times of 119, 120, 300, 1199 and 1200 seconds.

## 0.9.9.66 (27.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed, including interim and final scores for both online modes. Chromium with three players covered the countdown, automatic transition and score carryover. Firefox, XAMPP and IONOS pending.

## 0.9.9.67 (27.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. Chromium covered both modes with new sessions, identical cards and further play. Full browser restart passed at the bot table. Invalid cookie, expired and closed tables rejected. Firefox, XAMPP and IONOS pending.

## 0.9.9.68 (27.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed, including remaining cards in both online modes. After fixing card hit areas, three Chromium players tested discarding, ten tricks, score carryover and Ouvert. Firefox, XAMPP and IONOS pending.

## 0.9.9.69 (27.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. Mock speech in Chromium received Grand and Hearts Hand once each before the first card. Cancellation and reload stayed silent. Listening, Firefox, XAMPP and IONOS checks pending.

## 0.9.9.70 (27.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. Checked alignment at 320 and 1440 pixels, discarding and card play in Chromium. Firefox, XAMPP and IONOS pending.

## 0.9.9.71 (27.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. Checked declarer assignment in both online modes. Tested all three perspectives in Chromium at 320 and 1440 pixels. Firefox, XAMPP and IONOS pending.

## 0.9.9.72 (28.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. In both online modes Chromium kept the choice open on Cancel and Escape. Tested pickup with a bot and confirmed hand play with three people. Firefox, XAMPP and IONOS pending.

## 0.9.9.73 (28.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. Chromium covered both online modes and all seat perspectives. Bids, holds, passes and the final bid appeared at the correct seats. Firefox, XAMPP and IONOS pending.

## 0.9.9.74 (28.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. Chromium covered card names, Cancel, Escape, reselection and confirmation in both online modes at 320 and 1440 pixels. Firefox, XAMPP and IONOS pending.

## 0.9.9.75 (28.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. Chromium covered card images, names, Cancel, Escape, reselection and confirmation in both online modes at 320 and 1440 pixels. Firefox, XAMPP and IONOS pending.

## 0.9.9.76 (28.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. Chromium covered both online modes from bidding to the first lead and status placement at 320, 768, 900 and 1440 pixels. Firefox, XAMPP and IONOS pending.

## 0.9.9.77 (28.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. Chromium covered both online modes and the alignment and spacing of the hands at 320, 768, 900 and 1440 pixels. Firefox, XAMPP and IONOS pending.

## 0.9.9.78 (28.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. Chromium covered simulated final scores in both online modes, concurrent votes and restarting. Firefox, XAMPP and IONOS pending.

## 0.9.9.79 (28.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. Chromium confirmed four beeps with a higher final beep and muting in both online modes. Firefox, XAMPP and IONOS pending.

## 0.9.9.80 (28.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. Both online modes tested in Chromium at widths from 320 to 1440 pixels. Firefox, XAMPP and IONOS pending.

## 0.9.9.81 (28.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. Tested the contract banner with long names in both online modes in Chromium at widths from 320 to 1440 pixels. Firefox, XAMPP and IONOS pending.

## 0.9.9.82 (28.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. Chromium confirmed the muted highlight at both bot positions and no highlight with three humans. Firefox, XAMPP and IONOS pending.

## 0.9.9.83 (29.12.2026)

Linux, PHP 8.4.28. All 21 test modules passed. Chromium covered the home page at 320–1440 pixels, both languages, local tables, joining and resuming with two and three people. Training access tested with simulated server authentication. Firefox, XAMPP and IONOS pending.

## 0.9.9.84 (29.12.2026)

Checked all six icon links and SVG rendering at 16, 32, 64 and 128 pixels. Chromium executable missing. Browser tests pending.

## 0.9.9.85 (30.12.2026)

Linux, PHP 8.4.27. All 21 test modules passed. Chromium with six profiles and two active tables, 320–1440 pixels, German and English. Absences and final standings checked with test data. Firefox, XAMPP and IONOS pending.

## 0.9.9.86 (30.12.2026)

PHP view test passed. Tested Chromium at 320, 390 and 1440 pixels with and without offers, including hover, focus and opening the list.

## 0.9.9.87 (30.12.2026)

Linux, PHP 8.4.27. All 21 test modules passed. Simultaneous offers from two and three Chromium profiles each produced a single table. Firefox, XAMPP and IONOS pending.

## 0.9.9.88 (30.12.2026)

Linux, PHP 8.4.27. All 21 test modules passed. Chromium covered waiting without a dialog, reload, withdrawal, leaving, joining and automatic start with two and three humans. Firefox, XAMPP and IONOS pending.

## 0.9.9.89 (30.12.2026)

Linux, PHP 8.4.27. All 21 test modules passed. Chromium verified automatic navigation from both local modes, game log and training with simulated server authentication. Tested two and three humans. Firefox, XAMPP and IONOS pending.
