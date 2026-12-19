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

## Dokumentation

- Anleitungen, READMEs, Projektregeln und `docs/` so kurz wie möglich halten. Details verlinken, Wiederholungen vermeiden.
- Deutsch (`NAME.md`) und Englisch (`NAME.en.md`) gemeinsam committen. Oben gegenseitig verlinken, intern in der gewählten Sprache bleiben. Links, Daten, Zahlen, Versionen, Pfade und Befehle prüfen.
- Je Entwicklungsstufe beide READMEs und betroffene Dokumente im selben Commit aktualisieren. Erstinstallation und Updates für XAMPP und IONOS trennen. FileZilla-Listen, zu erhaltende Dateien und Migrationen pflegen.
- Testergebnisse in der Entwicklungsgeschichte nach Datum, Version und Umgebung bündeln. Nutzerberichte und eigene Tests trennen. Fehlschläge, Lücken, offene und erledigte Prüfungen festhalten. Gleiche Screenshots nicht erneut protokollieren.
- Keine Zugangsdaten veröffentlichen. Lokale Benchmark-Rohdaten nur nach ausdrücklicher Freigabe veröffentlichen.
