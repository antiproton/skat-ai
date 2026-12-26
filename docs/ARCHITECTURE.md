# Architektur

**Deutsch** · [English](ARCHITECTURE.en.md)

**0.9.9.15** MySQL-Anbindung entfernt. PHP speichert Sitzungen, Partien und Bot-Wertungen unter `data/`. [Dateispeicherung](../storage/README.md). Frühere Stände folgen.

Stand 16.12.2026, konzeptionelle Bestandsbeschreibung.

PHP: Karten, Regeln, Spielzustand, Reizen, Bewertung, Drücken, Abrechnung und Bot-Simulation. JavaScript: Wiedergabe vorberechneter Bot-Partien, Kartenanzeige, Bedienung, Sprachausgabe und lokales Protokoll. PHP-Sitzung hält Partie, Browser speichert Wiedergabefortschritt. Deutsch/Englisch über Sprachwahl. Python: unabhängige Regelengine, Vergleichstests, Forschungsstrategien und parallele Benchmarks. MySQL als geplante Persistenzschicht.

Bot-vs-Bot darf offene Karten zeigen. Mensch-vs-Bot benötigt serverseitige Zustandsmaschine, gefilterte öffentliche Antworten, serverseitige Zugvalidierung, CSRF-Schutz und Wiederaufnahme. Keine verdeckten Karten im Client. Python-KI ist noch nicht in den Webspielbetrieb integriert. Keine Behauptung vollständiger Regelkonformität oder Sicherheitsprüfung.

0.9.0: human.php rendert ausschließlich eigene Karten und generische Kartenrückseiten; keine Bot-Frames im Mensch-Modus. Separate Sitzungsdaten human_deal; CSRF-geschütztes Neugeben. Noch keine interaktive Zustandsmaschine.

0.9.1: Reizzustand und Bot-Limits in PHP-Sitzung, CSRF und Log-Revisionsprüfung für Reizaktionen. Bestehende Reizwerttabelle wiederverwendet; vollständige Regelvalidierung offen.

## 0.9.3 – Skataufnahme und Drücken

Mensch: Wahl Aufnahme/Hand, zwölf Karten bei Aufnahme, zwei eindeutige Karten serverseitig validiert und gespeichert. Bots: bestehende Bewertungs- und Drückheuristik, Handoption. Separate Sitzungsphase choice/discard/announce. Spielansage folgt in 0.9.4. Browser- und Systemabnahme ausstehend; Bot-Vorgang zunächst ohne Animation.

## 0.9.5 – Interaktives Ausspielen

Mensch und Bots spielen über SkatGame; serverseitiger Replay der Zugliste, CSRF, Partie-ID und Zugrevision, nur erlaubte Karten. Bots vorerst Zufallszüge. Stichanzeige und Augen, zehn Stiche; Null-Frühabbruch und Abrechnung noch offen. Browser- und Systemabnahme ausstehend.

## 0.9.6.0 – Asynchroner Mensch-Modus

Fetch POST mit X-Skat-Async, JSON-Hülle um serverseitig gerenderte HTML-Ansicht. Main-Bereich wird ohne Dokumentnavigation ersetzt; externe human.js initialisiert Interaktionen und verwaltet Timer, verhindert parallele POSTs. Fehler führen zu GET-Reload ohne POST-Wiederholung. Noch keine feingranulare DOM-Aktualisierung oder reine Zustands-API. Browser-/Systemabnahme offen.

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

## 0.9.9.0 – Dynamische Bot-Elo (18.12.2026)

engine/elo.php berechnet die erwartete Gewinnwahrscheinlichkeit des Alleinspielers gegen das arithmetische Mittel der Gegenspieler mit der Elo-Skala 400. Beide Verteidiger erhalten je die Hälfte des entgegengesetzten Transfers. Rundung auf vier Stellen vor Verdopplung. Das Modell bildet relative Ergebnisse ab. Kartenverteilung, feste Sitzpositionen und Rollenverteilung beeinflussen die Werte. Die Rollen sind bisher nicht empirisch kalibriert.

Die serverseitige Simulation zählt beim Speichern, auch wenn die Wiedergabe abgebrochen wird. Ein neuer games-Schlüssel löst innerhalb derselben InnoDB-Transaktion ein sperrendes Lesen der drei aktuellen Ratings, ein gemeinsames INSERT in elo_history und ein gemeinsames UPDATE der drei Statistiken aus. Bei Fehler Rollback. Bei unverändertem Duplikat liest die Anwendung nur die historische Wertung. Voraussetzung ist der PDO-Standard ohne MYSQL_ATTR_FOUND_ROWS. Die Sitzung hält Vorher- und Nachherwerte für die Wiedergabe.

## 0.9.9.1 – IONOS-Systemtest (18.12.2026)

Der Verzeichnisname skat-ai-test wählt die separate Konfiguration ohne Rückgriff auf SKAT_DB_CONFIG. Die Seite ionos/index.php setzt HTTPS, REMOTE_USER und explizite Freigabe voraus. Nur POST mit Sitzungstoken startet einen Test. CLI und Web verwenden dieselbe temporäre Elo-Prüfung.

## 0.9.9.2 – IONOS-Anmeldung (18.12.2026)

Die Testseite erfordert weiterhin HTTPS und Freigabe in der privaten Konfiguration. Die Anmeldung darf in REMOTE_USER oder REDIRECT_REMOTE_USER stehen. HTTP-Header und leere Werte reichen nicht aus.

## 0.9.9.3 – Ansage und Sichtbarkeit (19.12.2026)

