# Entwicklungsgeschichte

**Deutsch** · [English](DEVELOPMENT_HISTORY.en.md)

Web Skat AI — ChatGPT / Dr. R. Urban. Stand 16.12.2026.

Ziel: autonome Programmierung unter menschlicher Aufsicht, adaptive Skat-KI und reproduzierbare Forschung. Live: https://netreal.de/skat-ai/.

## Chronologie

- 0.1: Kartenmodell, Verteilung, SVG-Karten, grafische Grundlage.
- 0.2: Regelengine, Stichlogik, drei Bots, Spielübersicht und Protokoll.
- 0.3: Quellcodekonventionen, Layout, Regler und Bedienung.
- 0.4: Reizen, Kartenbewertung, Sitzanzeigen, Sitzungspersistenz und grafische Verbesserungen.
- 0.5: Drücken, Spitzen und Spielwertberechnung.
- 0.6: Abrechnung, Sprachausgabe und Integrationstests.
- 0.7: unabhängige Python-Engine, PHP/Python-Abgleich, parallele Benchmarks, weitere UI-Verbesserungen; 0.7.15 Deutsch/Englisch.
- 0.8: Heuristik, Kartengedächtnis, Wahrscheinlichkeitsmodell, Monte Carlo, Parallelisierung und experimentelle Varianten. 0.8.8 selektive Benchmarks mit Export.
- 0.9: Mensch gegen zwei Bots geplant, noch nicht implementiert.

## Quellen und Grenzen

Rekonstruktion aus bisherigen Projektgesprächen und abrufbaren Commit-Metadaten. Einzelne frühe Entscheidungen und Testprotokolle sind nicht vollständig rekonstruiert. Siehe [Commit-Chronik](CHANGELOG.md), [Forschungsprotokoll](RESEARCH_LOG.md) und [Benchmarks](BENCHMARK_HISTORY.md). Keine Behauptung einer lückenlosen Historie.

## 0.9.0 – 16.12.2026

Separater Mensch-Modus mit serverseitiger Kartenverteilung, eigener Sitzungspartie, verdeckten Gegnerkarten und Skat, Sprachwahl und Kartengrößenregler. Bot-Partie bleibt separat erhalten. Reizen und Ausspielen noch nicht implementiert. Lokale Abnahme ausstehend.

Abnahme 0.9.0: Nutzer meldet am 16.12.2026 „alles in ordnung“. Funktionale Browserabnahme bestätigt; separate Sicherheitsprüfung nicht nachgewiesen.

## 0.9.1 – Interaktives Reizen

Serverseitige Reizzustandsmaschine, Bot-Limits, rotierender Geber, menschliche Aktionen, Reizprotokoll. Bot-Aktionen nach 1 s mittels POST/Redirect. Sprachausgabe und wandernde Sprechblasen noch offen. Abnahme ausstehend.

## 0.9.2 – Reizdialog

Reizfrage und Schaltflächen am menschlichen Spielerplatz, letzte Bot-Reizaktion am Bot-Sitz. 0.9.1 Screenshot bestätigt einen Reizzustand mit menschlicher Aktion; vollständige Abnahme offen. 0.9.2 ist eine zusätzliche UI-Stufe; Skataufnahme auf nächste Version verschoben. Browserprüfung und Sprachausgabe offen.

## 0.9.3 – Skataufnahme und Drücken

Mensch: Wahl Aufnahme/Hand, zwölf Karten bei Aufnahme, zwei eindeutige Karten serverseitig validiert und gespeichert. Bots: bestehende Bewertungs- und Drückheuristik, Handoption. Separate Sitzungsphase choice/discard/announce. Spielansage folgt in 0.9.4. Browser- und Systemabnahme ausstehend; Bot-Vorgang zunächst ohne Animation.

## 0.9.3.1 – Lesbarkeit beim Drücken

Browser-Screenshot bestätigt Erreichen der Drückphase, zeigt aber abgeschnittene Karten. Gerade, nach Farbe und Rang sortierte Rasteranordnung ohne Überlappung; bei schmalen Fenstern sechs Spalten. Browserabnahme offen.

## 0.9.3.2 – Automatisches Drücken

Zweite Kartenauswahl löst unmittelbar das serverseitig validierte Drücken aus; Bestätigungsschaltfläche durch Zähler ersetzt. Screenshot der Vorversion bestätigt Markierung und Auswahlzähler. Browserabnahme der Automatik offen.

## 0.9.3.3 – Meldung zur Spielansage

Nach dem Drücken oder der Handwahl erscheint am menschlichen Spielerplatz die Meldung „Zur Spielansage“. Browserabnahme offen; eigentliche Spielansage folgt separat.

## 0.9.3.4 – Zurück

Vor der Spielansage kann der Mensch zur Auswahl der zwölf Karten bzw. bei Handwahl zur Aufnahmeentscheidung zurückkehren. Browserabnahme offen.

## 0.9.4 – Spielansage

Zwei Schaltflächen Zurück/Spielansage; separate Auswahlphase für sechs Grundspielarten, serverseitig validierte Auswahl und Speicherung. Reizwertprüfung, Zusatzansagen, Spielbeginn und Browserabnahme noch offen.

## 0.9.4.1 – Handkartensortierung

Sortierung in allen menschlichen Spielphasen; bei Spielartwahl dynamische Trumpf- und Rangsortierung ohne Neuladen. Null mit eigener Rangfolge. Browserabnahme offen.

## 0.9.4.2 – Direkter Rücksprung

Zurück aus der Spielartwahl führt direkt zur Drückphase bzw. bei Hand zur Aufnahmeentscheidung statt zum Zwischenfenster. Browserabnahme offen.

## 0.9.4.3 – Spielartwahl ohne Zurück

Benutzerkorrektur: Zurück entfällt ausschließlich in der Spielartwahl, einschließlich serverseitigem Rücksprung. Vorheriges Fenster behält Zurück und Spielansage. Ersetzt 0.9.4.2; Browserabnahme offen.

## 0.9.4.4 – Sprachausgabe

Browser-Sprachausgabe für laufende Reizaktionen und menschliche Spielansage, Ton-Schalter, DE/EN, begrenztes Warten vor Bot-Aktion. Browser-Autoplay und Stimmen abhängig vom System; Bot-Spielansage und letzte Reizaktion bei Abschluss noch offen. Screenshot bestätigt menschliche Kreuzansage und Sortierung in Vorversion. Browserabnahme offen.

## 0.9.4.5 – Position des gedrückten Skats

Gedrückter Skat verdeckt und klein am Sitz des Alleinspielers (Mensch oder Bot); während Drückphase ausgeblendet. Unaufgenommener Skat bei Hand bleibt mittig. Browserabnahme offen.

## 0.9.4.6 – Skatstapel

Verdeckte Skatkarten am Alleinspieler überlappend und leicht versetzt, Breite 42 statt 27 Pixel. Browserabnahme offen.

## 0.9.4.7 – Lockere Kartenablage

Skatkarten nach Benutzervorlage überlappend und gegeneinander gedreht (-17/+14 Grad), Breite 46 Pixel. Originalgrafiken unverändert. Browserabnahme offen; Stichablage folgt mit Spielphase.

## 0.9.5 – Interaktives Ausspielen

