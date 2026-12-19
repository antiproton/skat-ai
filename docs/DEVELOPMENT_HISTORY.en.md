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

### Full XAMPP system test on 19 December 2026

Dr. R. Urban’s screenshot confirmed the local full test for 0.9.9.3. All 15 modules passed in 6.054 seconds on Windows/XAMPP. Manual browser checks of contract selection and IONOS acceptance were still pending.

### Local contract selection on XAMPP on 19 December 2026

Dr. R. Urban checked contract selection in human mode in the browser for 0.9.9.3 and provided two screenshots.

- After picking up the skat at a bid of 20, the menu showed exactly seven entries. Clubs, Spades, Hearts, Diamonds, Grand, Null (23) and Null ouvert (46) were available.
- The visible Hand menu showed all four variants for Clubs, Spades and Hearts and the first two Diamonds entries. Further entries were outside the screenshot. The automated test covers all 22 Hand variants.

This completed the local visual checks of both selection paths. The protected IONOS test installation still needed verification.

### IONOS database tests on 19 December 2026

Dr. R. Urban provided two screenshots from the protected IONOS test installation during acceptance of 0.9.9.3. Both tests passed with PHP 8.3.38 and PDO MySQL.

| Check | Result | Duration | Logical SQL queries per connection |
|---|---|---:|---:|
| Read test | MariaDB 11.8.10, JSON, 5 of 5 InnoDB tables, three bots at 1000.0000 Elo each | 9.5 ms | 3 of 20 |
| Elo test | Elo, statistics, duplicate protection and rollback passed | 32.2 ms | 17 of 20 |

Both database checks are complete. The Elo test used temporary tables only. Permanent write permissions and load limits remain unverified. The screenshots show the PHP version. The displayed application version and new contract selector on IONOS still need confirmation.

### Documentation maintenance on 19 December 2026

At Dr. R. Urban’s request all project documents are available in German and English starting with 0.9.9.3. The [development instructions](../AGENTS.en.md) specify how to update both editions together. Earlier entries reflect what was known at the time.

### Version check on the IONOS test site on 19 December 2026

After the database tests, Dr. R. Urban reported that the test site and the file header in `config.php` still showed 0.9.9.2. His latest screenshot of the IONOS test site shows version **0.9.9.3** in the footer and the “Halten 18” (hold 18) bidding option in human mode.

The game version in use during the earlier database tests remains unknown. The remaining IONOS checks cover contract selection after picking up the skat and in Hand games, plus one game through scoring.

### Scoring on IONOS on 19 December 2026

Dr. R. Urban supplied a scoring screenshot during the IONOS checks for 0.9.9.3. The game in human mode reached the results screen after ten tricks. The declarer won by **86 to 34 card points** and the screen awarded **+18 game points**.

The totals add up. The human took 7 tricks worth 73 card points and gained 13 more from the skat (queen and ten of clubs). Bot 1 took 2 tricks worth 20 points and Bot 2 took 1 trick worth 14 points. This accounts for all 120 card points. The screenshot omits the declared contract and final bid, so it is insufficient to verify the game value independently. Visual checks of both contract menus on IONOS remain open.

### Hand menu on IONOS on 19 December 2026

Dr. R. Urban’s screenshot for the 0.9.9.3 checks shows the open Hand menu on the IONOS test site. Of the 22 entries, 15 are visible. Clubs, Spades and Hearts each offer Hand, Schneider announced, Schwarz announced and ouvert. The screenshot extends down to “Karo Hand · Schwarz angesagt” (Diamonds Hand with Schwarz announced).

The remaining visual checks cover Diamonds ouvert, all four Grand variants, Null Hand (35), Null ouvert Hand (59) and the separate menu after picking up the skat.
