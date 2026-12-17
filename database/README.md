# Datenbankinstallation (0.9.8.0)

Lokale MariaDB 11.8.10, 127.0.0.1:3307. Die Datenbank ist noch nicht mit dem laufenden Spiel verbunden.

1. Mit einem administrativen MariaDB-Konto am Port 3307 anmelden. Eine Datenbank `skat_ai` mit utf8mb4 und einen separaten Benutzer `skat_ai` für 127.0.0.1 mit eigenem Passwort anlegen. Schema mit Administratorkonto in der ausgewählten Datenbank ausführen; dem Anwendungsbenutzer zunächst nur SELECT auf skat_ai.* gewähren.
2. `database/schema.sql` in der ausgewählten Datenbank importieren. Wiederholte Installation soll vorhandene Elo-Werte nicht zurücksetzen.
3. `database/settings.example.php` nach `C:\xampp\skat-private\settings.local.php` kopieren (außerhalb htdocs), Benutzer und Passwort lokal eintragen. Alternativ absoluten Pfad über SKAT_DB_CONFIG setzen. Keine Zugangsdaten committen.
4. In PowerShell:
   ```powershell
   cd C:\xampp\htdocs\skat-ai
   & C:\xampp\php83\php.exe database\check.php
   ```
   Erwartet: JSON mit drei Bots, bei Erstinstallation jeweils Elo 1000 und null Partien, zwei logischen SQL-Abfragen.
   
Das lokale Budget von 20 logischen Abfragen gilt pro SkatDatabase-Instanz; es zählt auch fehlgeschlagene Versuche, aber nicht Netzwerkprotokoll-Kommandos (z.B. Prepare/Execute getrennt), Verbindungsaufbau oder andere Prozesse. Es ist kein serverweiter Rate-Limiter. IONOS-Vertragsgrenzen sind vor produktiver Aktivierung gesondert zu prüfen. Keine Trainings- oder Spielzugschreibvorgänge implementiert. Keine Live-Elo-Berechnung implementiert. Die Prüfung ist lesend und bewusst separat von der allgemeinen Testzentrale. 

## 0.9.8.1 – Elo-Anzeige (17.12.2026)
Lokale Abnahme 0.9.8.0 durch Benutzer per Screenshot bestätigt: MariaDB 11.8.10, Port 3307, Wartungsmodus 0, drei Bots mit Elo 1000 und null Partien, CLI-Test ok=true, zwei logische Abfragen bei Budget 20. Benutzer skat_ai lokal mit datenbankspezifischen Rechten eingerichtet; private Konfiguration außerhalb htdocs. Neue lesende Elo-Anzeige in beiden Spielmodi: eine gebündelte SELECT-Abfrage je Partie und Modus, Snapshot in PHP-Session, keine erneute Abfrage je Spielzug oder Reload derselben Partie. Bei fehlender Verbindung Elo – statt erfundener Werte, Spiel bleibt verfügbar. Keine Ratingänderung oder Partienspeicherung implementiert. Browserabnahme 0.9.8.1 ausstehend; globales Anfrage- und Verbindungslimit sowie IONOS-Vertragsgrenzen weiterhin offen.