Mensch und Bots spielen über SkatGame; serverseitiger Replay der Zugliste, CSRF, Partie-ID und Zugrevision, nur erlaubte Karten. Bots vorerst Zufallszüge. Stichanzeige und Augen, zehn Stiche; Null-Frühabbruch und Abrechnung noch offen. Browser- und Systemabnahme ausstehend.

## 0.9.5.1 – Spielzug zurück

Letzten menschlichen Zug samt nachfolgenden Bot-Zügen aus Zugliste entfernen; Replay stellt Karten, Stiche, Augen und Zugrecht wieder her. Mehrfach möglich, auch nach Spielende. Neue Partie-ID invalidiert alte automatische Anfragen. Zufallsbots können bei Wiederholung anders spielen. Browser- und Systemabnahme offen.

## 0.9.5.2 – Einzelzug zurück

Benutzerkorrektur: pro Rücksprung genau die letzte Karte eines beliebigen Spielers entfernen. Replay stellt Zustand wieder her; automatische Bot-Züge pausieren bis Fortsetzen oder menschlichem Zug. Browserabnahme offen.

## 0.9.5.3 – Vorwärts

Rückgängig gemachte Einzelzüge werden serverseitig auf einem LIFO-Stapel gespeichert und exakt wiederhergestellt. Beide Schaltflächen bleiben sichtbar und sind bei fehlenden Zügen deaktiviert. Navigation pausiert; ein neuer tatsächlicher Zug verwirft den Vorwärtsverlauf. Neue Partie löscht den Stapel. Browser- und Systemabnahme offen.

## 0.9.5.4 – Stichablage und Navigation

Richtungspfeile an Zurück/Vorwärts. Abgeschlossene Stiche als verdeckter symbolischer Dreikartenstapel links am Gewinner mit Stichanzahl; aktueller Stich mittig. Ablage aus Replay-Historie abgeleitet, daher bei Rück-/Vorwärtsnavigation aktualisiert. Keine Sammelanimation; Browserabnahme offen.

## 0.9.5.5 – Herkunftspfeile

Benutzerpräzisierung: Pfeile an ausgespielten Karten zeigen die Herkunft vom jeweiligen Sitz (Mensch unten, Bot 2 oben links, Bot 3 oben rechts). Navigation unverändert. Statische Pfeile, Browserabnahme offen.

## 0.9.5.6 – Kompakte Eckablage

Skat und gewonnene Stiche als kleine, nahezu deckungsgleiche Kartenstapel rechts am Spielerplatz, bei beiden Ablagen vertikal untereinander. Browserabnahme offen.

## 0.9.5.7 – Menschliche Eckablage

Skat und Stichstapel am menschlichen Sitz unten rechts verankert; Bot-Ablagen unverändert. Browserabnahme offen.

## 0.9.5.8 – Längere Herkunftspfeile

Herkunftspfeile entlang ihrer Achse um 45 Prozent gestreckt. Farbe und übrige Oberfläche unverändert. Browserabnahme offen.

## 0.9.5.9 – Vollständigen Stich anzeigen

Überschreiben der Anzeige des letzten abgeschlossenen Stichs entfernt. Drei Karten bleiben bis zum nächsten Zug sichtbar; Bot-Folgezug nach 2,5 Sekunden. Stichstapel zählt bereits abgeschlossene Stiche. Browserabnahme offen.

## 0.9.5.10 – Stichgewinner hervorheben

Stichgewinner-Meldung goldgelb mit dunkler Fettschrift; übrige Meldungen unverändert. Browserabnahme offen.

## 0.9.5.11 – Letzter Stich

Menschlich gewonnene Stiche sofort aus Tischmitte entfernen. Dialog Letzter Stich zeigt drei Karten, Spieler, Gewinner und Augen aus aktueller Replay-Historie. Automatischer Bot-Zug wartet bei offenem Dialog. Browserabnahme offen.

## 0.9.6.0 – Asynchroner Mensch-Modus

Fetch POST mit X-Skat-Async, JSON-Hülle um serverseitig gerenderte HTML-Ansicht. Main-Bereich wird ohne Dokumentnavigation ersetzt; externe human.js initialisiert Interaktionen und verwaltet Timer, verhindert parallele POSTs. Fehler führen zu GET-Reload ohne POST-Wiederholung. Noch keine feingranulare DOM-Aktualisierung oder reine Zustands-API. Browser-/Systemabnahme offen.

## 0.9.6.1 – AJAX-Fehlerkorrektur

Lokale Abnahme 0.9.6.0 meldete Verbindungsfehler. Im Quellcode gefunden: Formularfelder namens action können form.action verdecken und falsche Fetch-URL erzeugen. Ziel aus getAttribute auflösen, JSON-Content-Type prüfen und konkrete Fehler anzeigen. Ursache des beobachteten Fehlers noch nicht durch Browser-Netzwerkprotokoll bestätigt. Erneute Abnahme offen.

## 0.9.6.2 – Reizgewinner hervorheben

Alleinspieler im Mensch-Modus nach Abschluss des Reizens mit goldener Sitzumrandung, kräftigem goldfarbenem Namen und Stern dauerhaft kennzeichnen. Bei eingepasstem Spiel keine Markierung. Browserabnahme offen.

## 0.9.6.3 – Spielart dauerhaft anzeigen

Angesagte Spielart inklusive Hand-Zusatz am Sitz des Alleinspielers und in der Spielübersicht anzeigen. Deutsche und englische Bezeichnung. Anzeige bleibt bei Zugnavigation bestehen. Browserabnahme offen.

## 0.9.6.4 – Größere ausgespielte Karten

Karten im aktuellen Stich von 82 auf 110 CSS-Pixel Breite vergrößert; Mindesthöhe des Stichbereichs auf 165 Pixel angepasst. Browserabnahme offen.

## 0.9.6.5 – Parallele Stichkarten

Ausgespielte Karten gerade und parallel in einer Reihe, 14 Pixel Abstand, keine Drehung oder Überlappung. Breite 110 Pixel und Herkunftspfeile unverändert. Browserabnahme offen.

## 0.9.7.0 – Partieabschluss (17.12.2026)

Mensch-Modus: automatischer Abschlussdialog nach zehn Stichen oder Einpassen, mit vorhandener SkatSettlement-Abrechnung, Spitzen/Grundwert/Faktor, Überreizung, Schneider/Schwarz, Augen inklusive Skat, Stichprotokoll und Spielpunkten. Neue Skatrunde verteilt neu und wechselt Geber. Skat beenden friert abgeschlossene Partie in Session ein; Ergebnis erneut aufrufbar. Dialog kann zur Zugprüfung geschlossen werden. Keine kumulierte Serienwertung, kein vorzeitiger Nullspielabbruch, keine erneute formale Regelvalidierung der bestehenden Abrechnung. Browser- und Systemabnahme ausstehend.

## 0.9.7.1 – Alleinspieler-Stern

Goldene Sitzumrandung und zusätzliche Hervorhebung des Spielernamens entfernt; großer goldener Stern (32 CSS-Pixel) hinter dem Namen kennzeichnet den Alleinspieler. Spielart und aktive Zuganzeige bleiben erhalten. Browserabnahme offen.

## 0.9.7.2 – Lange Herkunftspfeile

