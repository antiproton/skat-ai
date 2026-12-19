# Web Skat AI – Entwicklungsablauf

**Deutsch** · [English](AGENTS.en.md)

## Projekt und Arbeitsweise

- Das Repository ist `antiproton/skat-ai`. Der Projektzweig ist `main`.
- Änderungen entwickeln und testen. Direkte GitHub-Commits bei vorliegender Freigabe erstellen.
- Der Nutzer synchronisiert über GitHub Desktop mit **Fetch origin** und **Pull origin**. Anleitungen entsprechend für GitHub Desktop schreiben.
- Lokale Umgebung ist Windows mit XAMPP unter `C:\xampp\htdocs\skat-ai`, mindestens PHP 8.0.28 und MySQL. Die aktuelle Referenzinstallation verwendet PHP 8.3 und MariaDB.
- Zielsystem ist IONOS. Composer wird nicht vorausgesetzt.
- JavaScript, PHP und SQL verwenden. Der Projektcode steht unter MIT. Die Oberfläche bleibt deutsch und englisch.
- Regeln, Oberfläche, Bots und Training getrennt halten. Tatsächliche Tests und Grenzen offenlegen.

## Quellcode-Standard

Eigene PHP-, JavaScript-, CSS- und SQL-Dateien in UTF-8 ohne BOM schreiben. Vier Leerzeichen, lesbare mehrzeilige Formatierung und deutsche Kommentare verwenden. Der Dateikopf enthält Projekt, Erstellungsdatum, letzte Bearbeitung, Version, Ersteller (ChatGPT / Dr. R. Urban) und Lizenz (MIT). Erstellungsdatum erhalten. Bearbeitungsdatum und Dateiversion bei Änderungen aktualisieren. Fremdassets und Original-Lizenztexte unverändert lassen.

## Fortlaufende zweisprachige Dokumentation

Alle Projektanleitungen, README-Dateien, Projektregeln und Dokumente in `docs/` fortlaufend **auf Deutsch und Englisch** pflegen. Die deutsche Fassung bleibt unter dem bisherigen Namen wie `README.md`. Die vollständige englische Fassung steht im selben Ordner unter `README.en.md` bzw. `NAME.en.md`. Beide Fassungen oben gegenseitig verlinken. Interne Links führen in der gewählten Sprache weiter.

- Neue Dokumente, Korrekturen und Ergänzungen in beiden Sprachen im selben Commit speichern. Vor dem Commit Links, Versionsstände, Datumsangaben, Befehle, Pfade, Testergebnisse und Zahlen abgleichen.
- Bei jeder Entwicklungsstufe beide Haupt-READMEs und die relevanten Unterlagen zu Entwicklungsgeschichte, Änderungschronik, Forschung, Benchmarks, Architektur, Roadmap und Umgebung aktualisieren. Änderungen an Funktionen, Version, Voraussetzungen, Installation, Konfiguration, Datenbank oder Tests im selben Commit dokumentieren.
- Erstinstallation und Update für XAMPP und IONOS getrennt beschreiben. Bei Änderungen am Upload die FileZilla-Dateiliste, zu erhaltende Serverdateien und gegebenenfalls Migrationsschritte aktualisieren.
- Neue Testergebnisse mit Datum, Version, Umgebung und Herkunft in die Entwicklungsgeschichte aufnehmen. Nutzerberichte und selbst durchgeführte Tests unterscheiden. Frühere offene Punkte nachvollziehbar abschließen, weiterhin offene Prüfungen benennen, fehlgeschlagene Ansätze erhalten und fehlende historische Daten kennzeichnen.
- Keine Zugangsdaten veröffentlichen. Lokale Benchmark-Rohdaten nur nach ausdrücklicher Freigabe veröffentlichen.
