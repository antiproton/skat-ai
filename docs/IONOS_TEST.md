# Web Skat AI 0.9.9.10 auf IONOS prüfen

**Deutsch** · [English](IONOS_TEST.en.md)

## Zuerst lokal

In PowerShell im Projektordner ausführen.

```powershell
& C:\xampp\php83\php.exe tests\elo_test.php
& C:\xampp\php83\php.exe tests\ionos_test.php
& C:\xampp\php83\php.exe database\check_elo.php
```

Der letzte Test benötigt das Recht CREATE TEMPORARY TABLES. Bei einer neuen gewerteten Bot-Partie auf XAMPP müssen drei Historienzeilen zur Partie gehören. Ein Neuladen darf die Spielzahlen nicht erhöhen.

## Separate Testumgebung

1. Einen eigenen Ordner `skat-ai-test` neben der Demo anlegen. Den gesamten Ordner vor dem Upload mit serverseitigem Verzeichnisschutz und HTTPS absichern. In einem privaten Browserfenster prüfen, dass der Zugriff ohne Anmeldung gesperrt ist. Die Testseite allein schützt die übrigen PHP-Seiten nicht.
2. Projektdateien aus GitHub Desktop in den Testordner übertragen. Git-Verzeichnis und lokale Zugangsdaten auslassen. Den Ordner `skat-ai` der Demo unverändert lassen.
3. Eine getrennte leere MariaDB-Testdatenbank mit eigenem Benutzer verwenden. Host, Port und Datenbankname im IONOS-Panel prüfen. In der ausgewählten Testdatenbank `database/schema.sql` einmal importieren. Für den Lesetest genügt Lesezugriff auf die fünf Tabellen.
4. `database/settings.ionos-test.example.php` als `settings.ionos-test.php` außerhalb aller öffentlich erreichbaren Verzeichnisse ablegen. Standardpfad bei `/basis/web/skat-ai-test/database/connection.php` ist `/basis/skat-private/settings.ionos-test.php`. Alternativ die Umgebungsvariable `SKAT_TEST_DB_CONFIG` auf den absoluten privaten Dateipfad setzen. Den Pfad für Web-PHP und CLI separat prüfen. Der Ordnername schaltet die gesamte Testkopie auf diese Konfiguration um.
5. Nur dort die Zugangsdaten der Testdatenbank eintragen. `enable_ionos_tests` auf `true` setzen. `enable_game_writes` auf `false` lassen. Zugangsdaten weder in Git noch in Screenshots oder den Chat übernehmen.

## Prüfung

Bei einer Installation unter netreal.de die Seite `https://netreal.de/skat-ai-test/ionos/` öffnen. Bei 404 nach Anmeldung die tatsächliche Verzeichnisbezeichnung, die private Einstellung und die PHP-Serverwerte `HTTPS` (on oder 1) und `REMOTE_USER` bzw. `REDIRECT_REMOTE_USER` prüfen. Eine vorübergehend angelegte `ionos/diagnose.php` nach der Diagnose entfernen. Die Seite bleibt gesperrt, wenn der Server die Anmeldung nicht an PHP übergibt. Der CLI-Weg bleibt verfügbar.

- **Lesetest starten** prüft PHP, PDO MySQL, MariaDB-Version, JSON, die fünf InnoDB-Tabellen und die Elo-Werte der drei Bots. Bei Erfolg drei logische SQL-Anweisungen.
- **Elo-Test starten** benötigt CREATE TEMPORARY TABLES und 17 logische SQL-Anweisungen. Eine eigene Verbindung hält vier temporäre Tabellen. Der Test prüft Speicherung, Elo, Statistik, doppelte Speicherung und Rollback. Die temporären Tabellen verschwinden mit der Verbindung. Dieser Test prüft keine dauerhaften Schreibrechte an den echten Tabellen.
- Der Bericht zeigt die Laufzeit des jeweiligen Tests in PHP und das verbrauchte Abfragebudget. Das Budget zählt keine Transaktionssteuerung, Verbindungen oder sonstigen Prozesse. Die vertraglichen IONOS-Grenzen separat prüfen. Kein Lasttest.

Alternativ per SSH im Testordner mit privater Konfiguration ausführen.

```sh
/usr/bin/php8.3-cli database/check.php
/usr/bin/php8.3-cli database/check_elo.php
```

Erst nach Prüfung der Limits und der Datenbankzuordnung dauerhafte Spielschreibzugriffe in der Testkopie gezielt freigeben. Abschließend `enable_ionos_tests` wieder auf `false` setzen. Den Verzeichnisschutz beibehalten.

Für das Update auf 0.9.9.10 die [FileZilla-Dateiliste](../README.md#update-mit-filezilla) beachten. Bei aktiver Testfreigabe unter `training/` die Voreinstellung von 20 000 Spielen prüfen, für den Kurztest 100 Spiele im Strategievergleich wählen und JSON exportieren. Keine SQL-Änderung. Unter `comparison.strategies` müssen `tactics-v3` und `tactics-v4` stehen.
