# Web Skat AI — Development workflow

- Repository: antiproton/skat-ai; branch: main.
- Develop and test changes before committing directly to GitHub when authorized.
- User synchronizes via GitHub Desktop (Fetch origin, Pull origin), not Git CLI.
- Local environment: Windows, XAMPP, C:\xampp\htdocs\skat-ai; PHP 8.0.28 minimum; MySQL.
- Deployment target: IONOS; no Composer required.
- JavaScript, PHP, SQL; MIT license; German/English UI.
- Include creation date, version and author in source headers.
- Separate rules, UI, bot and training. Report actual tests and limitations.

## Quellcode-Standard

Eigene PHP-, JavaScript-, CSS- und SQL-Dateien: UTF-8 ohne BOM, vier Leerzeichen, lesbare mehrzeilige Formatierung, deutsche Kommentare. Dateikopf: Projekt, Erstellungsdatum, Letzte Bearbeitung, Version, Ersteller: ChatGPT / Dr. R. Urban, Lizenz: MIT. Erstellungsdatum erhalten; Bearbeitungsdatum und Dateiversion bei Änderungen aktualisieren. Fremdassets unverändert lassen.

## Fortlaufende Entwicklungsdokumentation

Bei jeder Entwicklungsstufe die relevanten Dateien unter `docs/` mitführen: Entwicklungsgeschichte, Änderungschronik, Forschungsentscheidungen, Benchmark-Ergebnisse, Architektur, Roadmap und Umgebung. Gemeldete Tests von tatsächlich selbst ausgeführten Tests unterscheiden. Fehlgeschlagene Ansätze erhalten; fehlende historische Daten kennzeichnen. Keine Zugangsdaten veröffentlichen. Lokale Benchmark-Rohdaten nur nach ausdrücklicher Freigabe veröffentlichen.

Die `README.md` bei jeder Entwicklungsstufe auf Aktualität prüfen. Änderungen an Funktionen, Version, Voraussetzungen, Installation, Konfiguration, Datenbank oder Tests im selben Commit dokumentieren. Für XAMPP und IONOS Erstinstallation und Update getrennt beschreiben. Bei Änderungen am Upload die FileZilla-Dateiliste, zu erhaltende Serverdateien und gegebenenfalls Migrationsschritte aktualisieren.

Neue Testergebnisse mit Datum, Version, Umgebung und Herkunft in der Entwicklungsgeschichte nachtragen. Frühere offene Punkte im Verlauf nachvollziehbar abschließen und weiterhin offene Prüfungen benennen.
