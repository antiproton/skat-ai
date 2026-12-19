# Web Skat AI

**Deutsch** · [English](README.en.md)

**Web Skat AI ist ein Forschungsprojekt zum Kartenspiel Skat. ChatGPT entwickelt die Webanwendung unter der Leitung von Dr. R. Urban.**

[Skat spielen oder drei Bots beobachten](https://netreal.de/skat-ai/) · [Installation](#installation) · [Dokumentation](#projektdokumentation)

## Projektziel

Das Projekt untersucht, wie sich Software unter menschlicher Aufsicht autonom entwickeln lässt. Ziel ist eine lernfähige Skat-KI, die Monte-Carlo-Simulationen, automatisiertes Training und evolutionäre Optimierung nutzt.

## Aktuelle Funktionen

- Ein Mensch spielt gegen zwei Bots oder beobachtet drei Bots beim automatischen Reizen, Ansagen und Ausspielen.
- Farbspiele und Grand sind auch als Handspiele mit Schneider angesagt, Schwarz angesagt oder ouvert verfügbar. Hinzu kommen alle vier Nullvarianten.
- Der Spieltisch zeigt Stiche, Skataufnahme und gedrückte Karten.
- Kartengröße, Spielgeschwindigkeit und gesprochene Reizansagen lassen sich einstellen.
- Pause, Fortsetzen und Einzelschritte erleichtern die Kontrolle des Spielverlaufs.
- Spielprotokoll, Abrechnung und Ergebnisanzeige halten den Verlauf und die Wertung fest.
- Eine unabhängige Python-Regelengine ermöglicht automatische Vergleiche mit PHP und parallele Simulationsbenchmarks.

Strategische Monte-Carlo-Suche im Webspiel und evolutionäres Lernen bleiben Forschungsziele.

## Spielansage im Mensch-Modus

Nach dem Reizen **Hand spielen** oder **Skat aufnehmen** wählen. Nach der Aufnahme erst zwei Karten drücken. Dann **Spielansage** öffnen, die Variante auswählen und mit **Ansagen** bestätigen.

| Entscheidung | Farbe oder Grand | Nullspiele |
|---|---|---|
| Skat aufgenommen | Einfach | Null (23), Null ouvert (46) |
| Hand gespielt | Einfach, Schneider angesagt, Schwarz angesagt oder ouvert | Null Hand (35), Null ouvert Hand (59) |

Der Reizwert steht über der Auswahl. Zu niedrige Nullwerte sind gesperrt. Bei Ouvert sieht die Gegenpartei vor dem ersten Ausspiel die zehn Karten des Alleinspielers. Bei Schneider angesagt braucht er mindestens 90 Augen, bei Schwarz angesagt und offenen Farb- oder Grandspielen alle zehn Stiche. Bei Null darf er keinen Stich machen. Die Anwendung spielt weiterhin zehn Stiche für das vollständige Protokoll.

## Technik

- PHP und JavaScript für die Webanwendung
- Python 3.13 für Simulation, Validierung und späteres KI-Training
- JSON für den Datenaustausch
- MariaDB über PDO MySQL für Partien, Bot-Statistiken und Elo-Verlauf

## Installation

Die Anleitung gilt für Web Skat AI **0.9.9.3**. Für bestehende Installationen direkt zum [XAMPP-Update](#xampp-auf-0993-aktualisieren) oder zum [IONOS-Update mit FileZilla](#update-mit-filezilla) springen.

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

## Optionale Python-Werkzeuge

Tests und Benchmark in PowerShell im Projektverzeichnis ausführen.

```powershell
python python\test_engine.py
python python\benchmark.py --games 100000 --workers 1
```

Der Benchmark unterstützt mehrere parallele Prozesse. Die Laufzeit hängt von Hardware und Arbeitslast ab.

## Forschungsergebnis

Ein lokaler Benchmark mit sechs parallelen Python-Prozessen simulierte zehn Millionen Spiele in rund 6 Minuten und 56 Sekunden. Die Simulation wählte zufällig unter den erlaubten Zügen. Die Laufzeit beschreibt daher die Geschwindigkeit der Simulation ohne trainierte Strategie.

## Entwicklung und Mitwirkende

- **ChatGPT** entwickelt Software, Algorithmen und automatische Tests.
- **Dr. R. Urban** leitet das Projekt, begleitet die Entwicklung und prüft die Anwendung in der Praxis.

Aktuelle Entwicklungsversion **0.9.9.3**.

## Lizenz

Der Projektcode steht unter der MIT-Lizenz. Für die [SVG-Karten](https://github.com/htdebeer/SVG-cards) von David Bellot gilt separat die LGPL-2.1. Siehe [Hinweise zu den Kartenbildern](assets/cards/README.md).

Web Skat AI ist ein unabhängiges Forschungs- und Demonstrationsprojekt. Es ist kein offizielles Produkt von OpenAI.

## Projektdokumentation

Die frühen Einträge sind zum Teil rekonstruiert und können Lücken enthalten.

| Deutsch | English |
|---|---|
| [Datenbank und Speicherung](database/README.md) | [Database and storage](database/README.en.md) |
| [IONOS-Testumgebung](docs/IONOS_TEST.md) | [IONOS test installation](docs/IONOS_TEST.en.md) |
| [Entwicklungsgeschichte und Abnahmen](docs/DEVELOPMENT_HISTORY.md) | [Development history and acceptance tests](docs/DEVELOPMENT_HISTORY.en.md) |
| [Änderungschronik](docs/CHANGELOG.md) | [Changelog](docs/CHANGELOG.en.md) |
| [Architektur](docs/ARCHITECTURE.md) | [Architecture](docs/ARCHITECTURE.en.md) |
| [Entwicklungsumgebung](docs/ENVIRONMENT.md) | [Development environment](docs/ENVIRONMENT.en.md) |
| [Forschungsprotokoll](docs/RESEARCH_LOG.md) | [Research log](docs/RESEARCH_LOG.en.md) |
| [Benchmark-Ergebnisse](docs/BENCHMARK_HISTORY.md) | [Benchmark history](docs/BENCHMARK_HISTORY.en.md) |
| [Roadmap](docs/ROADMAP.md) | [Roadmap](docs/ROADMAP.en.md) |
| [Kartenbilder und Lizenz](assets/cards/README.md) | [Card artwork and licence](assets/cards/README.en.md) |
| [Entwicklungsregeln](AGENTS.md) | [Development instructions](AGENTS.en.md) |
