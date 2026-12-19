# Roadmap

**Deutsch** · [English](ROADMAP.en.md)

## Stand 19.12.2026

- 0.9.9.3 ergänzt die seit 0.9.4 offenen Zusatzansagen, Ouvert-Anzeige und Reizwertprüfung für Null. Unter XAMPP bestanden alle 15 Module. Der Nutzer prüfte beide Auswahlwege. Beide [IONOS-Datenbanktests](DEVELOPMENT_HISTORY.md#ionos-datenbanktests-am-19122026) bestanden. Die IONOS-Testseite zeigt jetzt [Version 0.9.9.3](DEVELOPMENT_HISTORY.md#versionsprüfung-auf-der-ionos-testseite-am-19122026). Eine [Partie bis zur Abrechnung](DEVELOPMENT_HISTORY.md#spielabrechnung-auf-ionos-am-19122026) ist dokumentiert. Auf IONOS sind [15 von 22 Handansagen](DEVELOPMENT_HISTORY.md#handspielmenü-auf-ionos-am-19122026) im Screenshot erkennbar. Offen bleiben die übrigen 7 Einträge und das Menü nach Skataufnahme. Nullspiele werden weiterhin vollständig ausgespielt.
- 0.9.9.4 ist für automatische Trainingsserien ohne Animation mit 100, 1000 oder 10 000 Spielen, Elo, Erfolgsstatistik und Laufzeitmessung vorgesehen. Evolutionäre Optimierung folgt später.

## Ursprüngliche Planung und Zwischenstände

Stand 16.12.2026. Vorläufige Planung.

Abgeschlossen: Bot-Demonstration, Regelengine, Python-Abgleich, experimentelle MC32-Referenz und Benchmark-Infrastruktur.

Nächste Phase: 0.9.0 Modus Mensch gegen zwei Bots und verdeckte Karten; 0.9.1 interaktives Reizen; 0.9.2 Skataufnahme/Drücken; 0.9.3 Spielansage; 0.9.4 Kartenauswahl; 0.9.5 Bot-Züge; 0.9.6 Abrechnung; 0.9.7 strategische KI; 0.9.8 Monte Carlo; 0.9.9 Systemtests; 1.0.0 erste vollständig spielbare Version. Nummern können sich ändern.

Forschung parallel: Memory MC unabhängig validieren, stärkere Gegner, Reizselektion, adaptive und evolutionäre Verfahren, neue Hardware benchmarken.

0.9.0 implementiert, Abnahme ausstehend. Nächster Schritt: interaktives Reizen.

0.9.1 Kernfunktion implementiert; Browserabnahme, Sprachausgabe und wandernde Sprechblasen offen.

## 0.9.2 – Reizdialog

Reizfrage und Schaltflächen am menschlichen Spielerplatz, letzte Bot-Reizaktion am Bot-Sitz. 0.9.1 Screenshot bestätigt einen Reizzustand mit menschlicher Aktion; vollständige Abnahme offen. 0.9.2 ist eine zusätzliche UI-Stufe; Skataufnahme auf nächste Version verschoben. Browserprüfung und Sprachausgabe offen.

## 0.9.3 – Skataufnahme und Drücken

Mensch: Wahl Aufnahme/Hand, zwölf Karten bei Aufnahme, zwei eindeutige Karten serverseitig validiert und gespeichert. Bots: bestehende Bewertungs- und Drückheuristik, Handoption. Separate Sitzungsphase choice/discard/announce. Spielansage folgt in 0.9.4. Browser- und Systemabnahme ausstehend; Bot-Vorgang zunächst ohne Animation.

## 0.9.4 – Spielansage

Zwei Schaltflächen Zurück/Spielansage; separate Auswahlphase für sechs Grundspielarten, serverseitig validierte Auswahl und Speicherung. Reizwertprüfung, Zusatzansagen, Spielbeginn und Browserabnahme noch offen.

## 0.9.5 – Interaktives Ausspielen

Mensch und Bots spielen über SkatGame; serverseitiger Replay der Zugliste, CSRF, Partie-ID und Zugrevision, nur erlaubte Karten. Bots vorerst Zufallszüge. Stichanzeige und Augen, zehn Stiche; Null-Frühabbruch und Abrechnung noch offen. Browser- und Systemabnahme ausstehend.

## 0.9.7.0 – Partieabschluss (17.12.2026)

Mensch-Modus: automatischer Abschlussdialog nach zehn Stichen oder Einpassen, mit vorhandener SkatSettlement-Abrechnung, Spitzen/Grundwert/Faktor, Überreizung, Schneider/Schwarz, Augen inklusive Skat, Stichprotokoll und Spielpunkten. Neue Skatrunde verteilt neu und wechselt Geber. Skat beenden friert abgeschlossene Partie in Session ein; Ergebnis erneut aufrufbar. Dialog kann zur Zugprüfung geschlossen werden. Keine kumulierte Serienwertung, kein vorzeitiger Nullspielabbruch, keine erneute formale Regelvalidierung der bestehenden Abrechnung. Browser- und Systemabnahme ausstehend.

## 0.9.8.0 – Datenbankfundament (17.12.2026)

Lokale Zielumgebung MariaDB 11.8.10, 127.0.0.1:3307, PHP 8.3.37. SQL-Schema für Strategien, Spieler, Bot-Ratings, Partien mit JSON-Protokoll und Elo-Historie. Drei Zufallsbots mit initial 1000 Elo; Wiederinstallation soll Ratings erhalten. PDO-Verbindung mit privater Konfiguration außerhalb Webroot, lesender separater CLI-Test mit zwei logischen SQL-Abfragen, Budget 20 pro Verbindungsobjekt. Kein globaler Rate-Limiter, IONOS-Limits unbekannt. Keine Spielintegration, keine Live-Elo-Berechnung, Trainingsspeicherung und weitere Tabellen folgen. SQL-Import und lokale Abnahme noch nicht ausgeführt. GitHub Desktop bleibt Synchronisationsweg.
