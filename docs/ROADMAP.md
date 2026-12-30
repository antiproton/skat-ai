# Roadmap

**Deutsch** · [English](ROADMAP.en.md)

## Stand 26.12.2026

- **0.9.9.3** ergänzt Zusatzansagen, Ouvert-Anzeige und Reizwertprüfung für Null. [Abnahme](DEVELOPMENT_HISTORY.md#abnahme-von-0993-am-19122026)
- **0.9.9.4** bietet [Bot-Training](../README.md#bot-training) mit Serien-Elo.
- **0.9.9.5** führt den Strategievergleich ein.
- **0.9.9.6** begrenzt beide Trainingsmodi auf 50 000 Spiele. Evolutionäre Optimierung folgt später.
- **0.9.9.7** setzt Taktik 2 in Partien mit Alleinspieler ohne Zusatzansage ein.
- **0.9.9.8** verbessert das Gegenspiel in Farbspielen. Das Training vergleicht Taktik 2 und 3.
- **0.9.9.9** gibt im Training und im CLI-Vergleich 20 000 Spiele vor.
- **0.9.9.10** verbessert das Trumpfspiel des Alleinspielers in Farbspielen und zeigt die Siegquoten je Rolle.
- **0.9.9.11** bewertet Farbspiele vor dem Reizen neu und vergleicht Reizstrategien anhand der Punkte je Gebung.
- **0.9.9.12** vergleicht Taktik 4 und 5 im Gegenspiel und setzt Taktik 5 in neuen Partien ein.
- **0.9.9.13** verbessert das Drücken in Farbspielen und vergleicht beide Drückstrategien.
- **0.9.9.14** zeigt auch bei drei Bots die Spielabrechnung mit JSON-Download.
- **0.9.9.15** MySQL-Anbindung entfernt. PHP speichert Sitzungen, Partien und Bot-Wertungen unter `data/`.
- **0.9.9.16** Öffentliche Spielangebote für zwei Menschen mit Bot oder drei Menschen. Automatischer Start, Abrechnung und nächste Runde mit wechselndem Geber.
- **0.9.9.17** Goldene Schaltfläche und grünes Angebotsfenster am Spieltisch und in der Lobby. Name und Variante wählen, Angebot veröffentlichen oder abbrechen.
- **0.9.9.18** „Wartende Spieler“ nutzt das Angebotsfenster mit aktualisierter Tischliste, Spielvariante und direktem Beitritt.
- **0.9.9.19** Lobby, Wartefenster, Spielabrechnung, letzter Stich und Rückfragen verwenden das grün-goldene Format des Angebotsfensters.
- **0.9.9.20** „Angebot zurückziehen“ führt direkt zum Web-Skat-AI-Spieltisch zurück. Sprache und Spielmodus bleiben erhalten.
- **0.9.9.21** Die rechte Seitenleiste gruppiert Spielmodus, Online-Angebote, Einstellungen, Steuerung und Spielübersicht. Der gewählte Modus ist hervorgehoben.
- **0.9.9.22** Das Wartefenster ist jetzt maximal 420 statt 550 Pixel breit und hat kleinere Abstände.
- **0.9.9.23** „Wartende Spieler“ zeigt die Zahl offener Tische und blinkt bei Angeboten goldfarben. Bei reduzierter Bewegung bleibt die Markierung statisch.
- **0.9.9.24** Beim Warten auf Mitspieler bleibt nur das zentrierte Wartefenster sichtbar.
- **0.9.9.25** Hinter dem Wartefenster erscheint eine abgedunkelte Ansicht des Web-Skat-AI-Tisches mit verdeckten Karten. Sie startet keine Partie.
- **0.9.9.26** Online-Tische bieten Spieltöne, Textchat mit Vorlesen sowie Sprach- und Videoanrufe nach Zustimmung aller Menschen.
- **0.9.9.27** Nach 2 Minuten ohne Spielaktion erscheint ein Countdown. Nach insgesamt 5 Minuten schließt der Tisch für alle. Ein Spielzug setzt die Frist zurück, Chat und Neuladen verlängern sie nicht.
- **0.9.9.28** Ab 900 Pixeln Breite stehen die Chats rechts neben dem Online-Spieltisch. Auf schmaleren Bildschirmen stehen sie darunter.
- **0.9.9.29** Spielerplätze und Zuganzeige sind deutlicher markiert. Im Tischchat stehen Video, Sprache und Text nebeneinander, der Ton ist separat schaltbar.
- **0.9.9.30** Der Tonschalter aktiviert am Online-Tisch die Ansage von Reizaktionen und ausgespielten Karten mit Spielernamen.
- **0.9.9.31** Der Tonschalter zeigt die nächste Aktion an. Bei aktivem Ton steht dort „Ton aus“, sonst „Ton an“.
- **0.9.9.32** „Spielmodus“ steht in beiden Spielansichten direkt über „Spielsteuerung“.
- **0.9.9.33** „Wer ist online?“ zeigt aktive Sitzungen, öffentliche Spielernamen am Tisch und die Zahl der übrigen Gäste.
- **0.9.9.34** Ein Klick auf „Spielübersicht“ klappt den Abschnitt in beiden Spielmodi ein oder aus. Die Auswahl bleibt bei Spielzügen erhalten.
- **0.9.9.35** Die Spielübersicht ist beim ersten Aufruf und nach dem Neuladen in beiden Spielmodi eingeklappt.
- **0.9.9.36** Online-Angebote umfassen 3, 6 oder 12 Spiele. Eingepasste Spiele zählen mit null Punkten. Nach jedem Spiel erscheint der Gesamtstand.
- **0.9.9.37** Video- und Sprachchat teilen ein Fenster. Der Anruf bleibt über Spielwechsel hinweg aktiv und endet für alle, wenn jemand den Tisch verlässt.
- **0.9.9.38** Beim Online-Reizen stehen Verlauf, Zuganzeige und Aktionen unter dem Spieltisch.
- **0.9.9.39** Größerer Online-Tisch mit eigenem Platz unten und beiden Mitspielern oben in Spielreihenfolge.
- **0.9.9.40** Die Spielansage steht mit Reizverlauf, Zuganzeige und Aktionen unter dem Online-Tisch.
- **0.9.9.41** Nach der Ansage stehen Alleinspieler, Spielart und Reizwert oben am Online-Tisch.
- **0.9.9.42** Beim Ausspiel sind Platz und Hinweis rot mit Goldrand. Beim Bedienen ist der aktive Platz goldgelb.
- **0.9.9.43** Jeder kann eine Online-Partie ab dem Reizen ohne Punkte aufgeben oder die gesamte Serie beenden.
- **0.9.9.44** Einzelaufgabe entfernt. Wer die ganze Runde aufgibt, schließt den Spielraum samt Chats für alle.
- **0.9.9.45** Eine gemeinsame Schaltfläche für Rundenaufgabe und Tischverlassen. Nach dem regulären Serienende bleibt „Tisch verlassen“.
- **0.9.9.46** Sobald alle Plätze besetzt sind, zählt der Tisch vor dem ersten Spiel drei Sekunden herunter.
- **0.9.9.47** Nach dem letzten Stich bleiben Karten, Stichgewinner und Augen während eines dreisekündigen Countdowns sichtbar. Danach erscheint das Ergebnis.
- **0.9.9.48** Bei einem neuen Angebot öffnet sich „Wartende Spieler“ automatisch mit dem neuen Tisch. Nach dem Schließen bleibt dasselbe Angebot im Tab über die Schaltfläche erreichbar.
- **0.9.9.49** Nach vier Sekunden Zwischenstand startet die nächste Runde automatisch.
- **0.9.9.50** Jeder vollständige Online-Stich bleibt vor dem nächsten Ausspiel drei Sekunden sichtbar, auch wenn der Bot ausspielt.
- **0.9.9.51** Kompaktes Online-Ergebnis mit Spielausgang, Spielpunkten und Gesamtstand.
- **0.9.9.52** `config.php` bündelt Spielzeiten, Tischlimits, lokale Vorgaben, Chat, Abfrageintervalle und Training.
- **0.9.9.53** Am Online-Tisch steht „Zwei Karten drücken“ rechts neben dem eigenen Platz.
- **0.9.9.54** „Reizen“, „Halten“ und „Passen“ stehen am Online-Tisch rechts neben dem eigenen Platz.
- **0.9.9.55** „Skat aufnehmen“ und „Hand spielen“ stehen am Online-Tisch rechts neben dem eigenen Platz.
- **0.9.9.56** Spielart und „Ansagen“ stehen am Online-Tisch rechts neben dem eigenen Platz.
- **0.9.9.57** Nach der Stichpause verschwinden die drei Karten automatisch. Die Zeile „Letzter Stich“ bleibt sichtbar.
- **0.9.9.58** In beiden Online-Varianten bleibt jeder Stich einschließlich des letzten fünf Sekunden liegen.
- **0.9.9.59** Menschen dürfen sofort ausspielen. Die erste neue Karte ersetzt den Stich, sonst verschwindet er nach fünf Sekunden.
- **0.9.9.60** Am Online-Tisch sind die eigenen Handkarten leicht gefächert. Beim Reizen liegt der verdeckte Skat mittig zwischen den Mitspielern.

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
- **0.9.9.61** Online steht zunächst „Spielwahl“ im Feld. Erst nach Auswahl und Bestätigung wird das Spiel angesagt.
- **0.9.9.62** Auch ein Klick auf den Pfeil öffnet die Spielwahl am Online-Tisch.
- **0.9.9.63** Der Regler am Online-Tisch speichert die Lautstärke für Spielansagen und Hinweistöne im Browser. Ganz links ist der Spielton aus.
- **0.9.9.64** „Spielstand“ zeigt während der Online-Partie die Spielnummer und die Gesamtpunkte aller drei Spieler. Die Partie läuft weiter.
- **0.9.9.65** Laufende Online-Tische schließen nach insgesamt 20 Minuten ohne Spielaktion. Die Warnung beginnt weiterhin nach 2 Minuten.
- **0.9.9.66** Zwischen den Spielen erscheinen nur die Spielnummer, die Gesamtpunkte und ein Countdown von vier Sekunden. Danach startet das nächste Spiel automatisch.
- **0.9.9.67** Nach einem Browserneustart führt „Online-Partie fortsetzen“ auf der Hauptseite zurück zum aktiven Tisch. Dafür muss das Sitzplatz-Cookie im selben Browserprofil erhalten bleiben.
- **0.9.9.68** Beide Online-Tische zeigen die Gesamtpunkte am Platz, gefächerte Restkarten der Mitspieler und den Stich in der Mitte. Bei Ouvert bleibt das offene Blatt sichtbar.
- **0.9.9.69** Bei eingeschaltetem Spielton wird die bestätigte Spielwahl mit dem Namen des Alleinspielers vor der ersten Karte angesagt.
- **0.9.9.70** Die verdeckten Fächer liegen spiegelbildlich links und rechts. Der Bogen der eigenen Hand passt sich dem Kartenabstand an.
- **0.9.9.71** Spielart und Reizwert stehen direkt im Spielerfeld des Alleinspielers.
- **0.9.9.72** „Hand spielen“ erfordert am Online-Tisch eine Bestätigung. Nach Abbrechen oder Escape ist die Skataufnahme weiterhin möglich.
- **0.9.9.73** Beim Reizen steht die letzte Ansage am jeweiligen Spielerplatz. Der Alleinspieler erhält den endgültigen Reizwert.
- **0.9.9.74** Vor dem Drücken zeigt die Sicherheitsabfrage beide Karten. Abbrechen und Escape erhalten die Auswahl.
- **0.9.9.75** Die Bestätigung vor dem Drücken zeigt beide ausgewählten Karten als Bild und mit Namen.
- **0.9.9.76** Beim Reizen und bei der Spielansage zeigt der Online-Tisch direkt über dem Skat an, wer am Zug ist. Das untere Fenster entfällt.
- **0.9.9.77** Alle drei Kartenfächer öffnen sich zur Tischmitte. Beim Drücken verkleinert sich der verdeckte Fächer mit zwölf Karten.
- **0.9.9.78** Das Abschlussfenster zeigt nur die Gesamtpunkte. Mit „Weiterspielen“ beginnt am selben Tisch eine neue Serie gleicher Länge mit null Punkten, sobald alle menschlichen Spieler zugestimmt haben.
- **0.9.9.79** Bei eingeschaltetem Spielton piept der Countdown vor dem nächsten Spiel einmal pro Sekunde. Der letzte Ton ist höher.
- **0.9.9.80** Die verdeckten Karten fächern sich an beiden oberen Spielerfeldern spiegelbildlich zur Tischmitte auf.
- **0.9.9.81** Alleinspieler und Spielart stehen oben mittig am Tisch. Der Reizwert bleibt beim Spieler.
- **0.9.9.82** Bei jeder ausgespielten Bot-Karte leuchtet das Spielerfeld des Bots kurz goldgelb auf, auch ohne Ton.
- **0.9.9.83** Die Startseite **Online Skat** führt zu allen vier Spielmodi. Online kannst du einen Tisch eröffnen, wartende Spieler finden oder deine Partie fortsetzen. Das Bot-Training erscheint bei entsprechender Freigabe.
- **0.9.9.84** Eine goldene Karte mit grünem Kreuz kennzeichnet Online Skat im Browser-Tab.
- **0.9.9.85** Unter dem Spielangebot stehen „Spieler online“, „Aktive Spiele“ und „Wartende Spieler“. Aktive Spiele zählen laufende Online-Serien mit allen menschlichen Spielern anwesend. Wartende Spieler zählen Menschen an offenen Tischen.
- **0.9.9.86** „Wartende Spieler“ zeigt Text und Zahl bei offenen Angeboten dunkelgrün auf Gold, sonst weiß auf Dunkelgrün.
- **0.9.9.87** Angebote mit gleicher Variante und Serienlänge werden automatisch an einem Tisch zusammengeführt. Bei voller Besetzung startet der Countdown.
- **0.9.9.88** Nach der Veröffentlichung schließt sich das Fenster. Die Startseite zeigt die belegten Plätze und Namen. Dort kann der Gastgeber das Angebot zurückziehen. Bei voller Besetzung öffnet sich der Tisch automatisch.
- **0.9.9.89** Ein offenes Angebot bleibt auch an lokalen Tischen, im Spielprotokoll und im Bot-Training aktiv. Sobald der Tisch voll ist, öffnet er sich im sichtbaren Skat-Tab.