Mensch-Modus: kurze Textpfeile durch SVG-Linien mit Pfeilspitzen von Handbereich zur jeweiligen ausgespielten Karte ersetzt. Geometrie, Strichbreite und Spielerfarben wie Bot-Modus; alle sichtbaren Stichkarten behalten ihre Pfeile. Neu berechnet bei AJAX-Ansicht und Größenänderungen. Browserabnahme offen.

## 0.9.7.3 – Sichtbare Spielzüge

Sofortiges Ausblenden menschlich gewonnener Stiche entfernt. Bot-Züge mit 1,8 Sekunden Abstand, vollständiger Stich mindestens 3 Sekunden im normalen Ablauf. Menschlicher Folgezug während Anzeige gesperrt; menschlich gewonnene Stiche anschließend aus Mitte entfernt. Ergebnisdialog nach letztem Stich verzögert. Pausierte Zugnavigation behält Stich sichtbar. Browserabnahme offen.

## 0.9.7.4 – Kombinierte Meldung

Stichgewinner und Spielart/Zugstatus in einem Fenster am menschlichen Sitz zusammengeführt. Bei abgeschlossenem Stich goldgelb, nach Abräumen menschlich gewonnenen Stichs normaler Status. Keine Änderung der Abrechnung oder Zugzeiten. Browserabnahme offen.

## 0.9.7.5 – Leicht überlappende Stichkarten

Parallele Karten im Mensch-Modus mit 18 CSS-Pixeln Überlappung statt 14 Pixeln Abstand. Kartengröße, Reihenfolge und dynamisch berechnete Herkunftspfeile unverändert. Browserabnahme offen.

## 0.9.7.6 – Kleine Bot-Köpfe

Stilisierte Roboterköpfe (25 CSS-Pixel) neben Bot-Namen in beiden Spielmodi. Farben entsprechend Herkunftspfeilen: Bot 1 blau, Bot 2 orange, Bot 3 violett. CSS-Pseudoelement bleibt bei dynamischer Namensaktualisierung erhalten; Mensch ohne Bot-Symbol. Keine externen Grafikdateien. Browserabnahme offen.

## 0.9.7.7 – Spielprotokoll als JSON

Reizprotokoll im Mensch-Modus durch Spielprotokoll mit Reizverlauf, Zugliste und JSON-Download ersetzt; Download auch im Abschlussdialog. Schema web-skat-ai/human-game-protocol, Version 1, mit stabiler zufälliger Partie-ID, Programmversion, UTC-Exportzeit, Positionen, Vertrag, Stichverlauf, Augen und Abrechnung. Erst nach Spielende vollständige Verteilungen, Skat, Bot-Reizgrenzen und legaler Kartenraum je Zug aus Replay exportieren. Während der Partie nur öffentlicher Verlauf und eigene Hand. Ursprüngliche Verteilung wird vor Skataufnahme gespeichert; bei nicht sicher rekonstruierbaren Altpartien null. Keine Sitzungstoken oder Zugangsdaten im Export. Aktiver Zugverlauf, keine verworfenen Varianten. Browser- und Systemabnahme ausstehend.

## 0.9.8.0 – Datenbankfundament (17.12.2026)

Lokale Zielumgebung MariaDB 11.8.10, 127.0.0.1:3307, PHP 8.3.37. SQL-Schema für Strategien, Spieler, Bot-Ratings, Partien mit JSON-Protokoll und Elo-Historie. Drei Zufallsbots mit initial 1000 Elo; Wiederinstallation soll Ratings erhalten. PDO-Verbindung mit privater Konfiguration außerhalb Webroot, lesender separater CLI-Test mit zwei logischen SQL-Abfragen, Budget 20 pro Verbindungsobjekt. Kein globaler Rate-Limiter, IONOS-Limits unbekannt. Keine Spielintegration, keine Live-Elo-Berechnung, Trainingsspeicherung und weitere Tabellen folgen. SQL-Import und lokale Abnahme noch nicht ausgeführt. GitHub Desktop bleibt Synchronisationsweg.

## 0.9.8.1 – Elo-Anzeige (17.12.2026)

Lokale Abnahme 0.9.8.0 durch Benutzer per Screenshot bestätigt: MariaDB 11.8.10, Port 3307, Wartungsmodus 0, drei Bots mit Elo 1000 und null Partien, CLI-Test ok=true, zwei logische Abfragen bei Budget 20. Benutzer skat_ai lokal mit datenbankspezifischen Rechten eingerichtet; private Konfiguration außerhalb htdocs. Neue lesende Elo-Anzeige in beiden Spielmodi: eine gebündelte SELECT-Abfrage je Partie und Modus, Snapshot in PHP-Session, keine erneute Abfrage je Spielzug oder Reload derselben Partie. Bei fehlender Verbindung Elo – statt erfundener Werte, Spiel bleibt verfügbar. Keine Ratingänderung oder Partienspeicherung implementiert. Browserabnahme 0.9.8.1 ausstehend; globales Anfrage- und Verbindungslimit sowie IONOS-Vertragsgrenzen weiterhin offen.

## 0.9.8.2 – Partienspeicherung (18.12.2026)

Browserabnahme der Elo-Anzeige 0.9.8.1 durch Benutzerscreenshot für alle drei Bots (je 1000) bestätigt. Archivierung in bestehende Tabelle games: mode bezeichnet bot/human, Spielart steht im JSON-Vertrag (contract.mode), declarer enthält einen nullbasierten Sitzindex; score sind die Spielpunkte des Alleinspielers. Eingepasste Runden und manuelle Simulationen ohne Reizen haben keinen Abrechnungswert (SQL NULL); keine Elo-Updates. Bot-Simulationen sind bei Erzeugung serverseitig abgeschlossen und werden unabhängig von der Wiedergabe gespeichert. Im Mensch-Modus erfolgt der Abschluss beim Klick auf Skat beenden oder Neue Partie nach einem vollständigen Spiel bzw. Einpassen; vorher bleibt Rückspulen möglich und es wird nichts geschrieben. Vorhandenes JSON-Downloadformat wird auch für die Speicherung verwendet. Bei Fehler behält der Mensch-Modus den Spielstand, Wiederholen oder ausdrücklich ohne Speicherung fortfahren möglich.

Ein stabiler Primärschlüssel mit INSERT ... ON DUPLICATE KEY UPDATE id=id schützt vor Dubletten und Überschreiben; Sessionstatus unterdrückt wiederholte Zugriffe bei Reload. Ein logischer Schreibzugriff pro erfolgreicher Archivierung zusätzlich zum einmaligen Elo-SELECT, kein SQL je Spielzug. Bewusste Wiederholungen nach Fehlern sind zusätzliche Zugriffe.

SQL-Schema unverändert. INSERT- und UPDATE-Rechte auf games erforderlich. Standardmäßig sind Schreibzugriffe nur auf dem lokalen Windows-Loopback erlaubt; IONOS-Freigabe via enable_game_writes=true in privater Konfiguration erst nach Prüfung des globalen Limits. Kein globaler Rate-Limiter. Speicherlogik-Test mit simuliertem Schreiber ergänzt; Statische Token- und Klammerprüfung der geänderten PHP-Dateien durchgeführt; PHP und MariaDB in der Assistenzumgebung nicht verfügbar, Ausführung und Browser-/SQL-Abnahme unter XAMPP ausstehend.

## 0.9.8.3 – Spieltisch nach Spielende (18.12.2026)

