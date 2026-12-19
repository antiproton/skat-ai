# Datenbankinstallation und Spielspeicherung

**Deutsch** · [English](README.en.md)

Für **0.9.9.3** gelten die [Installationsschritte der Haupt-README](../README.md#installation) und die Rechte für dynamische Elo ab 0.9.9.0. Die folgenden Abschnitte zeigen die Entwicklung je Version.

## Erstinstallation ab 0.9.8.0

Lokale MariaDB 11.8.10, 127.0.0.1:3307. Die folgenden Installationsschritte stammen aus Version 0.9.8.0; aktuelle Spielintegration siehe unten.

1. Mit einem administrativen MariaDB-Konto am Port 3307 anmelden. Eine Datenbank `skat_ai` mit utf8mb4 und einen separaten Benutzer `skat_ai` für 127.0.0.1 mit eigenem Passwort anlegen. Schema mit Administratorkonto in der ausgewählten Datenbank ausführen; dem Anwendungsbenutzer zunächst nur SELECT auf skat_ai.* gewähren.
2. `database/schema.sql` in der ausgewählten Datenbank importieren. Wiederholte Installation soll vorhandene Elo-Werte nicht zurücksetzen.
3. `database/settings.example.php` nach `C:\xampp\skat-private\settings.local.php` kopieren (außerhalb htdocs), Benutzer und Passwort lokal eintragen. Alternativ absoluten Pfad über SKAT_DB_CONFIG setzen. Keine Zugangsdaten committen.
4. Die folgenden Befehle in PowerShell ausführen.

   ```powershell
   Set-Location C:\xampp\htdocs\skat-ai
   & C:\xampp\php83\php.exe database\check.php
   ```

   Erwartet: JSON mit drei Bots, bei Erstinstallation jeweils Elo 1000 und null Partien, zwei logischen SQL-Abfragen.

Das lokale Budget von 20 logischen Abfragen gilt pro SkatDatabase-Instanz; es zählt auch fehlgeschlagene Versuche, aber nicht Netzwerkprotokoll-Kommandos (z.B. Prepare/Execute getrennt), Verbindungsaufbau oder andere Prozesse. Es ist kein serverweiter Rate-Limiter. IONOS-Vertragsgrenzen sind vor produktiver Aktivierung gesondert zu prüfen. Keine Trainings- oder Spielzugschreibvorgänge implementiert. Keine Live-Elo-Berechnung implementiert. Die Prüfung ist lesend und bewusst separat von der allgemeinen Testzentrale.

## 0.9.8.1 – Elo-Anzeige (17.12.2026)

Lokale Abnahme 0.9.8.0 durch Benutzer per Screenshot bestätigt: MariaDB 11.8.10, Port 3307, Wartungsmodus 0, drei Bots mit Elo 1000 und null Partien, CLI-Test ok=true, zwei logische Abfragen bei Budget 20. Benutzer skat_ai lokal mit datenbankspezifischen Rechten eingerichtet; private Konfiguration außerhalb htdocs. Neue lesende Elo-Anzeige in beiden Spielmodi: eine gebündelte SELECT-Abfrage je Partie und Modus, Snapshot in PHP-Session, keine erneute Abfrage je Spielzug oder Reload derselben Partie. Bei fehlender Verbindung Elo – statt erfundener Werte, Spiel bleibt verfügbar. Keine Ratingänderung oder Partienspeicherung implementiert. Browserabnahme 0.9.8.1 ausstehend; globales Anfrage- und Verbindungslimit sowie IONOS-Vertragsgrenzen weiterhin offen.

## 0.9.8.2 – Partienspeicherung (18.12.2026)

Browserabnahme der Elo-Anzeige 0.9.8.1 durch Benutzerscreenshot für alle drei Bots (je 1000) bestätigt. Archivierung in bestehende Tabelle games: mode bezeichnet bot/human, Spielart steht im JSON-Vertrag (contract.mode), declarer enthält einen nullbasierten Sitzindex; score sind die Spielpunkte des Alleinspielers. Eingepasste Runden und manuelle Simulationen ohne Reizen haben keinen Abrechnungswert (SQL NULL); keine Elo-Updates. Bot-Simulationen sind bei Erzeugung serverseitig abgeschlossen und werden unabhängig von der Wiedergabe gespeichert. Im Mensch-Modus erfolgt der Abschluss beim Klick auf Skat beenden oder Neue Partie nach einem vollständigen Spiel bzw. Einpassen; vorher bleibt Rückspulen möglich und es wird nichts geschrieben. Vorhandenes JSON-Downloadformat wird auch für die Speicherung verwendet. Bei Fehler behält der Mensch-Modus den Spielstand, Wiederholen oder ausdrücklich ohne Speicherung fortfahren möglich.

Ein stabiler Primärschlüssel mit INSERT ... ON DUPLICATE KEY UPDATE id=id schützt vor Dubletten und Überschreiben; Sessionstatus unterdrückt wiederholte Zugriffe bei Reload. Ein logischer Schreibzugriff pro erfolgreicher Archivierung zusätzlich zum einmaligen Elo-SELECT, kein SQL je Spielzug. Bewusste Wiederholungen nach Fehlern sind zusätzliche Zugriffe.

SQL-Schema unverändert. INSERT- und UPDATE-Rechte auf games erforderlich. Standardmäßig sind Schreibzugriffe nur auf dem lokalen Windows-Loopback erlaubt; IONOS-Freigabe via enable_game_writes=true in privater Konfiguration erst nach Prüfung des globalen Limits. Kein globaler Rate-Limiter. Speicherlogik-Test mit simuliertem Schreiber ergänzt; Statische Token- und Klammerprüfung der geänderten PHP-Dateien durchgeführt; PHP und MariaDB in der Assistenzumgebung nicht verfügbar, Ausführung und Browser-/SQL-Abnahme unter XAMPP ausstehend.

### Lokale Abnahme

1. GitHub Desktop: Fetch origin / Pull origin.
2. Speicherlogik (ohne echten Schreibzugriff): http://localhost/skat-ai/tests/ oder in PowerShell im Projektverzeichnis:
   `& C:\xampp\php83\php.exe tests\game_storage_test.php`
3. In phpMyAdmin die Tabelle games in skat_ai öffnen. Eine neue Bot-Partie erzeugen; genau eine neue Zeile muss erscheinen. Dieselbe Seite neu laden: keine weitere Zeile derselben Partie.
4. Eine Mensch-Partie vollständig spielen oder einpassen lassen. Vor Bestätigung darf keine Zeile hierfür erscheinen. Auf Skat beenden klicken; genau eine weitere Zeile muss erscheinen. Protokoll und gameId mit dem JSON-Download vergleichen. Reload darf keine weitere Zeile erzeugen.
5. In 0.9.8.2 bleibt Elo bei 1000, elo_history unverändert. Keine Neuinstallation und kein erneuter SQL-Import erforderlich.

## 0.9.9.0 – Dynamische Bot-Elo (18.12.2026)

Das bestehende Schema genügt. Bestehende Werte bleiben erhalten. Zusätzlich benötigt das Spiel SELECT und INSERT auf elo_history sowie UPDATE auf bot_ratings. Die lokale Freigabe und die IONOS-Voreinstellung bleiben unverändert.

Eine neue gewertete Bot-Partie nutzt vier logische SQL-Anweisungen plus Transaktionssteuerung. Der bisherige separate Elo-SELECT entfällt hierbei. Keine SQL-Zugriffe je animiertem Spielzug. Das Budget pro Verbindung ersetzt keine Prüfung des globalen IONOS-Limits.

### Prüfung unter XAMPP

Im Projektverzeichnis in PowerShell ausführen.

```powershell
& C:\xampp\php83\php.exe tests\elo_test.php
& C:\xampp\php83\php.exe database\check_elo.php
```

Der zweite Test verwendet nur verbindungslokale temporäre InnoDB-Tabellen, benötigt CREATE TEMPORARY TABLES und 17 logische SQL-Anweisungen. Er prüft Dublettenschutz, Statistik und Rollback. Anschließend eine neue automatische Bot-Partie mit Alleinspieler starten. In phpMyAdmin müssen zu dieser games.id drei Zeilen in elo_history stehen. F5 darf weder Spielzahl noch Historie erhöhen. Bei drei Startwerten von 1000 ergeben sich bei Sieg des Alleinspielers 1016, 992 und 992, bei seiner Niederlage 984, 1008 und 1008, jeweils mit dem Alleinspieler zuerst. Die Datenbank speichert vier Nachkommastellen, die Anzeige rundet auf ganze Punkte.

## 0.9.9.1 – IONOS-Systemtest (18.12.2026)

Für die getrennte IONOS-Testkopie gilt die [Anleitung](../docs/IONOS_TEST.md). Die Vorlage settings.ionos-test.example.php deaktiviert die Webtests und dauerhaften Schreibzugriffe standardmäßig.
