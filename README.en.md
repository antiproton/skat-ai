# Web Skat AI

[Deutsch](README.md) · **English**

**ChatGPT develops Web Skat AI under the direction of Dr. R. Urban, who tests the game.**

[Play Skat or watch three bots](https://netreal.de/skat-ai/) · [Installation](#installation) · [Documentation](#project-documentation)

The **Online Skat** home page links to all four modes. Create a table, find waiting players or resume your online game. Bot training appears where enabled.

Play against two bots or watch three bots bid and play. Adjust card size, speed and spoken bids. Pause, advance one step at a time and review the game log and scores.

After the tenth trick, **Game results** shows all three players, the skat and the trick log. In bot mode the last trick stays visible for three seconds. Reopen the results or download the JSON log before starting a new round.

The project studies autonomous development under human supervision. The game uses Monte Carlo simulations for contract selection and suit play.

### Skat AI V6 at the table

Version 0.9.9.141 uses Arena V6 for new games with bots, including automatic classic games. Historical training comparisons and free simulations without a declarer keep their original strategies.

V6 runs entirely in PHP. Since 0.9.9.142 the first visit imports a valid bidding model from `../skat-bot-arena/.arena/v3.json` into the protected `data/v3.json` if no file exists there. Once the home page shows **Local bidding model active**, the Arena is no longer needed. Retraining in the Arena leaves this copy unchanged. To update the model or deploy it to another server, transfer only the intended model as `data/v3.json`. Git ignores this local file. Without a valid model, the bot uses the base bidding limits with simulations and endgame search.

Run `php tests/v6_test.php` and `php tests/v6_model_test.php` to check the integration.

## Play online

Below the offer button, the home page shows players online, active games and waiting players. Active games count ongoing online series with all human players present. Waiting players count people at open tables.

“Who is online?” shows active sessions, public player names at tables and the number of other guests. Your session counts once. Bots are excluded. The list refreshes every 15 seconds and drops entries after 60 seconds without a response.

Select **Offer an online game** at the table or in the [lobby](http://localhost/skat-ai/online.php). Your browser remembers your name for hosting and joining. Select 3 to 36 games in steps of three. In **Human vs. Bot vs. Bot**, select **Start game** for an immediate countdown. For **Human vs. Human vs. Bot** or **Human vs. Human vs. Human**, publish the offer. Offers with the same variant and series length automatically share a table. The countdown starts when all seats are filled. In the sidebar, Waiting players shows the number of open tables and pulses gold when offers are available. With reduced motion the highlight stays steady. New offers automatically open Waiting players with the new table selected. After dismissal the same offer remains available through the button in that tab. Enter your name, check the table and variant, then select **Join**. Use **Resume online game** to return to your existing table. Names and offers are public. Use a separate browser or profile for each seat.

The dialog closes after publication. The home page shows occupied seats and names and lets the host withdraw the offer. Pending offers stay active at local tables, in the game log and during bot training. When all seats are filled, the table opens in the visible Skat tab. Once all seats are filled, the table counts down for three seconds before the first game. Human players can lead immediately. The next card replaces the trick, otherwise it clears after five seconds. The bot waits five seconds before leading. “Last trick” still shows the winner, points and card codes. Between games, only the game number, total scores and a four-second countdown appear. With game audio enabled, the countdown to the next game beeps once per second. The last beep is higher. The next game starts automatically. Passed-out deals count for zero points. The final screen shows only the totals. “Play again” starts another series of the same length at the same table with zero points once all human players agree. After restarting the browser, choose “Resume online game” on the home page to return to an active table. Keep the seat cookie in the same browser profile. Leaving an active table closes it for everyone. After 2 minutes without a game action, a countdown appears. The table closes for everyone after 20 minutes total. A move resets the timer. Chat and reloads do not extend it. No account or Elo rating in online mode.

**Resign series and leave table** closes the room and all chats for everyone after confirmation. All players return to the lobby. The server deletes the table and its chat data.

At widths of 900 pixels or more, chats appear to the right of the online table. On narrower screens they appear below it. **Sound on** enables alerts and announces new bids and played cards with player names. Speech requires a matching browser voice. **Text chat** opens chat for the table. Read-aloud is optional. Reloading leaves chat closed. The last 50 messages of up to 500 characters each and connection data are kept under `data/online/` and removed with the table.

**Voice chat** and **Video chat** require HTTPS or localhost. Only after all human players agree does the browser request microphone access and, for video, camera access. Video and voice calls share one panel. Calls stay active between games and end for everyone when a player leaves the table. With three people, select a name to show that player while hearing both. You can toggle your microphone and camera separately. End call disconnects the group. WebRTC uses Google STUN by default and direct connections. Players may see each other's IP address. Some networks may block calls without TURN. The server stores no audio or video.

## Declaring a game in human mode

After winning the bidding, choose **Play hand** or **Pick up skat**. If you pick up the skat, discard two cards first. Select **Announce game**, choose a contract and confirm with **Declare**.

| Decision | Suit or Grand | Null games |
|---|---|---|
| Pick up the skat | Ordinary | Null (23), Null ouvert (46) |
| Play Hand | Ordinary, Schneider announced, Schwarz announced or ouvert | Null Hand (35), Null ouvert Hand (59) |

The bid appears above the menu. Null games worth less than the bid are disabled. In ouvert games the defenders see the declarer’s ten cards before the first lead. Announcing Schneider requires at least 90 card points. Announcing Schwarz or playing a suit or Grand ouvert requires taking all ten tricks. To win Null, the declarer must take no tricks. The application plays all ten tricks to complete the log.

## Technology

PHP, JavaScript and JSON power the game. PHP stores runtime files under `data/`. A separate Python 3.13 engine checks PHP results and runs parallel simulations.

## Bot training

Open [training on XAMPP](http://localhost/skat-ai/training/). The default is 20,000 and the maximum is 50,000. Keep the tab open. Pause, resume and JSON export are available. Saved ratings stay unchanged.

- **Bot series** starts three current bots at 1000 Elo each.
- **Strategy comparison** tests card play. Tactics 3 and 4 play with identical cards and bidding. The 95% interval refers to the overall win rate difference.
- **Bidding comparison** uses Tactics 4. Only the rotating test seat changes its hand evaluation. Compare points per deal because the bot plays as declarer at different frequencies. [Bidding results](docs/BENCHMARK_HISTORY.en.md#09911-20-december-2026)
- **Defence comparison** tests Tactics 4 and 5. Both defenders switch together while the declarer uses Tactics 4. [Results](docs/BENCHMARK_HISTORY.en.md#09912-20-december-2026)
- **Discard comparison** uses Tactics 5. In 20,000 games, the declarer receives the same twelve cards for A and B on each of 10,000 deals. Compare win rates and total card points including the skat. [Results and commands](docs/BENCHMARK_HISTORY.en.md#09913-20-december-2026)

In suit games with skat pickup, the bot evaluates all 66 possible discards. It preserves trump strength and weighs discarded points, aces, protected tens and short side suits. The three earlier comparisons keep the previous discard strategy.

## Installation

From **0.9.9.15**, use Apache with PHP 8.0.28 or later. MySQL is no longer used. Old records remain separate. Each bot starts at 1000 Elo in file storage. Finish games and export training runs before switching. Previous sessions do not carry over.

### Settings

[config.php](config.php) contains defaults for both online modes, local play, chat and training. `_s` means seconds and `_ms` milliseconds. Under `online`, `start_s`, `trick_s`, `last_trick_s` and `standings_s` control the four pauses. `warn_s` and `close_s` both count from the last move. Each `default_games` must appear in its `games` list.

Back up custom values before updating and merge them into the new configuration. Reload after changes. Saved language, mode, sound, card size and speed take precedence. Keep credentials out of this file. The times in this guide assume the defaults.

### XAMPP on Windows

**First installation** – Clone to `C:\xampp\htdocs\skat-ai` in GitHub Desktop. Start Apache. PHP needs write access to `data/`. Apache must apply `data/.htaccess`. Create a harmless `data/probe.txt` and [open it](http://localhost/skat-ai/data/probe.txt). Proceed only on HTTP 403. Then remove the file.

**Update** – Choose **Fetch origin** and **Pull origin** on `main`. Check access as above. Open the [game](http://localhost/skat-ai/) and [20 test modules](http://localhost/skat-ai/tests/). See [storage and backups](storage/README.en.md).

### IONOS with FileZilla

Update the password-protected test copy `/netreal/skat-ai-test/` first, then `/netreal/skat-ai/`. Create a separate `data/` for each site. Upload only `data/.htaccess` there and check protection with a test file as above. Keep local runtime data off the server. Preserve existing directory protection and private settings.

**First installation** – In addition to the update list below, upload `assets/`, `engine/`, `game_view.php` and `language.php`. Omit `engine/comparison.php` and `engine/training.php` on the public site. Include `training/training.css` only on the test site.

### Update with FileZilla

**0.9.9.89 → 0.9.9.90** – `online/round.php`, `online/tables.php`, `online/view.php`, `online.php`, `online/offer.php`, `online/offer.js`, `config.php`. Keep custom settings.

**0.9.9.88 → 0.9.9.89** – On both sites upload `online/watch.js`, `online/offer.js`, `online/offer.php`, `online.php`, `protokoll.php`, `index.php` and finally `config.php`. Also upload `training/index.php` on the test site only. Keep custom settings.

**0.9.9.87 → 0.9.9.88** – On both sites upload `assets/css/home.css`, `online/offer.js`, `online/tables.php`, `online.php`, `home.php`, `index.php` and finally `config.php`. Keep custom settings.

**0.9.9.86 → 0.9.9.87** – On both sites upload `online/offer.php`, `online/tables.php` and finally `config.php`. Keep custom settings.

**0.9.9.85 → 0.9.9.86** – On both sites upload `assets/css/home.css` and finally `config.php`. Keep custom settings.

**0.9.9.84 → 0.9.9.85** – On both sites upload `home.php`, `assets/css/home.css`, `online/presence.php`, `online/offer.js` and finally `config.php`. Keep custom settings.

**0.9.9.83 → 0.9.9.84** – On both sites upload `assets/favicon.svg`, `home.php`, `human.php`, `online.php`, `protokoll.php`, `index.php` and finally `config.php`. Also upload `training/index.php` on the test site only. Keep custom settings.

**0.9.9.82 → 0.9.9.83** – On both sites upload `home.php`, `assets/css/home.css`, `assets/css/sidebar.css`, `online/offer.js`, `game_view.php`, `human.php`, `index.php` and finally `config.php`. Also upload `training/index.php` on the test site only. Keep custom settings.

**0.9.9.81 → 0.9.9.82** – On both sites upload `online/chat.js`, `online/table.css` and finally `config.php`. Keep custom settings.

**0.9.9.80 → 0.9.9.81** – On both sites upload `online/view.php`, `online/table.css` and finally `config.php`. Keep custom settings.

**0.9.9.79 → 0.9.9.80** – On both sites upload `online/table.css` and finally `config.php`. Keep custom settings.

**0.9.9.78 → 0.9.9.79** – On both sites upload `online/chat.js`, `online/table.js` and finally `config.php`. Keep custom settings.

**0.9.9.77 → 0.9.9.78** – On both sites upload `online/round.php`, `online/tables.php`, `online/view.php`, `online/table.css` and finally `config.php`. Keep custom settings.

**0.9.9.76 → 0.9.9.77** – On both sites upload `online/table.css` and finally `config.php`. Keep custom settings.

**0.9.9.75 → 0.9.9.76** – On both sites upload `online/table.css`, `online/view.php` and finally `config.php`. Keep custom settings.

**0.9.9.74 → 0.9.9.75** – On both sites upload `assets/js/dialog.js`, `online/table.css`, `online/table.js` and finally `config.php`. Keep custom settings.

**0.9.9.73 → 0.9.9.74** – On both sites upload `online/table.js` and finally `config.php`. Keep custom settings.

**0.9.9.72 → 0.9.9.73** – On both sites upload `online/table.css`, `online/view.php` and finally `config.php`. Keep custom settings.

**0.9.9.71 → 0.9.9.72** – On both sites upload `online/view.php` and finally `config.php`. Keep custom settings.

**0.9.9.70 → 0.9.9.71** – On both sites upload `online/table.css`, `online/view.php` and finally `config.php`. Keep custom settings.

**0.9.9.69 → 0.9.9.70** – On both sites upload `online/table.css` and finally `config.php`. Keep custom settings.

**0.9.9.68 → 0.9.9.69** – On both sites upload `online/chat.js`, `online.php` and finally `config.php`. Keep custom settings.

**0.9.9.67 → 0.9.9.68** – On both sites upload `online/table.css`, `online/view.php` and finally `config.php`. Keep custom settings.

**0.9.9.66 → 0.9.9.67** – On both sites upload `online/tables.php`, `index.php` and finally `config.php`. Keep custom settings.

**0.9.9.65 → 0.9.9.66** – On both sites upload `online/table.css`, `online/view.php` and finally `config.php`. Keep custom settings.

**0.9.9.64 → 0.9.9.65** – Update `config.php` on both sites and keep custom settings.

**0.9.9.63 → 0.9.9.64** – On both sites upload `online/table.css`, `online/table.js`, `online/view.php`, `online.php` and finally `config.php`. Preserve custom settings and `data/`.

**0.9.9.62 → 0.9.9.63** – On both sites upload `online/chat.css`, `online/chat.js` and finally `config.php`. Preserve custom settings and `data/`.

**0.9.9.61 → 0.9.9.62** – On both sites upload `online/table.css` and finally `config.php`. Preserve custom settings and `data/`.

**0.9.9.60 → 0.9.9.61** – On both sites upload `online/table.js`, `online/view.php` and finally `config.php`. Preserve custom settings and `data/`.

**0.9.9.59 → 0.9.9.60** – On both sites upload `online/table.css`, `online/view.php` and finally `config.php`. Preserve custom settings and `data/`.

**0.9.9.58 → 0.9.9.59** – On both sites upload `online/round.php`, `online/view.php`, `online/table.js` and finally `config.php`. Preserve custom settings and `data/`.

**0.9.9.57 → 0.9.9.58** – Update only `config.php`. Keep custom settings and set `trick_s` and `last_trick_s` under `online` to `5`.

**0.9.9.56 → 0.9.9.57** – On both sites upload `online/table.js`, `online/view.php` and finally `config.php`. Preserve custom settings and `data/`.

**0.9.9.55 → 0.9.9.56** – On both sites upload `online/table.css`, `online/table.js`, `online/view.php` and finally `config.php`. Preserve custom settings and `data/`.

**0.9.9.54 → 0.9.9.55** – On both sites upload `online/view.php` and finally `config.php`. Preserve custom settings and `data/`.

**0.9.9.53 → 0.9.9.54** – On both sites upload `online/table.css`, `online/view.php` and finally `config.php`. Preserve custom settings and `data/`.

**0.9.9.52 → 0.9.9.53** – On both sites upload `online/table.css`, `online/view.php` and finally `config.php`. Preserve custom settings and `data/`.

**0.9.9.51 → 0.9.9.52** – On both sites upload `config.php` first, then `game_view.php`, `index.php`, `human.php`, `online.php`, `assets/js/game.js`, `assets/js/human.js`, `online/chat.js`, `online/chat.php`, `online/offer.js`, `online/offer.php`, `online/presence.php`, `online/round.php`, `online/table.js`, `online/tables.php`. On the test site only, also upload `engine/training.php`, `training/index.php` and `ionos/index.php`. Preserve `data/`.

**0.9.9.50 → 0.9.9.51** – On both sites upload `online/table.css`, `online/view.php` and finally `config.php`. Preserve `data/`.

**0.9.9.49 → 0.9.9.50** – On both sites upload `online/table.js`, `online/round.php`, `online/view.php` and finally `config.php`. Preserve `data/`.

**0.9.9.48 → 0.9.9.49** – On both sites upload `online/table.css`, `online/round.php`, `online/tables.php`, `online/view.php` and finally `config.php`. Preserve `data/`.

**0.9.9.47 → 0.9.9.48** – On both sites upload `online/offer.js` and finally `config.php`. Preserve `data/`.

**0.9.9.46 → 0.9.9.47** – On both sites upload `online/table.css`, `online/table.js`, `online/tables.php`, `online/view.php`, `online.php` and finally `config.php`. Preserve `data/`.

**0.9.9.45 → 0.9.9.46** – On both sites upload `online/table.css`, `online/table.js`, `online/tables.php`, `online/offer.php`, `online.php` and finally `config.php`. Preserve `data/`.

**0.9.9.44 → 0.9.9.45** – On both sites upload `online/table.css`, `online/view.php`, `online.php` and finally `config.php`. Preserve `data/`.

**0.9.9.43 → 0.9.9.44** – On both sites upload `online/table.css`, `online/tables.php`, `online/round.php`, `online/view.php` and finally `config.php`. Preserve `data/`.

**0.9.9.42 → 0.9.9.43** – On both sites upload `online/table.css`, `online/table.js`, `online/round.php`, `online/view.php` and finally `config.php`. Preserve `data/`.

**0.9.9.41 → 0.9.9.42** – On both sites upload `online/table.css`, `online/view.php` and finally `config.php`. Preserve `data/`.

**0.9.9.40 → 0.9.9.41** – On both sites upload `online/table.css`, `online/view.php` and finally `config.php`. Preserve `data/`.

**0.9.9.39 → 0.9.9.40** – On both sites upload `online/table.css`, `online/view.php` and finally `config.php`. Preserve `data/`.

**0.9.9.38 → 0.9.9.39** – On both sites upload `online/table.css`, `online/chat.css`, `online/view.php` and finally `config.php`. Preserve `data/`.

**0.9.9.37 → 0.9.9.38** – On both sites upload `online/table.css`, `online/view.php` and finally `config.php`. Preserve `data/`.

**0.9.9.36 → 0.9.9.37** – On both sites upload `online/chat.css`, `online/chat.js` and finally `config.php`. Preserve `data/`.

**0.9.9.35 → 0.9.9.36** – On both sites upload `online/round.php`, `online/tables.php`, `online/view.php`, `online/offer.php`, `online.php` and finally `config.php`. Preserve `data/`.

**0.9.9.34 → 0.9.9.35** – For both sites upload `index.php`, `human.php` and finally `config.php`. Preserve `data/`.

**0.9.9.33 → 0.9.9.34** – For both sites upload `assets/css/sidebar.css`, `assets/js/human.js`, `index.php`, `human.php` and finally `config.php`. Preserve `data/`.

**0.9.9.32 → 0.9.9.33** – For both sites upload `online/presence.php`, `online/offer.js`, `assets/css/sidebar.css`, `game_view.php` and finally `config.php`. Preserve `data/`.

**0.9.9.31 → 0.9.9.32** – For both sites upload `assets/css/sidebar.css`, `game_view.php` and finally `config.php`. Preserve `data/`.

**0.9.9.30 → 0.9.9.31** – For both sites upload `online/chat.js` and finally `config.php`. Preserve `data/`.

**0.9.9.29 → 0.9.9.30** – For both sites upload `online/chat.js`, `online.php` and finally `config.php`. Preserve `data/`.

**0.9.9.28 → 0.9.9.29** – For both sites upload `online/chat.css`, `online/chat.js`, `online/table.css`, `online/view.php` and finally `config.php`. Preserve `data/`.

**0.9.9.27 → 0.9.9.28** – For both sites upload `online/chat.css` and finally `config.php`. Preserve `data/`.

**0.9.9.26 → 0.9.9.27** – For both sites upload `online/table.css`, `online/table.js`, `online/tables.php`, `online.php` and finally `config.php`. Preserve `data/`.

**0.9.9.25 → 0.9.9.26** – For both sites upload `online/chat.php`, `online/chat.css`, `online/chat.js`, `online/tables.php`, `online.php` and finally `config.php`. Preserve `data/`.

**0.9.9.24 → 0.9.9.25** – For both sites upload `online/table.css`, `online.php` and finally `config.php`. Preserve `data/`.

**0.9.9.23 → 0.9.9.24** – For both sites upload `online/table.css` and finally `config.php`. Preserve `data/`.

**0.9.9.22 → 0.9.9.23** – For both sites upload `online/offer.php`, `online/offer.css`, `online/offer.js` and finally `config.php`. Preserve `data/`.

**0.9.9.21 → 0.9.9.22** – For both sites upload `online/table.css` and finally `config.php`. Preserve `data/`.

**0.9.9.20 → 0.9.9.21** – For both sites upload `assets/css/sidebar.css`, `game_view.php`, `index.php`, `human.php` and finally `config.php`. Preserve `data/`.

**0.9.9.19 → 0.9.9.20** – On both sites upload `online/tables.php`, `online/table.js`, `online.php` and finally `config.php`.

**0.9.9.18 → 0.9.9.19** – On both sites upload `assets/js/dialog.js`, `assets/js/human.js`, `online/offer.css`, `online/table.css`, `online/table.js`, `online/view.php`, `online.php` and `human.php`. On the test site also upload `training/index.php` and `training/training.js`. Upload `config.php` last on each site. Preserve `data/`.

**0.9.9.17 → 0.9.9.18** – On both sites upload `online/offer.php`, `online/offer.css`, `online/offer.js`, `online/table.js`, `online.php` and finally `config.php`. Preserve `data/`.

**0.9.9.16 → 0.9.9.17** – Upload the entire `online/` folder, `assets/js/game.js`, `assets/js/human.js`, `online.php`, `index.php`, `human.php` and finally `config.php` on both sites. Preserve `data/`.

**0.9.9.15 → 0.9.9.16** – For test and public sites upload the entire `online/` folder, `online.php`, `index.php`, `human.php` and finally `config.php`. PHP creates `data/online/`. For a first installation or older versions also follow the steps below.

Transfer the update from 0.9.9.14 to 0.9.9.15 while games are paused.

1. For both sites upload `data/.htaccess`, `storage/files.php`, `storage/games.php`, `storage/ratings.php`, `storage/ionos_probe.php`, `training/access.php`, `human.php`, `protokoll.php` and `index.php`.
2. Only on the test site add `ionos/index.php`, `training/index.php` and `training/training.js`. Create an empty `data/enable-tests` file on that server.
3. Upload `config.php` last on each site. Back up and remove obsolete project files from `database/`. Preserve personal files. [Check IONOS](docs/IONOS_TEST.en.md). For older releases include the first installation files.

## Optional Python development tools

Run the tests and benchmark in PowerShell from the repository root.

```powershell
python python\test_engine.py
python python\benchmark.py --games 100000 --workers 1
```

Six local Python processes simulated 10 million games in about 6 min 56 s using random legal moves.

## License

The MIT licence covers project code. David Bellot’s [SVG-cards](https://github.com/htdebeer/SVG-cards) are distributed separately under LGPL-2.1. See the [artwork notices](assets/cards/README.en.md).

Web Skat AI is an independent research and demonstration project. It is not an official OpenAI product.

## Project documentation

Early entries have been reconstructed where necessary and may be incomplete.

| English | Deutsch |
|---|---|
| [File storage](storage/README.en.md) | [Dateispeicherung](storage/README.md) |
| [IONOS test installation](docs/IONOS_TEST.en.md) | [IONOS-Testumgebung](docs/IONOS_TEST.md) |
| [Development history and acceptance tests](docs/DEVELOPMENT_HISTORY.en.md) | [Entwicklungsgeschichte und Abnahmen](docs/DEVELOPMENT_HISTORY.md) |
| [Changelog](docs/CHANGELOG.en.md) | [Änderungschronik](docs/CHANGELOG.md) |
| [Architecture](docs/ARCHITECTURE.en.md) | [Architektur](docs/ARCHITECTURE.md) |
| [Development environment](docs/ENVIRONMENT.en.md) | [Entwicklungsumgebung](docs/ENVIRONMENT.md) |
| [Research log](docs/RESEARCH_LOG.en.md) | [Forschungsprotokoll](docs/RESEARCH_LOG.md) |
| [Benchmark history](docs/BENCHMARK_HISTORY.en.md) | [Benchmark-Ergebnisse](docs/BENCHMARK_HISTORY.md) |
| [Roadmap](docs/ROADMAP.en.md) | [Roadmap](docs/ROADMAP.md) |
| [Card artwork and licence](assets/cards/README.en.md) | [Kartenbilder und Lizenz](assets/cards/README.md) |
| [Development instructions](AGENTS.en.md) | [Entwicklungsregeln](AGENTS.md) |