Benutzerscreenshot bestätigt zwei unterschiedliche gespeicherte Bot-Partien in MariaDB (0.9.8.2); Duplikat- und Mensch-Speichertest noch offen. Im Mensch-Modus den letzten Stich wie bisher drei Sekunden ansehen, danach beim Öffnen der Spielabrechnung Karten und Herkunftspfeile aus der Tischmitte entfernen. Bei bereits bestätigter Partie Tischmitte sofort leer; Anzeige von Spielende, Ergebnis, Letzter-Stich-Dialog und Spielprotokoll bleiben erhalten. Keine Änderung der Spielregeln oder SQL-Speicherlogik. JavaScript-Logik mit simuliertem DOM getestet; lokale Browserabnahme ausstehend.

## 0.9.8.4 – Stichablage Bot 2 (18.12.2026)

Im Mensch-Modus den Stichstapel von Bot 2 (seat1) oben links statt rechts anzeigen; mit und ohne gedrückten Skat gleicher Abstand zur Oberkante. Skat bleibt rechts; Ablagen von Mensch und Bot 3 unverändert. Selektor und CSS-Kaskade statisch geprüft; lokale Sichtprüfung ausstehend.

## 0.9.8.5 – Zwei Bot-Namen im Mensch-Modus (18.12.2026)

Linker Gegner (Sitz 1) ist Bot 1, rechter Gegner (Sitz 2) Bot 2. Skat und Stichstapel links oben beim linken Gegner, bei beiden Ablagen übereinander. Namen in Tisch, Reizen, Ansagen, Abrechnung, Stichprotokoll und JSON vereinheitlicht. Elo-Zuordnung zu bot-1 und bot-2; neuer JSON-Schlüssel playerCodes ordnet Sitzindizes den Datenbankcodes zu. Alte archivierte Partien bleiben unverändert, Bot-vs-Bot behält drei Bots. JS-Sprachausgabe mit simuliertem DOM sowie PHP-Namenszuordnung und CSS statisch geprüft; lokale Sichtprüfung ausstehend.

## 0.9.9.0 – Dynamische Bot-Elo (18.12.2026)

Benutzerscreenshot zu 0.9.8.5 bestätigt eine Mensch-Partie neben zwei Bot-Partien in games. Neue Team-Elo mit K = 32 und hälftiger Aufteilung für die Gegenspieler. In der Assistenzumgebung wurden JS-Syntax und Anzeige mit simuliertem DOM, PHP-Token und Klammern sowie 10.000 unabhängige Kontrollrechnungen geprüft. PHP- und MariaDB-Laufzeittests sowie Browserabnahme stehen aus.

## 0.9.9.1 – IONOS-Systemtest (18.12.2026)

IONOS-Prüfung vorbereitet. PHP-Token, Klammerung und Reihenfolge der Zugangs- und Testschritte statisch geprüft. PHP- und MariaDB-Laufzeittests, lokale Elo-Abnahme sowie IONOS-Installation und Vertragslimits offen. Keine Änderung der Live-Demo.

## 0.9.9.2 – IONOS-Anmeldung (18.12.2026)

Benutzerscreenshots bestätigen die lokalen Tests und die Elo-Aktualisierung nach zwei Partien. Der IONOS-CLI-Lesetest lieferte drei Bots mit je 1000 Elo. Der Webtest antwortete mit 404, da die ursprüngliche Prüfung ausschließlich REMOTE_USER auswertete. Die Diagnose zeigte REDIRECT_REMOTE_USER. Anpassung statisch geprüft, PHP-Laufzeittest der neuen Fassung und Webabnahme offen.

### Webabnahme auf IONOS (18.12.2026)

Nach dem Update auf 0.9.9.2 öffnete sich die geschützte Testseite. Dr. R. Urban bestätigte beide Ergebnisse per Screenshot.

| Prüfung | Ergebnis | Laufzeit | Logische SQL-Abfragen |
|---|---|---:|---:|
| Lesetest | 5 von 5 InnoDB-Tabellen, drei Bots mit je 1000 Elo | 16 ms | 3 von 20 |
| Elo-Test | Elo, Statistik, Dublettenschutz und Rollback bestanden | 34,2 ms | 17 von 20 |

Damit ist der 404-Fehler für die getestete Anmeldung behoben. Der Elo-Test nutzte temporäre Tabellen. Dauerhafte Schreibrechte auf IONOS und die vertraglichen Lastgrenzen bleiben ungeprüft.

