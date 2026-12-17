# Entwicklungsumgebung

Stand 16.12.2026.

Windows/XAMPP, lokales Repository C:\\xampp\\htdocs\\skat-ai, GitHub Desktop (Fetch origin / Pull origin), PHP/JavaScript, Python 3.13.17 lokal gemeldet. Bisherige Benchmarks mit sechs logischen Prozessoren. IONOS Managed Hosting, Live-Demo https://netreal.de/skat-ai/, Python 3.13.5 dort gemeldet. Keine Zugangsdaten dokumentieren.

Neuer Acer Nitro V 17 AI angekündigt: Ryzen 5 240, 64 GB RAM, RTX 5050, SSD-Kapazität noch zu bestätigen. Lieferung und Einrichtung noch nicht bestätigt. Geplant: Windows/Treiber, XAMPP, Python-venv, GitHub Desktop, VS Code und reproduzierbare Hardwarebenchmarks.

## 0.9.8.0 – Datenbankfundament (17.12.2026)
Lokale Zielumgebung MariaDB 11.8.10, 127.0.0.1:3307, PHP 8.3.37. SQL-Schema für Strategien, Spieler, Bot-Ratings, Partien mit JSON-Protokoll und Elo-Historie. Drei Zufallsbots mit initial 1000 Elo; Wiederinstallation soll Ratings erhalten. PDO-Verbindung mit privater Konfiguration außerhalb Webroot, lesender separater CLI-Test mit zwei logischen SQL-Abfragen, Budget 20 pro Verbindungsobjekt. Kein globaler Rate-Limiter, IONOS-Limits unbekannt. Keine Spielintegration, keine Live-Elo-Berechnung, Trainingsspeicherung und weitere Tabellen folgen. SQL-Import und lokale Abnahme noch nicht ausgeführt. GitHub Desktop bleibt Synchronisationsweg.
