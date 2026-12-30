# Roadmap

[Deutsch](ROADMAP.md) · **English**

## Status on 26 December 2026

- **0.9.9.3** adds announcements, exposed hands and Null bid checks. [Acceptance results](DEVELOPMENT_HISTORY.en.md#acceptance-checks-for-0993-on-19-december-2026)
- **0.9.9.4** adds [bot training](../README.en.md#bot-training) with per-series Elo.
- **0.9.9.5** introduces strategy comparison.
- **0.9.9.6** caps both training modes at 50,000 games. Evolutionary optimisation comes later.
- **0.9.9.7** uses Tactics 2 in games with a declarer and no extra announcement.
- **0.9.9.8** improves defence in suit games. Training compares Tactics 2 and 3.
- **0.9.9.9** defaults to 20,000 games in training and the CLI comparison.
- **0.9.9.10** adjusts trump play for declarers in suit games and shows win rates by role.
- **0.9.9.11** evaluates suit games before bidding and compares bidding strategies by points per deal.
- **0.9.9.12** compares Tactics 4 and 5 in defence and uses Tactics 5 in new games.
- **0.9.9.13** improves discards in suit games and compares both discard strategies.
- **0.9.9.14** shows game results and a downloadable JSON log for three bots.
- **0.9.9.15** Removed MySQL integration. PHP stores sessions, games and bot ratings under `data/`.
- **0.9.9.16** Public offers for two humans with a bot or three humans. Automatic start, scoring and rematches with a rotating dealer.
- **0.9.9.17** Gold button and green offer dialog at the table and in the lobby. Choose a name and variant, then publish or cancel.
- **0.9.9.18** Waiting players uses the offer dialog with live tables, game variants and a Join button.
- **0.9.9.19** The lobby, waiting room, results, last trick and confirmation dialogs share the green and gold offer design.
- **0.9.9.20** Withdrawing an offer returns directly to the Web Skat AI table with the same language and game mode.
- **0.9.9.21** The right sidebar groups game modes, online offers, settings, controls and scores. The selected mode is highlighted.
- **0.9.9.22** The waiting window now has a maximum width of 420 pixels instead of 550 and uses tighter spacing.
- **0.9.9.23** Waiting players shows the number of open tables and pulses gold when offers are available. With reduced motion the highlight stays steady.
- **0.9.9.24** Only the centered waiting panel is visible while waiting for players.
- **0.9.9.25** The waiting panel overlays a dimmed Web Skat AI table with face-down cards. This preview starts no game.
- **0.9.9.26** Online tables offer game sounds, text chat with read-aloud, and voice and video calls once all human players agree.
- **0.9.9.27** After 2 minutes without a game action, a countdown appears. The table closes for everyone after 5 minutes total. A move resets the timer. Chat and reloads do not extend it.
- **0.9.9.28** At widths of 900 pixels or more, chats appear to the right of the online table. On narrower screens they appear below it.
- **0.9.9.29** Player seats and turn indicators are highlighted. Table chat groups video, voice and text side by side with a separate sound control.
- **0.9.9.30** Sound enables spoken bids and card plays with player names at online tables.
- **0.9.9.31** The sound button shows the next action. It reads “Sound off” when sound is enabled and “Sound on” otherwise.
- **0.9.9.32** Game mode now appears directly above Game controls in both views.
- **0.9.9.33** “Who is online?” shows active sessions, public player names at tables and the number of other guests.
- **0.9.9.34** Select “Game overview” to collapse or expand the section in either mode. It keeps its state during play.
- **0.9.9.35** Game overview starts collapsed in both game modes on initial load and after a refresh.
- **0.9.9.36** Online offers cover 3, 6 or 12 games. Passed-out deals count for zero points. The cumulative score appears after each game.
- **0.9.9.37** Video and voice calls share one panel. Calls stay active between games and end for everyone when a player leaves the table.
- **0.9.9.38** Online bidding history, turn indicator and actions appear below the table.
- **0.9.9.39** Larger online table with your seat at the bottom and the other two players at the top in clockwise order.
- **0.9.9.40** The declaration, bidding history, turn indicator and actions appear below the online table.
- **0.9.9.41** After declaration, the declarer, contract and bid appear at the top of the online table.
- **0.9.9.42** A gold-bordered red seat and prompt mark the lead. The next seat turns gold when following suit.
- **0.9.9.43** Any player can resign a game for zero points from bidding onward or end the entire series.
- **0.9.9.44** Removed single-game resignation. Resigning the series closes the room and chats for everyone.
- **0.9.9.45** One button to resign the series and leave the table. After the final game it reads “Leave table”.
- **0.9.9.46** Once all seats are filled, the table counts down for three seconds before the first game.
- **0.9.9.47** After the last trick, the cards, trick winner and card points remain visible during a three-second countdown before the results appear.
- **0.9.9.48** New offers automatically open Waiting players with the new table selected. After dismissal the same offer remains available through the button in that tab.
- **0.9.9.49** The next round starts automatically after four seconds of interim scores.
- **0.9.9.50** Each completed online trick stays visible for three seconds before the next lead, including bot leads.
- **0.9.9.51** Compact online results show the outcome, game points and standings.
- **0.9.9.52** `config.php` centralizes game timing, table limits, local defaults, chat, polling and training.
- **0.9.9.53** At the online table, “Discard two cards” appears to the right of your seat.
- **0.9.9.54** Bid, hold and pass appear to the right of your seat at the online table.
- **0.9.9.55** Pick up skat and Play hand appear to the right of your seat at the online table.
- **0.9.9.56** Contract selection and Declare appear to the right of your seat at the online table.
- **0.9.9.57** Completed tricks clear automatically after the pause. The last trick summary stays visible.
- **0.9.9.58** Both online modes display each trick for five seconds, including the final trick.
- **0.9.9.59** Human players can lead immediately. The next card replaces the trick, otherwise it clears after five seconds.
- **0.9.9.60** At the online table, your cards fan out slightly. During bidding the face-down skat sits between the other players.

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
- **0.9.9.61** Online, the menu starts at “Choose game”. A declaration requires selection and confirmation.
- **0.9.9.62** Clicking the arrow now opens the online contract menu.
- **0.9.9.63** The online table slider saves game announcement and alert volume in the browser. Move it fully left to mute game sounds.
- **0.9.9.64** During online play, “Scores” shows the game number and all three totals without pausing the game.
- **0.9.9.65** Active online tables close after 20 minutes without a game action. The warning still starts after 2 minutes.
- **0.9.9.66** Between games, only the game number, total scores and a four-second countdown appear. The next game starts automatically.
- **0.9.9.67** After restarting the browser, choose “Resume online game” on the home page to return to an active table. Keep the seat cookie in the same browser profile.
- **0.9.9.68** Both online modes show totals by each seat, fanned opponent cards and the trick in the center. Ouvert hands remain visible.
- **0.9.9.69** With game audio on, the confirmed contract and declarer are announced before the first card.
- **0.9.9.70** The two face-down hands mirror each other. The arc of your own hand adjusts to the card spacing.
- **0.9.9.71** The contract and bid now appear in the declarer’s player panel.
- **0.9.9.72** “Play hand” requires confirmation online. Cancel or press Escape to keep the option of picking up the skat.
- **0.9.9.73** Each seat shows its latest bidding action. The declarer’s panel shows the final bid.
- **0.9.9.74** The confirmation lists both cards before discarding. Cancel and Escape preserve the selection.
- **0.9.9.75** The discard confirmation shows both selected cards with their images and names.
- **0.9.9.76** During bidding and declaration, the online table shows whose turn it is above the skat. The lower panel is gone.
- **0.9.9.77** All three hands fan out toward the center. A face-down hand with twelve cards shrinks during discarding.
- **0.9.9.78** The final screen shows only the totals. “Play again” starts another series of the same length at the same table with zero points once all human players agree.
- **0.9.9.79** With game audio enabled, the countdown to the next game beeps once per second. The last beep is higher.
- **0.9.9.80** Face-down cards fan out from behind both opponents’ panels toward the center of the table.
- **0.9.9.81** The top center of the table shows the declarer and contract. The bid stays on the player panel.
- **0.9.9.82** The bot’s panel briefly lights up in gold whenever it plays a card, even when muted.
- **0.9.9.83** The **Online Skat** home page links to all four modes. Create a table, find waiting players or resume your online game. Bot training appears where enabled.
- **0.9.9.84** Online Skat uses a gold card with a green club as its favicon.
- **0.9.9.85** Below the offer button, the home page shows players online, active games and waiting players. Active games count ongoing online series with all human players present. Waiting players count people at open tables.
- **0.9.9.86** Waiting players uses dark green text and numbers on gold for open offers and white on dark green otherwise.
- **0.9.9.87** Offers with the same variant and series length automatically share a table. The countdown starts when all seats are filled.
- **0.9.9.88** The dialog closes after publication. The home page shows occupied seats and names and lets the host withdraw the offer. The table opens automatically once full.
- **0.9.9.89** Pending offers stay active at local tables, in the game log and during bot training. When all seats are filled, the table opens in the visible Skat tab.