Die [Installationsanleitung](../README.md#installation) beschreibt die getrennten Umgebungen und das [Update mit FileZilla](../README.md#update-mit-filezilla).

## Lokale Abnahme 0.9.9.2 vom 18.12.2026

Dr. R. Urban meldete unter Windows/XAMPP 14 von 14 bestandene Module. Nach Korrektur der privaten Konfiguration bestätigte er die Browseranzeige. Die gemeldeten MariaDB-Ausgaben zeigten zunächst zwei, danach drei gewertete Partien je Bot. Die Elo-Summe betrug jeweils 3000. Der beobachtete Zuwachs passt zu einer einmaligen Wertung. Die Anzahl der manuellen Seitenaktualisierungen wurde nicht separat bestätigt.

## 0.9.9.3 – Spielansagen vom 19.12.2026

Ein Screenshot zeigte nur die sechs Grundspiele. Die vorhandene Abrechnung konnte Zusatzansagen bereits verarbeiten, aber die Auswahl fehlte und der angezeigte Faktor berücksichtigte die Ansagen nicht. Spielauswahl, Bot-Entscheidung, offene Hände, Sprachausgabetext, Abrechnung und Protokoll wurden verbunden. Der Wunsch nach vollständigen Spielansagen erhält Vorrang vor den Trainingsserien.

**Von ChatGPT in einer isolierten Linux-Umgebung ausgeführt** mit PHP 8.4.28 und Python 3.13.5.

- 15 von 15 vollständigen CLI-Testmodulen bestanden. Der PHP/Python-Abgleich umfasste 300 Spiele und 9000 Züge. PHP-Syntax und JavaScript-Syntax der geänderten Dateien geprüft.
- Über den lokalen PHP-Webserver nach vorgegebenem Reizabschluss alle 29 Varianten mit je 30 Karten bis zum Abschluss gespielt. Ansage, Handstatus und Abrechnung im JSON geprüft. 58 ungültige Kombinationen sowie Null ouvert Hand bei Reizwert 60 wurden mit HTTP 400 abgewiesen.
- Chromium mit Playwright prüfte die Auswahl nach Aufnahme und bei Handspiel, deutsche und englische Anzeigen sowie einen offenen Bot-Alleinspieler bei verdeckter zweiter Bot-Hand. Der HTTP-Test prüfte auch den Kartenbestand nach Zurück und Vorwärts. Der erste Browserstart scheiterte am fehlenden Chromium-Programm. Die Wiederholung mit Chromiums Headless Shell gelang.
- Die SQL-Schreiblogik wurde mit simuliertem Schreiber getestet. Keine Verbindung zu einer produktiven Datenbank. Die praktische Abnahme dieser Version unter XAMPP/PHP 8.3 und auf IONOS steht aus. Die Tonwiedergabe wurde nicht akustisch geprüft.

### Abnahme von 0.9.9.3 am 19.12.2026

Screenshots und Berichte von Dr. R. Urban

- **XAMPP** bestand 15/15 Module in 6,054 s. Nach Skataufnahme waren bei Reizwert 20 alle 7 Ansagen sichtbar. Das Handmenü war teilweise sichtbar.
- **IONOS** zeigte zunächst 0.9.9.2, dann 0.9.9.3. Nach 10 Stichen stand es 86 zu 34 (73 + 13 gegen 20 + 14). Die angezeigten +18 sind ohne Ansage und Reizwert nicht nachprüfbar.
- **Offen auf IONOS** sind 7 von 22 Handansagen und das Menü nach Skataufnahme.

Beide IONOS-Datenbanktests bestanden mit PHP 8.3.38, PDO MySQL und MariaDB 11.8.10. Die damalige Spielversion ist unbekannt.

| Test | Ergebnis | Dauer | SQL-Abfragen |
|---|---|---:|---:|
| Lesen | JSON, 5/5 InnoDB-Tabellen, 3 Bots mit je 1000 Elo | 9,5 ms | 3/20 |
| Elo | Statistik, Dublettenschutz und Rollback in temporären Tabellen | 32,2 ms | 17/20 |

Dauerhafte Schreibrechte und Lastgrenzen bleiben ungeprüft.

## 0.9.9.4 (19.12.2026)

Eigentest unter Linux mit PHP 8.4.28. 16/16 Module und 29 Spielvarianten über HTTP bestanden. Chromium prüfte Deutsch und Englisch, Pause, Neuladen, Fortsetzen und JSON-Export. Veraltete Anfragen wurden abgewiesen.

Die Screenshots des Nutzers zeigen 63 Allein- und 37 Gegenspielsiege bei 100 Spielen sowie 6845 und 3155 bei 10 000 Spielen. Siegquoten und Elo-Summe (3000) stimmen in beiden Serien. XAMPP-Volltest und IONOS-Prüfung bleiben offen.

## 0.9.9.5 (19.12.2026)

Eigentest unter Linux mit PHP 8.4.28. 17/17 Module, 29 Spielvarianten über HTTP und beide Modi mit je 100 000 Spielen bestanden. Chromium prüfte Pause, Fortsetzen, Sprachwechsel und JSON.

Nutzer-Screenshot zum Strategievergleich mit 100 000 Spielen in 109,23 s. A gewann 44,30 %, B 56,99 %. XAMPP-Volltest und IONOS-Prüfung bleiben offen.

## 0.9.9.6 (19.12.2026)

Eigentest unter Linux mit PHP 8.4.28. 17/17 Module, je 50 000 Spiele in beiden Modi und Export der alten Serie bestanden. Größere Serien wurden abgewiesen. XAMPP und IONOS stehen aus.

## 0.9.9.7 (19.12.2026)

Eigentest unter Linux mit PHP 8.4.28. 18/18 Module, 29 Varianten über HTTP und beide Trainingsmodi mit je 50 000 Spielen bestanden. Je 1000 vorgegebene Grand- und Nullpartien prüften den Spielablauf. Chromium prüfte Deutsch und Englisch, Pause, Fortsetzen und den JSON-Export alter und neuer Serien.

Ein Test zum Nachspiel hatte die Sitzfolge vertauscht. Nach Korrektur der Testdaten bestanden die Prüfungen. [Spielstärke und Grenzen](BENCHMARK_HISTORY.md#0997-19122026). XAMPP und IONOS stehen aus.

## 0.9.9.8 (19.12.2026)

Eigentest unter Linux mit PHP 8.4.28. 18/18 Module, 29 Varianten über HTTP und beide Trainingsmodi mit je 50 000 Spielen bestanden. Taktik 2 stimmte bei 45 000 Zügen mit 0.9.9.7 überein. Je 1000 Grand- und Nullpartien verliefen mit beiden Taktiken identisch. Chromium prüfte Deutsch und Englisch, Pause, Fortsetzen und den JSON-Export alter und neuer Serien. [Spielstärke](BENCHMARK_HISTORY.md#0998-19122026). XAMPP und IONOS stehen aus.

Nutzer-Screenshot mit 25 000 Paaren. Taktik 2 gewann 42,16 %, Taktik 3 gewann 46,59 %. Alle 1107 zusätzlichen Siege entfielen auf das Gegenspiel.

## 0.9.9.9 (19.12.2026)

Eigentest unter Linux mit PHP 8.4.28. Alle 18 Module und je 20 000 Spiele in beiden Trainingsmodi bestanden. Nach Korrektur des Browserpfads im Testskript bestätigte Chromium 10 000 Paare, das Fortsetzen einer 50 000er-Serie und den JSON-Export älterer Ergebnisse. XAMPP und IONOS stehen aus.

## 0.9.9.10 (20.12.2026)

Eigentest unter Linux mit PHP 8.4.28. Nach Ergänzung fehlender Stichdaten in einem Test bestanden alle 18 Module und 29 Spielvarianten über HTTP. Taktik 3 stimmte bei 45 000 Zügen mit 0.9.9.9 überein. Beide Trainingsmodi liefen mit je 20 000 und 50 000 Spielen. Der [Strategievergleich](BENCHMARK_HISTORY.md#09910-20122026) lieferte in Training und CLI dieselben Ergebnisse.

Chromium prüfte Deutsch und Englisch, Rollenquoten, Pause, Fortsetzen und den JSON-Export alter und neuer Serien. XAMPP und IONOS stehen aus.

Nutzer-Screenshot vom 20.12.2026 mit 25 000 Paaren. Taktik 3 gewann 45,08 %, Taktik 4 gewann 46,69 %. Alle 403 zusätzlichen Siege entfielen auf das Alleinspiel.

## 0.9.9.11 (20.12.2026)

Eigentest unter Linux mit PHP 8.4.28. 18 Module, 29 Spielvarianten über HTTP und alle drei Trainingsmodi mit je 20 000 und 50 000 Runden bestanden. Die Referenz stimmte bei 7500 Blättern mit 0.9.9.10 überein. Laufende und neue Reizungen wurden bis zum Spielende geprüft. Chromium bestätigte beide Sprachen, Pause, Fortsetzen und JSON-Export. [Ergebnisse](BENCHMARK_HISTORY.md#09911-20122026). XAMPP und IONOS stehen aus.

Nutzer-Screenshots vom 20.12.2026 mit je 10 000 Paaren. Im Strategievergleich gewann Taktik 3 insgesamt 42,37 %, Taktik 4 gewann 44,11 %. Im Reizvergleich stiegen die Punkte je Gebung von 1,52 auf 4,00 und die Alleinspielquote von 69,10 % auf 81,57 %.

## 0.9.9.12 (20.12.2026)

Eigentest unter Linux mit PHP 8.4.28. Ein Test erwartete für neue Partien noch das Ausspiel von Taktik 4. Er prüft jetzt beide Taktiken getrennt. Alle 18 Module und 29 Spielvarianten über HTTP bestanden. Alle vier Trainingsmodi liefen mit 20 000 und 50 000 Spielen bzw. Runden. Die bisherigen Vergleiche blieben bei gleichem Seed reproduzierbar. [Gegenspielvergleich](BENCHMARK_HISTORY.md#09912-20122026)

Chromium bestätigte beide Sprachen, Pause, Fortsetzen und JSON-Export einschließlich früherer Serien. Nach Korrektur des Zahlenumbruchs blieb die Siegzahl auch bei 320 Pixeln in einer Zeile. XAMPP und IONOS stehen aus.

Nutzer-Screenshot vom 20.12.2026 mit 10 000 Paaren im Gegenspielvergleich. Taktik 4 gewann 1952 Spiele (19,52 %), Taktik 5 gewann 2359 (23,59 %). Das entspricht 407 zusätzlichen Siegen.

## 0.9.9.13 (20.12.2026)

Eigentest unter Linux mit PHP 8.4.28. Ein neuer Test prüft die Vorhand jetzt am ersten Zug, da der Spielzustand kein Geberfeld enthält. Alle 18 Module, 66 Paarpositionen und 29 Spielvarianten über HTTP bestanden. Die Referenz stimmte bei 7500 Blättern mit dem Original überein. Alle fünf Trainingsmodi liefen mit 20 000 und 50 000 Spielen bzw. Runden. [Drückvergleich](BENCHMARK_HISTORY.md#09913-20122026)

Chromium bestätigte beide Sprachen, Pause, Fortsetzen und den JSON-Export alter und neuer Serien.

Nutzerberichte vom 20.12.2026. Beim lokalen Drückvergleich mit 10 000 Paaren stiegen die Siege von 7606 auf 8141 (+5,35 Prozentpunkte). Auf IONOS bestanden Lesetest und temporärer Elo-Test mit 3 bzw. 17 SQL-Abfragen. Der Drückvergleich mit 500 Paaren ergab 365 und 401 Siege. Die Mensch-Partie lief bis zur Abrechnung. Gewünscht wurde dasselbe Fenster bei drei Bots.

## 0.9.9.14 (20.12.2026)

Eigentest unter Linux mit PHP 8.4.28. Alle 19 Module und 29 Spielvarianten über HTTP bestanden. Chromium prüfte Deutsch und Englisch, Automatik und Einzelschritte, Einpassen, Überreizen, JSON-Export, erneutes Öffnen und eine neue Runde. Der Test mit zwei Tabs bestand nach Umstellung des Testskripts auf einen gemeinsamen Browserkontext. Das Update wurde lokal auf das Paket 0.9.9.13 angewendet. Abnahme auf XAMPP und IONOS offen.

Die öffentliche Version 0.9.9.14 wurde anschließend auf netreal.de geprüft. Das Ergebnisfenster zeigte zehn Stiche und 14 Skataugen. Die dauerhafte Speicherung war deaktiviert.

## 0.9.9.15 (25.12.2026)

Eigentest unter Linux mit PHP 8.4.28 ohne PDO. 19 Module, 29 Spielvarianten über HTTP, neun Bot-Szenarien in Chromium und ein Training über 100 Spiele bestanden. Nach dem Ordnerwechsel musste der externe Testaufbau den neuen Pfad verwenden. Apache sperrte Testdateien mit HTTP 403. Bei 120 parallelen Aufrufen für 40 verschiedene Partien entstanden 40 Wertungen. Wiederaufnahme nach simuliertem Abbruch bestanden. XAMPP und IONOS stehen aus.

## 0.9.9.16 (26.12.2026)

Linux, PHP 8.4.28 ohne PDO. Alle 20 Module bestanden. Drei gleichzeitige Anfragen für zwei freie Plätze ergaben zwei Beitritte. Neuladen, verdeckte Karten, ungültige Züge und veraltete Anfragen geprüft. Der erste Browserlauf benötigte eine Anpassung des Testskripts an die Sicherheitsrichtlinie. Bei drei Menschen blockierten sich zunächst zeitgleiche Zusagen zur nächsten Runde. Nach Korrektur bestanden beide Spielarten in getrennten Chromium-Sitzungen bis zur nächsten Runde. XAMPP, Firefox und IONOS stehen aus.

## 0.9.9.17 (26.12.2026)

Linux mit PHP 8.4.28 und Chromium. 20 Testmodule bestanden. Dialog auf Deutsch und Englisch, Abbrechen, Escape und Breiten von 320, 375, 390 und 1200 Pixeln geprüft. Beide Angebote führten bis zur nächsten Runde. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.18 (26.12.2026)

Linux mit PHP 8.4.28 und Chromium. 20 Testmodule bestanden. Leere Liste, neue und zurückgezogene Angebote, doppelte Namen, Tischwechsel, Abbrechen und beide Spielvarianten bis zur nächsten Runde geprüft. Der Dialog passt auf 320 Pixel Breite. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.19 (26.12.2026)

Linux mit PHP 8.4.28 und Chromium. Alle 20 Testmodule bestanden. Beide Online-Varianten vom Warten bis zur nächsten Runde geprüft, ebenso Tisch verlassen und Abbrechen, letzter Stich sowie Trainingsneustart. Die Spalte Gesamtaugen wurde verbreitert und bei 375 Pixeln erneut geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.20 (26.12.2026)

Linux mit PHP 8.4.28 und Chromium. Alle 20 Testmodule bestanden. Direkte Rückkehr nach Rücknahme in beiden Varianten bestätigt, auch mit einem Gast am Dreiertisch. Gäste können das Angebot nicht zurückziehen. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.21 (26.12.2026)

Linux mit PHP 8.4.28 und Chromium. Alle 20 Testmodule bestanden. Die Kopfzeile ragte zunächst einen Pixel über den Rand. Nach der Korrektur beide Spielmodi bei 320, 375, 1024 und 1440 Pixeln Breite erfolgreich geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.22 (26.12.2026)

Linux mit PHP 8.4.28 und Chromium. Alle 20 Testmodule bestanden. Beide Online-Varianten mit 20 Zeichen langen Namen bei 320, 375 und 1440 Pixeln geprüft. Die direkte Rückkehr nach Rücknahme funktioniert. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.23 (26.12.2026)

Linux mit PHP 8.4.28 und Chromium. Alle 20 Testmodule bestanden. Nach einem Zug im Mensch-Modus fehlte zunächst die Markierung. Nach der Korrektur beide Seitenleisten und die Lobby mit Angebot, Beitritt, Rücknahme und reduzierter Bewegung geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.24 (26.12.2026)

Linux mit PHP 8.4.28 und Chromium. Alle 20 Testmodule bestanden. Zentrierung bei 320 und 1440 Pixeln in beiden Varianten geprüft. Nach Spielstart oder Rückkehr zur Lobby erscheinen Kopf- und Fußzeile wieder. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.25 (26.12.2026)

Linux mit PHP 8.4.28 und Chromium. Alle 20 Testmodule bestanden. Beide Online-Varianten bei 320 und 1440 Pixeln geprüft, einschließlich Tischvorschau, Spielstart und Rücknahme. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.26 (26.12.2026)

Linux mit PHP 8.4.28 und Chromium. Alle 21 Testmodule bestanden. Zwei und drei Browserprofile mit simulierten Geräten. Text, Neuladen, Zugwechsel, Zugriffsschutz, Löschen, Ablehnen, Zustimmung, Medienfreigabe, SDP-Austausch, Stummschalten und Auflegen geprüft. Medienempfang lief ohne nutzbare ICE-Adressen in ein Zeitlimit. Echte Bild- und Tonübertragung, Vorlesen, Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.27 (26.12.2026)

Linux mit PHP 8.4.28 und Chromium. Alle 21 Testmodule bestanden. Grenzwerte bei 119, 120, 299 und 300 Sekunden geprüft. In beiden Online-Varianten mit simulierten Zeitstempeln Countdown, Chat, Neuladen, Zug, Rückkehr zur Lobby und Löschen der Dateien geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.28 (26.12.2026)

Linux mit PHP 8.4.28 und Chromium. Alle 21 Testmodule bestanden. Chat und Spieltisch für beide Besetzungen bei acht Breiten von 320 bis 1440 Pixeln geprüft, einschließlich 899 und 900 Pixeln. Videoflächen simuliert. Echte Medienübertragung, Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.29 (26.12.2026)

Linux mit PHP 8.4.28 und Chromium. Alle 21 Testmodule bestanden. Neue Chatleiste und Spielerplätze für beide Besetzungen bei acht Breiten von 320 bis 1440 Pixeln geprüft, einschließlich 899 und 900 Pixeln. Ersten Stich mit drei Browserprofilen gespielt. Videoflächen simuliert. Echte Medienübertragung, Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.30 (26.12.2026)

Linux mit PHP 8.4.28 und Chromium. Alle 21 Testmodule bestanden. Mit simulierter Sprachausgabe Reizen und ersten Stich in drei Browserprofilen auf Deutsch und Englisch geprüft. Zwei simulierte Botzüge, Tonwechsel und Neuladen ohne Wiederholung. Keine Stimme im Testbrowser. Hörprobe, Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.31 (26.12.2026)

Linux mit PHP 8.4.28 und Chromium. Alle 21 Testmodule bestanden. Beschriftung und Schaltzustand vor und nach beiden Klicks auf Deutsch und Englisch geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.32 (26.12.2026)

Linux mit PHP 8.4.28 und Chromium. Alle 21 Testmodule bestanden. Reihenfolge und Moduswechsel bei 320, 375, 1024 und 1440 Pixeln auf Deutsch und Englisch geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.33 (26.12.2026)

Linux mit PHP 8.4.28 und Chromium. Alle 21 Testmodule bestanden. Drei Sitzungen, doppelter Tab, Gäste, Spielernamen, Bot-Ausschluss, Tischende, simulierten Zeitablauf und CSRF geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.34 (26.12.2026)

Linux mit PHP 8.4.28 und Chromium. Alle 21 Testmodule bestanden. Erster Tastaturtest beim Rundenwechsel fehlgeschlagen. Nach Fokuskorrektur und Warten auf die aktualisierte Ansicht beide Spielmodi bei 320 und 1440 Pixeln mit Maus und Tastatur geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.35 (26.12.2026)

Linux mit PHP 8.4.28 und Chromium. Alle 21 Testmodule bestanden. Erstaufruf, Öffnen, Aktualisierung im Spiel und Neuladen in beiden Modi bei 320 und 1440 Pixeln geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.36 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden, alle Serienlängen mit beiden Besetzungen geprüft. In Chromium eine Dreierserie mit drei Browserprofilen bis zum Endstand samt Neuladen geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.37 (27.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit simulierten Geräten und simulierter WebRTC-Verbindung prüfte beide Tischvarianten, Sprach- und Videochat, Bildwechsel, drei Spiele mit durchgehender Videoverbindung und die Freigabe der Geräte beim Verlassen. Ohne Simulation fehlten ICE-Kandidaten. Echte Übertragung, Firefox, XAMPP und IONOS bleiben offen.

## 0.9.9.38 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit drei Spielern bei 360, 900 und 1280 px. Reizen bis 20 und Skataufnahme geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.39 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium bei 360, 900 und 1680 px. Drei Sitzperspektiven und Zugmarkierung geprüft, vom Reizen bis zum ersten Ausspiel getestet. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.40 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium bei 360, 900 und 1680 px. Position der Spielansage für alle drei Plätze und Ablauf bis zum ersten Ausspiel geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.41 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit drei Spielern bei 360 bis 1680 px. Deutsche und englische Anzeige für Kreuz, Reizwert und Position bis zum ersten Ausspiel geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.42 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit drei Spielern bei 360 bis 1680 px. Erstes Ausspiel, beide Folgezüge und Wechsel zum Stichgewinner in beiden Sprachen geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.43 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit drei Spielern. Abbrechen, Aufgabe beim Reizen und Kartenspiel, 0 Punkte, Spielwechsel, Serienende und Neuladen geprüft. Erstlauf mit veraltetem Stand abgewiesen, Wiederholung nach Synchronisierung bestanden. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.44 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit beiden Tischvarianten und simulierter Medienverbindung. Abbrechen, Schließen, Löschen der Tisch- und Chatdateien, Lobby und Neuladen geprüft. Echte Medienübertragung, Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.45 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit beiden Tischvarianten und simulierter Medienverbindung. Gemeinsame Schaltfläche, Abbrechen, Schließen, Lobby und reguläres Serienende geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.46 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Beide Tischvarianten in Chromium, vorzeitige Züge serverseitig abgewiesen. Erste Zeitmessung zu spät, Anzeige per Browserprotokoll und Restzeit beim Neuladen per Serverantwort bestätigt. Ausstieg, Wiederbeitritt und Folgespiel geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.47 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit vorbereiteten Endspielen für beide Tischvarianten. Letzte Karte von Mensch und Bot, Countdown, vorzeitige Bestätigung, Zwischenstand, Endstand und Neuladen geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.48 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Fünf Chromium-Profile prüften beide lokalen Modi, Lobby, Vorauswahl, Abbrechen, Neuladen, Beitritt, Rücknahme und laufende Online-Partie. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.49 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit vorbereiteten Endspielen für beide Tischvarianten. Automatischen Wechsel, Einpassen, Neuladen und Serienende geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.50 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit vorbereiteten Stichen an beiden Online-Tischen. Nach Korrektur der Kartenauswahl im Browsertest Kartensperre, Neuladen und verzögertes Ausspiel des Bots geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.51 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit vorbereiteten Endspielen für beide Online-Varianten. Zwischenstand, Einpassen, Rundenwechsel und Endstand auf Deutsch und Englisch geprüft, auch bei 360 Pixel Breite. Firefox, XAMPP und IONOS stehen aus.

Zusatzprüfung mit drei Menschen. Die 21 PHP-Testmodule prüfen nun auch das kompakte Ergebnis an jedem Platz in beiden Varianten. Drei getrennte Chromium-Sitzungen spielten zehn Stiche und zwei eingepasste Spiele mit identischen Punkteständen. Nach Korrektur der Zugauswahl und der Bestätigung im Browsertest wurden auch Textchat, simulierte Sprach- und Videoverbindungen und das Schließen durch Platz drei geprüft. Keine echte Medienübertragung getestet.

## 0.9.9.52 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Zusätzliche Tests mit geänderten Zeiten, Spielzahlen und Chatgrenzen bestanden. Vier ungültige Konfigurationen abgewiesen. Chromium mit lokalen Modi, drei Online-Sitzungen und simulierten Medien. Firefox, echte Medienübertragung, XAMPP und IONOS stehen aus.

## 0.9.9.53 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit drei Spielern bei 320, 360, 768 und 1440 Pixel Breite. Position, Auswahl von genau zwei Karten und Wechsel zur Ansage geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.54 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit drei Spielern bei 320, 360, 768 und 1440 Pixel Breite. Reizen, Halten, Passen und Drücken geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.55 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit drei Spielern bei 320, 360, 768 und 1440 Pixel Breite. Skataufnahme, Drücken und Handspiel geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.56 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit drei Spielern bei 320, 360, 768 und 1440 Pixel Breite. Spielansage nach Drücken und bei Handspiel mit Schneider-Ansage geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.57 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit vorbereiteten Stichen in beiden Online-Varianten. Abräumen, Neuladen und neues Bot-Ausspiel geprüft. Beim ersten parallelen Test endete die Pause während des Neuladens. Der separate Bot-Test bestand. Firefox, XAMPP und IONOS stehen aus.

Zusatzprüfung mit drei getrennten Chromium-Sitzungen. Zehn Stiche gespielt, leeren Tisch nach der Pause und nach Neuladen geprüft, danach zwei Spiele eingepasst. Alle 21 Testmodule bestanden. Der Online-Test prüft die sichtbaren Stichkarten vor und nach der Pause an jedem menschlichen Platz in beiden Varianten.

## 0.9.9.58 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit vorbereiteten Stichen. Fünf Sekunden am Dreiertisch und beim letzten Stich mit Bot geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.59 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit vorbereiteten Stichen. Frühes Ausspiel, Abräumen nach fünf Sekunden, Neuladen und Bot-Ausspiel geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.60 (27.12.2026)

Linux mit PHP 8.4.28. Alle 21 Testmodule bestanden. Nach Korrektur der oberen Sitzpositionen in Chromium Skat, Kartenfächer, Drücken, Handspiel und Ausspiel geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.61 (27.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit drei Spielern, Skataufnahme und Handspiel geprüft, einschließlich Abbrechen, Escape und Bestätigung. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.62 (27.12.2026)

Der gemeldete Pfeilklick traf in Chromium die Beschriftung. Nach der Korrektur öffnete der Pfeil die Liste bei 320 und 1440 Pixeln, mit Skataufnahme und Handspiel. Alle 21 PHP-Testmodule unter Linux bestanden. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.63 (27.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit drei Spielern, Maus, Tastatur und Neuladen geprüft. Die simulierte Sprachausgabe erhielt 50 % für Reizen und Karten. Hörtest, Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.64 (27.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit beiden Online-Varianten geprüft. Am Tisch mit drei Menschen stimmten die Punkte in Spiel 2 mit der Abrechnung aus Spiel 1 überein. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.65 (27.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. Countdown mit simulierten Inaktivitätszeiten von 119, 120, 300, 1199 und 1200 Sekunden geprüft.

## 0.9.9.66 (27.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden, einschließlich Spielpause und Endstand für beide Online-Varianten. In Chromium mit drei Spielern Countdown, automatischen Wechsel und Punkteübernahme geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.67 (27.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. In Chromium beide Varianten mit neuer Sitzung, identischen Karten und weiteren Zügen geprüft. Vollständiger Browserneustart am Bot-Tisch bestanden. Falsches Cookie, abgelaufener und verlassener Tisch abgewiesen. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.68 (27.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden, einschließlich Restkarten beider Online-Varianten. Nach Korrektur der Klickflächen in Chromium zu dritt Drücken, zehn Stiche, Punkteübernahme und Ouvert geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.69 (27.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. Die simulierte Sprachausgabe in Chromium erhielt Grand und Herz Hand jeweils einmal vor der ersten Karte. Abbruch und Neuladen blieben stumm. Hörtest, Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.70 (27.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. In Chromium die Ausrichtung bei 320 und 1440 Pixeln sowie Drücken und Kartenspiel geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.71 (27.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. Zuordnung für beide Online-Varianten geprüft. Chromium mit drei Blickwinkeln bei 320 und 1440 Pixeln getestet. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.72 (28.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit beiden Online-Varianten geprüft. Abbrechen und Escape bewahrten die Wahl, danach Skataufnahme mit Bot und bestätigtes Handspiel zu dritt getestet. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.73 (28.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit beiden Online-Varianten und allen Blickwinkeln geprüft. Reizen, Halten, Passen und Reizwert standen am richtigen Platz. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.74 (28.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit beiden Online-Varianten geprüft. Kartennamen, Abbrechen, Escape, Korrektur und Bestätigung bei 320 und 1440 Pixeln getestet. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.75 (28.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit beiden Online-Varianten geprüft. Kartenbilder, Kartennamen, Abbrechen, Escape, Korrektur und Bestätigung bei 320 und 1440 Pixeln getestet. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.76 (28.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit beiden Online-Varianten geprüft, Reizen bis Ausspiel und Position der Meldung bei 320, 768, 900 und 1440 Pixeln. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.77 (28.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit beiden Online-Varianten geprüft, Ausrichtung und Abstände der Kartenfächer bei 320, 768, 900 und 1440 Pixeln. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.78 (28.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium mit simuliertem Endstand für beide Online-Varianten geprüft, einschließlich gleichzeitiger Zusagen und Neustart. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.79 (28.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium bestätigte in beiden Online-Varianten vier Töne mit höherem Schlusston sowie Stummschaltung. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.80 (28.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. Beide Online-Varianten in Chromium bei Breiten von 320 bis 1440 Pixeln geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.81 (28.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. Spielansage in beiden Online-Varianten mit langen Namen in Chromium bei Breiten von 320 bis 1440 Pixeln geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.82 (28.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium bestätigte das Aufleuchten an beiden Bot-Positionen ohne Ton und das Ausbleiben bei drei Menschen. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.83 (29.12.2026)

Linux, PHP 8.4.28. Alle 21 Testmodule bestanden. Chromium prüfte die Startseite bei 320 bis 1440 Pixeln, beide Sprachen, lokale Tische, Online-Beitritt und Rückkehr mit zwei und drei Menschen. Trainingszugang mit simulierter Serveranmeldung geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.84 (29.12.2026)

Sechs Favicon-Pfade geprüft und SVG mit 16, 32, 64 und 128 Pixeln gerendert. Chromium-Programmdatei fehlte. Browsertest steht aus.

## 0.9.9.85 (30.12.2026)

Linux, PHP 8.4.27. Alle 21 Testmodule bestanden. Chromium mit sechs Profilen und zwei aktiven Tischen, 320–1440 Pixel, Deutsch und Englisch. Abwesenheit und Endstand mit Testdaten geprüft. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.86 (30.12.2026)

PHP-Ansichtstest bestanden. Chromium bei 320, 390 und 1440 Pixeln mit und ohne Angebot, Mauszeiger, Fokus und Öffnen der Liste geprüft.

## 0.9.9.87 (30.12.2026)

Linux, PHP 8.4.27. Alle 21 Testmodule bestanden. Gleichzeitige Angebote in Chromium mit zwei und drei Profilen führten jeweils zu genau einem Tisch. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.88 (30.12.2026)

Linux, PHP 8.4.27. Alle 21 Testmodule bestanden. Chromium prüfte Warten ohne Dialog, Neuladen, Rücknahme, Verlassen, Beitritt und automatischen Start mit zwei und drei Menschen. Firefox, XAMPP und IONOS stehen aus.

## 0.9.9.89 (30.12.2026)

Linux, PHP 8.4.27. Alle 21 Testmodule bestanden. Chromium prüfte den automatischen Wechsel aus beiden lokalen Spielmodi, Protokoll und Training mit simulierter Serveranmeldung. Zwei und drei Menschen getestet. Firefox, XAMPP und IONOS stehen aus.
