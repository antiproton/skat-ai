# Web Skat AI

[Deutsch](README.md) · **English**

**ChatGPT develops Web Skat AI under the direction of Dr. R. Urban, who tests the game.**

[Play Skat or watch three bots](https://netreal.de/skat-ai/) · [Installation](#installation) · [Documentation](#project-documentation)

Play against two bots or watch three bots bid and play. Adjust card size, speed and spoken bids. Pause, advance one step at a time and review the game log and scores.

After the tenth trick, **Game results** shows all three players, the skat and the trick log. In bot mode the last trick stays visible for three seconds. Reopen the results or download the JSON log before starting a new round.

The project studies autonomous development under human supervision. Monte Carlo search and evolutionary optimisation are research goals.

## Declaring a game in human mode

After winning the bidding, choose **Play hand** or **Pick up skat**. If you pick up the skat, discard two cards first. Select **Announce game**, choose a contract and confirm with **Declare**.

| Decision | Suit or Grand | Null games |
|---|---|---|
| Pick up the skat | Ordinary | Null (23), Null ouvert (46) |
| Play Hand | Ordinary, Schneider announced, Schwarz announced or ouvert | Null Hand (35), Null ouvert Hand (59) |

The bid appears above the menu. Null games worth less than the bid are disabled. In ouvert games the defenders see the declarer’s ten cards before the first lead. Announcing Schneider requires at least 90 card points. Announcing Schwarz or playing a suit or Grand ouvert requires taking all ten tricks. To win Null, the declarer must take no tricks. The application plays all ten tricks to complete the log.

## Technology

PHP, JavaScript and JSON power the game. MariaDB stores games, bot statistics and Elo via PDO MySQL. A separate Python 3.13 engine checks PHP results and runs parallel simulations.

## Bot training

Open [training on XAMPP](http://localhost/skat-ai/training/). The default is 20,000 and the maximum is 50,000. Keep the tab open. Pause, resume and JSON export are available. The database stays unchanged.

- **Bot series** starts three current bots at 1000 Elo each.
- **Strategy comparison** tests card play. Tactics 3 and 4 play with identical cards and bidding. The 95% interval refers to the overall win rate difference.
- **Bidding comparison** uses Tactics 4. Only the rotating test seat changes its hand evaluation. Compare points per deal because the bot plays as declarer at different frequencies. [Bidding results](docs/BENCHMARK_HISTORY.en.md#09911-20-december-2026)
- **Defence comparison** tests Tactics 4 and 5. Both defenders switch together while the declarer uses Tactics 4. [Results](docs/BENCHMARK_HISTORY.en.md#09912-20-december-2026)
- **Discard comparison** uses Tactics 5. In 20,000 games, the declarer receives the same twelve cards for A and B on each of 10,000 deals. Compare win rates and total card points including the skat. [Results and commands](docs/BENCHMARK_HISTORY.en.md#09913-20-december-2026)

In suit games with skat pickup, the bot evaluates all 66 possible discards. It preserves trump strength and weighs discarded points, aces, protected tens and short side suits. The three earlier comparisons keep the previous discard strategy.

## Installation

This guide covers Web Skat AI **0.9.9.14**. For existing installations, see [updating XAMPP](#updating-xampp-to-09914) and [updating IONOS with FileZilla](#update-with-filezilla).

### Installing XAMPP on Windows

1. In GitHub Desktop choose **File → Clone repository**. Clone `antiproton/skat-ai` into `C:\xampp\htdocs\skat-ai` and select `main`.
2. Start Apache with PHP 8.3 and PDO MySQL. The reference setup runs MariaDB 11.8.10 as a separate Windows service at `127.0.0.1:3307`. Adjust the port in your private settings if necessary.
3. For a first installation, create an empty `skat_ai` database with `utf8mb4` and a dedicated application account. As an administrator, select that database and import [database/schema.sql](database/schema.sql) once.
4. Create `C:\xampp\skat-private` outside `htdocs`. Save [settings.example.php](database/settings.example.php) as `C:\xampp\skat-private\settings.local.php` and enter local credentials there. For read-only testing, add `'enable_game_writes' => false,` to the settings array. Localhost game writes are enabled by default on Windows.
5. The read test needs only `SELECT` on the game database. For storage, also grant `INSERT` and `UPDATE` on `games`, `INSERT` on `elo_history` and `UPDATE` on `bot_ratings`. See the [database guide](database/README.en.md).

Check the connection in PowerShell. Adjust the PHP path if necessary.

```powershell
Set-Location C:\xampp\htdocs\skat-ai
& C:\xampp\php83\php.exe database\check.php
```

A fresh installation should return `"ok": true` and three bots with 1000 Elo and zero games each. Open the [game](http://localhost/skat-ai/) and [local system tests](http://localhost/skat-ai/tests/index.php).

### Updating XAMPP to 0.9.9.14

Finish or export any training runs in progress before updating. On `main` in GitHub Desktop, choose **Fetch origin** and **Pull origin**. Keep the private settings and database. No SQL import is needed. Reload any open game pages and start a new game. In [System tests](http://localhost/skat-ai/tests/), select the full profile with 19 modules.

### Setting up the IONOS test installation

1. Create `/netreal/skat-ai-test/` next to the demo. The name `skat-ai-test` selects separate test settings. Before uploading, enable HTTPS and password protection for the whole test directory. In a private browser window verify that access requires a login.
2. Create a separate MariaDB test database and user. On first installation only, import [database/schema.sql](database/schema.sql) once into the **empty test database**. Use the host, port, database name and user from the IONOS account.
3. Save [settings.ionos-test.example.php](database/settings.ionos-test.example.php) as `/skat-private/settings.ionos-test.php`. In this layout `skat-private` is next to `netreal`. Verify that no domain serves the private directory. Enter IONOS credentials only there.
4. For system testing, set `'enable_ionos_tests' => true,` in that private file and keep `'enable_game_writes' => false,`. Transfer the files as described below.

### Update with FileZilla

In GitHub Desktop select `main`, then **Fetch origin** and, when updates are available, **Pull origin**. Connect in FileZilla using **SFTP**.

| Windows source | IONOS destination |
|---|---|
| `C:\xampp\htdocs\skat-ai\` | `/netreal/skat-ai-test/` |

Upload the **contents** while preserving the directory structure. This file selection works for first installation and full updates.

| Group | Files to transfer |
|---|---|
| Complete directories | `assets/`, `engine/`, `ionos/`, `training/` |
| Database module | Tracked files under `database/`, excluding private settings and database exports |
| Project root | `config.php`, `game_view.php`, `human.php`, `index.php`, `language.php`, `protokoll.php` |

- Overwrite only the selected project files. Leave the demo at `/netreal/skat-ai/` unchanged.
- Preserve the existing `.htaccess`, `.htpasswd` and private `skat-private/` directory on IONOS. Keep credentials out of Git.
- Keep `.git/`, `docs/`, `python/` and `tests/` local. The IONOS test page is in `ionos/`.
- **Skip the SQL import for routine updates.** Copying `schema.sql` does not run it. Games, statistics and ratings remain in their respective databases. If a release changes the schema, back up the target database before migration.

**Update 0.9.9.13 → 0.9.9.14** Upload `language.php`, `game_view.php`, `assets/css/style.css`, `assets/js/game.js`, `index.php`, `human.php` and finally `config.php`. No SQL import. For older versions, use the full list above.

### Checking IONOS after upload

1. Open the [protected test page](https://netreal.de/skat-ai-test/ionos/) and compare the version with your local `config.php`. Temporarily enable `enable_ionos_tests` for subsequent checks when needed.
2. **Run read test** checks PHP, PDO MySQL, MariaDB, JSON, five InnoDB tables and the three bot ratings.
3. **Run Elo test** checks Elo, statistics, duplicate protection and rollback in temporary tables. The account needs `CREATE TEMPORARY TABLES`. This does not verify permanent write access to game tables.
4. With tests enabled, run a 100-game discard comparison in [Bot training](https://netreal.de/skat-ai-test/training/).
5. Play a [three-bot game](https://netreal.de/skat-ai-test/?play=bot) to the end. Check that the results open automatically, then close and reopen them.
6. After the checks, reset `enable_ionos_tests` to `false`, remove any temporary `ionos/diagnose.php` and keep directory protection enabled.

If HTTP 404 appears after login, check the directory name, test switch and forwarding of `HTTPS` along with `REMOTE_USER` or `REDIRECT_REMOTE_USER`. The [IONOS guide](docs/IONOS_TEST.en.md) includes SSH commands and alternative configuration paths.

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
| [Database and storage](database/README.en.md) | [Datenbank und Speicherung](database/README.md) |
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
