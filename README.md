# Web Skat AI

**An experimental web-based Skat AI research project developed by ChatGPT under the supervision of Dr. R. Urban.**

## Live demonstration

**[Play and observe Web Skat AI at netreal.de](https://netreal.de/skat-ai/)**

## Project overview

Web Skat AI explores autonomous software development and artificial intelligence in the German card game Skat. The project aims to develop an adaptive AI engine with Monte Carlo simulations, evolutionary self-learning and automated training.

## Current functionality

- Human vs. Bot mode with two computer opponents.
- Three autonomous bots with automatic bidding and game announcements.
- Suit and Grand hand games with Schneider, Schwarz or ouvert, plus all four Null variants.
- Visual presentation of tricks, skat pickup and discards.
- Adjustable card size, game speed and optional spoken bidding.
- Pause, resume, single-step controls and game protocol.
- Game settlement and result display.
- Independent Python rules engine, automated PHP/Python comparison tests and parallel simulation benchmarks.

Advanced strategic Monte Carlo search and evolutionary learning remain research objectives.

## Spielansage im Mensch-Modus

Nach dem Reizen **Hand spielen** oder **Skat aufnehmen** wählen. Nach der Aufnahme erst zwei Karten drücken. Dann **Spielansage** öffnen, die Variante auswählen und mit **Ansagen** bestätigen.

| Entscheidung | Farbe oder Grand | Nullspiele |
|---|---|---|
| Skat aufgenommen | Einfach | Null (23), Null ouvert (46) |
| Hand gespielt | Einfach, Schneider angesagt, Schwarz angesagt oder ouvert | Null Hand (35), Null ouvert Hand (59) |

Der Reizwert steht über der Auswahl. Zu niedrige Nullwerte sind gesperrt. Bei Ouvert sieht die Gegenpartei vor dem ersten Ausspiel die zehn Karten des Alleinspielers. Bei Schneider angesagt braucht er mindestens 90 Augen, bei Schwarz angesagt und offenen Farb- oder Grandspielen alle zehn Stiche. Bei Null darf er keinen Stich machen. Die Anwendung spielt weiterhin zehn Stiche für das vollständige Protokoll.

## Technology

- PHP and JavaScript for the web application.
- Python 3.13 for simulation, validation and future AI training.
- JSON for data exchange.
- MariaDB via PDO MySQL for game records, bot statistics and Elo history.

## Installation

Die Anleitung gilt für Web Skat AI **0.9.9.3**. Wer XAMPP und IONOS bereits eingerichtet hat, kann direkt zum [Update mit FileZilla](#update-mit-filezilla) springen.

### XAMPP unter Windows

1. In GitHub Desktop das Repository `antiproton/skat-ai` über **File → Clone repository** nach `C:\xampp\htdocs\skat-ai` klonen. Den Branch `main` wählen.
2. Apache mit PHP 8.3 und PDO MySQL starten. Die lokale Referenzinstallation verwendet MariaDB 11.8.10 als eigenen Windows-Dienst auf `127.0.0.1:3307`. Bei einem anderen Port die private Konfiguration anpassen.
3. Für die Erstinstallation eine leere Datenbank `skat_ai` mit `utf8mb4` und einen eigenen Anwendungsbenutzer anlegen. Mit einem Administratorkonto die Datenbank auswählen und [database/schema.sql](database/schema.sql) einmal importieren.
4. Den Ordner `C:\xampp\skat-private` außerhalb von `htdocs` anlegen. [settings.example.php](database/settings.example.php) als `C:\xampp\skat-private\settings.local.php` speichern und die lokalen Zugangsdaten eintragen. Für einen reinen Lesetest `'enable_game_writes' => false,` im Konfigurationsarray ergänzen. Unter Windows sind Spielschreibzugriffe über localhost sonst standardmäßig aktiviert.
5. Für den Lesetest genügt `SELECT` auf der Spieldatenbank. Für die Speicherung zusätzlich `INSERT` und `UPDATE` auf `games`, `INSERT` auf `elo_history` und `UPDATE` auf `bot_ratings` gewähren. Details stehen in der [Datenbankanleitung](database/README.md).

In PowerShell die Verbindung prüfen. Den PHP-Pfad bei Bedarf anpassen.

```powershell
Set-Location C:\xampp\htdocs\skat-ai
& C:\xampp\php83\php.exe database\check.php
```

Bei einer frischen Installation meldet die Prüfung `"ok": true` und drei Bots mit jeweils 1000 Elo und null Partien. Anschließend [Spiel](http://localhost/skat-ai/) und [lokale Systemtests](http://localhost/skat-ai/tests/index.php) öffnen.

### XAMPP auf 0.9.9.3 aktualisieren

In GitHub Desktop auf `main` **Fetch origin** und **Pull origin** wählen. Die private Konfiguration und die Datenbank bleiben erhalten. Kein SQL-Import erforderlich. Offene Spielseiten neu laden und eine neue Partie starten. Unter [Systemtests](http://localhost/skat-ai/tests/) das vollständige Profil mit 15 Modulen wählen. Der neue Test [contract_test.php](tests/contract_test.php) prüft unter anderem die 29 Ansagevarianten, die Reizgrenzen und Grand ouvert mit vier Spitzen.

### IONOS-Testumgebung einrichten

1. Im Webspace neben der Demo den Ordner `/netreal/skat-ai-test/` anlegen. Der Name `skat-ai-test` schaltet die Anwendung auf die separate Testkonfiguration um. Vor dem Upload HTTPS und Passwortschutz für den gesamten Testordner einrichten. Im privaten Browserfenster prüfen, dass ohne Anmeldung kein Zugriff möglich ist.
2. Eine eigene MariaDB-Testdatenbank mit eigenem Benutzer anlegen. Nur bei der Erstinstallation [database/schema.sql](database/schema.sql) einmal in die **leere Testdatenbank** importieren. Host, Port, Datenbankname und Benutzer aus dem IONOS-Konto übernehmen.
3. [settings.ionos-test.example.php](database/settings.ionos-test.example.php) als `/skat-private/settings.ionos-test.php` speichern. Im gezeigten Webspace liegt `skat-private` neben `netreal`. Sicherstellen, dass keine Domain diesen privaten Ordner ausliefert. Die IONOS-Zugangsdaten ausschließlich dort eintragen.
4. Für den Systemtest in dieser privaten Datei `'enable_ionos_tests' => true,` setzen und `'enable_game_writes' => false,` beibehalten. Die Projektdateien wie im nächsten Abschnitt übertragen.

### Update mit FileZilla

In GitHub Desktop auf `main` **Fetch origin** und bei verfügbaren Änderungen **Pull origin** wählen. Dann FileZilla per **SFTP** verbinden.

| Lokal unter Windows | Ziel auf IONOS |
|---|---|
| `C:\xampp\htdocs\skat-ai\` | `/netreal/skat-ai-test/` |

Den **Inhalt** unter Beibehaltung der Verzeichnisstruktur hochladen. Für die Erstinstallation und spätere Programmupdates gilt dieselbe Auswahl.

| Auswahl | Übertragen |
|---|---|
| Ordner einschließlich Unterordnern | `assets/`, `engine/`, `ionos/` |
| Datenbankmodul | `database/` mit den im Repository enthaltenen Dateien, ohne private Einstellungen oder Datenbankexporte |
| Dateien im Projektstamm | `config.php`, `human.php`, `index.php`, `language.php`, `protokoll.php` |

- Nur die ausgewählten Projektdateien überschreiben. Die Demo unter `/netreal/skat-ai/` unverändert lassen.
- Auf IONOS vorhandene `.htaccess`, `.htpasswd` und den privaten Ordner `skat-private/` erhalten. Keine Zugangsdaten in Git speichern.
- `.git/`, `docs/`, `python/` und `tests/` bleiben lokal. Die IONOS-Testseite liegt in `ionos/`.
- **Bei einem normalen Update kein SQL importieren.** Das Kopieren von `schema.sql` führt die Datei nicht aus. Partien, Statistiken und Elo-Werte bleiben in den jeweiligen Datenbanken. Falls eine Version eine Schemaänderung erfordert, vor der Migration die Zieldatenbank sichern.

**Für das Update von 0.9.9.2 auf 0.9.9.3** genügt in der geschützten Testkopie folgende Auswahl. Die neue Datei `engine/contract.php` zuerst übertragen.

- `engine/contract.php`, `engine/settlement.php`, `engine/bidding.php`, `engine/bot.php`, `engine/bot_protocol.php`
- `assets/js/human.js`, `language.php`, `human.php`, `index.php`, `config.php`

Die Schreibfreigabe bleibt unverändert. Anschließend eine neue Mensch-Partie starten und die Auswahl mit und ohne Skataufnahme getrennt prüfen.

### IONOS nach dem Upload prüfen

1. Die [geschützte Testseite](https://netreal.de/skat-ai-test/ionos/) öffnen und die angezeigte Version mit der lokalen `config.php` vergleichen. Für spätere Tests bei Bedarf `enable_ionos_tests` vorübergehend aktivieren.
2. **Lesetest starten** prüft PHP, PDO MySQL, MariaDB, JSON, fünf InnoDB-Tabellen und die Elo-Werte der drei Bots.
3. **Elo-Test starten** prüft Elo, Statistik, Dublettenschutz und Rollback in temporären Tabellen. Der Benutzer benötigt dafür `CREATE TEMPORARY TABLES`. Dauerhafte Schreibrechte auf die Spieltabellen werden dabei nicht geprüft.
4. Nach erfolgreicher Prüfung `enable_ionos_tests` wieder auf `false` setzen, eine eventuell angelegte `ionos/diagnose.php` entfernen und den Verzeichnisschutz beibehalten.

Bei HTTP 404 nach der Anmeldung den Ordnernamen, die Testfreigabe und die Übergabe von `HTTPS` sowie `REMOTE_USER` oder `REDIRECT_REMOTE_USER` prüfen. Die [IONOS-Anleitung](docs/IONOS_TEST.md) enthält auch die SSH-Befehle und alternative Konfigurationspfade.

## Optional Python development tools

Python tests and benchmark (PowerShell, from the repository root):

```powershell
python python\test_engine.py
python python\benchmark.py --games 100000 --workers 1
```

The benchmark supports multiple worker processes. Its results depend on hardware and workload.

## Research milestone

A local benchmark completed 10 million simulated games in approximately 6 minutes 56 seconds using six parallel Python processes. These simulations used random legal moves, not a trained strategic AI.

## Development and credits

- **ChatGPT** — software development, algorithms and automated tests.
- **Dr. R. Urban** — project direction, supervision and practical validation.

Application development version at the time of writing: **0.9.9.3**.

## License

Project code: MIT. Card artwork: [SVG-cards](https://github.com/htdebeer/SVG-cards) by David Bellot, distributed separately under LGPL-2.1; see the notices in `assets/cards/`.

This is an independent research and demonstration project, not an official OpenAI product.

## Development documentation

The [project documentation](docs/DEVELOPMENT_HISTORY.md) records the development history, [commit chronology](docs/CHANGELOG.md), [research decisions](docs/RESEARCH_LOG.md), [benchmarks](docs/BENCHMARK_HISTORY.md), [architecture](docs/ARCHITECTURE.md), [roadmap](docs/ROADMAP.md) and [environment](docs/ENVIRONMENT.md). Historical records are reconstructed where necessary and may be incomplete.