`SkatContract` liefert zulässige Kombinationen und Nullwerte. Das Formular sendet den Modus mit optionaler Zusatzansage. Handstatus und Gebot kommen aus der Sitzung. Die sechs Stichregeln bleiben unverändert. `SkatSettlement::details()` liefert Faktor und Wert für die gewählte Ansage. `contract.announcement` enthält `none`, `schneider`, `schwarz` oder `ouvert`. Bei alten Sitzungen gilt ohne Zusatzfeld `none`.

Im Mensch-Modus wird die offene Resthand aus dem aktuellen Spielstand nach dem Replay abgeleitet. Während des Spiels enthält der JSON-Export bei Ouvert zusätzlich `openHand` mit Sitz und Karten. Der Skat und verdeckte fremde Hände bleiben bis zum Ende privat. Der Bot-Beobachtermodus zeigt weiterhin alle Hände. Die vorhandene JSON-Spalte genügt.

## 0.9.9.4 (19.12.2026)

`engine/training.php` nutzt SkatBot und SkatElo mit wechselndem Geber. Pro POST höchstens 50 Gebungen. Sitzung, CSRF-Token und Revision schützen den Fortschritt. Keine SQL-Zugriffe.

## 0.9.9.5 (19.12.2026)

`engine/comparison.php` verwendet dieselbe Reizung, Ansage, Verteilung und Zufallszahlen je Sitz und Stich. Nur der Testplatz wechselt die Ausspielstrategie. Je neun Paare durchläuft er alle Sitz-Geber-Kombinationen.

## 0.9.9.7 (19.12.2026)

`engine/tactics.php` erhält erlaubte Karten, Spielart, Sitz, Alleinspieler und öffentliche Stiche. Beim Ausspiel ermittelt der Bot fehlende Farben und ausstehende Spitzen aus dem aktuellen Verlauf. Zurück und Vor brauchen keinen eigenen Speicher. Die Strategie liest weder fremde Hände noch den Skat.

`botPlayStrategy` kennzeichnet neue reguläre Spiele mit `tactics-v2`. Zusatzansagen behalten `announcement-v1`, freie Simulationen ohne Alleinspieler `random-legal`. Bereits angesagte Partien behalten ihre bisherige Strategie. Die Datenbank und bestehende Elo-Werte bleiben erhalten.

## 0.9.9.8 (19.12.2026)

Neue reguläre Partien verwenden `tactics-v3`. In Farbspielen bewertet die Gegenpartei das Ausspiel, Anspiele des Partners und das Stechen in Hinterhand. 60 Augen haben Vorrang. Die übrigen Entscheidungen übernimmt `tactics-v2`. Beide Strategien leiten das Kartengedächtnis aus dem jeweiligen Spielverlauf ab. Laufende Partien behalten ihre Kennung.

## 0.9.9.10 (20.12.2026)

Neue reguläre Partien verwenden `tactics-v4`. Beim Ausspiel zählt der Alleinspieler seine Trümpfe. In Mittelhand berücksichtigt er, ob die Farbe schon lief und ob Hinterhand noch stechen kann. Er nutzt nur erlaubte Karten und öffentliche Stiche. Alle übrigen Entscheidungen folgen `tactics-v3`. Laufende Partien behalten ihre Strategie.

## 0.9.9.11 (20.12.2026)

Die Reizentscheidung nutzt nur die zehn Handkarten. Mit Kreuz-Bube können Spitzen hinzukommen, ohne ihn ist im ungünstigsten Skat nur eine Spitze sicher. `engine/bidding.php` berechnet die Grenze direkt. Der Reizvergleich in `engine/comparison.php` reizt zweimal mit demselben Geber und denselben Karten. Auch eingepasste Runden zählen zum Ziel. JSON enthält `bidding` mit den Ergebnissen für A und B, ohne Elo.

## 0.9.9.12 (20.12.2026)

`SkatTacticsV5` nutzt nur erlaubte eigene Karten, den aktuellen Stich und öffentliche Stiche. `SkatDefenceComparison` spielt jede geeignete Gebung mit gleicher Reizung und gleichem Skat zweimal. Beide Verteidiger wechseln gemeinsam. Der Alleinspieler und die bisherigen Vergleiche behalten ihre Taktiken. JSON enthält unter `defence` die Teamsiege, Augensummen und Paarstatistik. `passed` zählt eingepasste, `defence.skipped` andere ausgeschlossene Gebungen.

## 0.9.9.13 (20.12.2026)

`SkatDiscard` wählt nur anhand der zwölf eigenen Karten. `SkatDiscardComparison` übernimmt für A und B dieselbe Reizung und Ausgangsverteilung. Nur Farbspiele mit Skataufnahme zählen, auch bei identischer Kartenwahl. Alle Bots spielen mit Taktik 5. JSON enthält unter `discard` die Anzahl abweichender Entscheidungen (`changed`), Siege, Augensummen einschließlich Skat (`eyes`), gedrückte Augen (`skatEyes`) und Spielpunkte (`score`).

## 0.9.9.14 (20.12.2026)

`game_view.php` zeigt die vorhandene Abrechnung in beiden Spielmodi. `game.js` öffnet sie nach dem letzten Stich oder nach dem Einpassen. Der JSON-Download prüft die Partie-ID und verwendet `skatBotProtocol` ohne weiteren Datenbankzugriff.

## 0.9.9.16 (26.12.2026)

PHP prüft Sitzung, Tisch, Spielstand und Zugrecht unter einer Dateisperre. Die Browser fragen Änderungen ab und erhalten nur die eigene Ansicht. Ein Ouvert legt die Karten des Alleinspielers offen. Bis zu 80 Tische, keine Datenbank.
