# Entwicklungsumgebung

**Deutsch** · [English](ENVIRONMENT.en.md)

**0.9.9.15** MySQL-Anbindung entfernt. PHP speichert Sitzungen, Partien und Bot-Wertungen unter `data/`. [Dateispeicherung](../storage/README.md). Frühere Stände folgen.

Stand 16.12.2026.

Windows/XAMPP, lokales Repository C:\\xampp\\htdocs\\skat-ai, GitHub Desktop (Fetch origin / Pull origin), PHP/JavaScript, Python 3.13.17 lokal gemeldet. Bisherige Benchmarks mit sechs logischen Prozessoren. IONOS Managed Hosting, Live-Demo https://netreal.de/skat-ai/, Python 3.13.5 dort gemeldet. Keine Zugangsdaten dokumentieren.

Neuer Acer Nitro V 17 AI angekündigt: Ryzen 5 240, 64 GB RAM, RTX 5050, SSD-Kapazität noch zu bestätigen. Lieferung und Einrichtung noch nicht bestätigt. Geplant: Windows/Treiber, XAMPP, Python-venv, GitHub Desktop, VS Code und reproduzierbare Hardwarebenchmarks.

## 0.9.8.0 – Datenbankfundament (17.12.2026)

Lokale Zielumgebung MariaDB 11.8.10, 127.0.0.1:3307, PHP 8.3.37. SQL-Schema für Strategien, Spieler, Bot-Ratings, Partien mit JSON-Protokoll und Elo-Historie. Drei Zufallsbots mit initial 1000 Elo; Wiederinstallation soll Ratings erhalten. PDO-Verbindung mit privater Konfiguration außerhalb Webroot, lesender separater CLI-Test mit zwei logischen SQL-Abfragen, Budget 20 pro Verbindungsobjekt. Kein globaler Rate-Limiter, IONOS-Limits unbekannt. Keine Spielintegration, keine Live-Elo-Berechnung, Trainingsspeicherung und weitere Tabellen folgen. SQL-Import und lokale Abnahme noch nicht ausgeführt. GitHub Desktop bleibt Synchronisationsweg.

## 0.9.8.1 – Elo-Anzeige (17.12.2026)

Lokale Abnahme 0.9.8.0 durch Benutzer per Screenshot bestätigt: MariaDB 11.8.10, Port 3307, Wartungsmodus 0, drei Bots mit Elo 1000 und null Partien, CLI-Test ok=true, zwei logische Abfragen bei Budget 20. Benutzer skat_ai lokal mit datenbankspezifischen Rechten eingerichtet; private Konfiguration außerhalb htdocs. Neue lesende Elo-Anzeige in beiden Spielmodi: eine gebündelte SELECT-Abfrage je Partie und Modus, Snapshot in PHP-Session, keine erneute Abfrage je Spielzug oder Reload derselben Partie. Bei fehlender Verbindung Elo – statt erfundener Werte, Spiel bleibt verfügbar. Keine Ratingänderung oder Partienspeicherung implementiert. Browserabnahme 0.9.8.1 ausstehend; globales Anfrage- und Verbindungslimit sowie IONOS-Vertragsgrenzen weiterhin offen.

## 0.9.8.2 – Partienspeicherung (18.12.2026)

Browserabnahme der Elo-Anzeige 0.9.8.1 durch Benutzerscreenshot für alle drei Bots (je 1000) bestätigt. Archivierung in bestehende Tabelle games: mode bezeichnet bot/human, Spielart steht im JSON-Vertrag (contract.mode), declarer enthält einen nullbasierten Sitzindex; score sind die Spielpunkte des Alleinspielers. Eingepasste Runden und manuelle Simulationen ohne Reizen haben keinen Abrechnungswert (SQL NULL); keine Elo-Updates. Bot-Simulationen sind bei Erzeugung serverseitig abgeschlossen und werden unabhängig von der Wiedergabe gespeichert. Im Mensch-Modus erfolgt der Abschluss beim Klick auf Skat beenden oder Neue Partie nach einem vollständigen Spiel bzw. Einpassen; vorher bleibt Rückspulen möglich und es wird nichts geschrieben. Vorhandenes JSON-Downloadformat wird auch für die Speicherung verwendet. Bei Fehler behält der Mensch-Modus den Spielstand, Wiederholen oder ausdrücklich ohne Speicherung fortfahren möglich.

Ein stabiler Primärschlüssel mit INSERT ... ON DUPLICATE KEY UPDATE id=id schützt vor Dubletten und Überschreiben; Sessionstatus unterdrückt wiederholte Zugriffe bei Reload. Ein logischer Schreibzugriff pro erfolgreicher Archivierung zusätzlich zum einmaligen Elo-SELECT, kein SQL je Spielzug. Bewusste Wiederholungen nach Fehlern sind zusätzliche Zugriffe.

SQL-Schema unverändert. INSERT- und UPDATE-Rechte auf games erforderlich. Standardmäßig sind Schreibzugriffe nur auf dem lokalen Windows-Loopback erlaubt; IONOS-Freigabe via enable_game_writes=true in privater Konfiguration erst nach Prüfung des globalen Limits. Kein globaler Rate-Limiter. Speicherlogik-Test mit simuliertem Schreiber ergänzt; Statische Token- und Klammerprüfung der geänderten PHP-Dateien durchgeführt; PHP und MariaDB in der Assistenzumgebung nicht verfügbar, Ausführung und Browser-/SQL-Abnahme unter XAMPP ausstehend.

## 0.9.9.1 – IONOS-Systemtest (18.12.2026)

Geplanter Testordner skat-ai-test mit privater settings.ionos-test.php. Siehe [Anleitung](IONOS_TEST.md). Übergabe von REMOTE_USER und Recht CREATE TEMPORARY TABLES auf IONOS noch nicht bestätigt.

## 0.9.9.2 – IONOS-Anmeldung (18.12.2026)

Benutzerdiagnose auf IONOS meldet Web-PHP 8.3.38, HTTPS vorhanden, REMOTE_USER fehlt, REDIRECT_REMOTE_USER vorhanden, Testfreigabe aktiv. CLI-Verbindung zu MariaDB 11.8.10 erfolgreich. Temporäre Tabellen auf IONOS noch nicht geprüft.

### Nachtrag zur Webabnahme (18.12.2026)

Die vom Benutzer übermittelten Testergebnisse bestätigen PHP 8.3.38 mit PDO MySQL, MariaDB 11.8.10 mit JSON, fünf InnoDB-Tabellen und den erfolgreichen Einsatz temporärer Tabellen auf IONOS. [Ergebnisse der Webabnahme](DEVELOPMENT_HISTORY.md#webabnahme-auf-ionos-18122026).

## 0.9.9.3 – Testumgebung (19.12.2026)

Isolierter Linux-Test mit PHP 8.4.28, Python 3.13.5 und Chromium Headless Shell. Zielsysteme bleiben XAMPP und IONOS mit PHP 8.3. Für das Update sind keine weiteren Pakete, privaten Einstellungen oder Tabellen erforderlich. Die neue Datei `engine/contract.php` muss mit übertragen werden.

## 0.9.9.4 (19.12.2026)

Training auf Windows über localhost oder im geschützten IONOS-Testordner mit `enable_ionos_tests`. Keine neuen Abhängigkeiten.
