# Forschungsprotokoll

**Deutsch** · [English](RESEARCH_LOG.en.md)

Stand 16.12.2026. Ergebnisse aus vom Nutzer gemeldeten lokalen Tests.

- 0.8.0: regelbasierte Kartenauswahl verbessert Zufallsreferenz.
- 0.8.1: öffentliches Kartengedächtnis verbessert Heuristik.
- 0.8.2: exakte bedingte Kartenwahrscheinlichkeiten mittels dynamischer Programmierung; Funktionstest OK. Gleichverteilung kompatibler Belegungen, keine Reizinferenz.
- 0.8.3: Monte-Carlo-Rollouts mit heuristischen Folgezügen; kein vollständiges ISMCTS. 32 Samples besser als 8 im Referenztest, 128 nicht besser als 32.
- 0.8.4: sechs Prozesse reproduzieren aggregierte Ergebnisse; unabhängiger Seed bestätigt Vorteil gegen zufällige Gegner. Referenz bleibt MC32.
- 0.8.5: starre Halbierung verschlechtert Gewinnquote. Nicht übernommen.
- 0.8.6: konservative Hoeffding-Prüfung erreicht gleiche Gewinnquote, kein nachgewiesener Vorteil.
- 0.8.7: Memory-Rollouts erreichen +0,8 Prozentpunkte im Referenztest, etwa doppelter Prozesszeitaufwand. Unabhängige Validierung offen.
- 0.8.8: selektive Benchmarks, Zeitmessung, JSON/CSV und gepaarte Ergebniszählung. Export gemeldet, Dateiinhalte und historischer Vergleich noch ungeprüft.

## Methodik

Identische zufällige Kartenverteilungen pro Vergleich, feste Seeds, keine verdeckten Gegnerkarten als Strategieeingabe. Farb/Grand und Alleinspieler vorgegeben, keine Reizselektion, Gegner zufällig. Kein Nachweis menschlicher Spielstärke. Neue Seeds, gepaarte Signifikanztests und stärkere Gegner erforderlich. Evolutionäres Lernen noch nicht implementiert.

## 0.9.8.0 – Datenbankfundament (17.12.2026)

Lokale Zielumgebung MariaDB 11.8.10, 127.0.0.1:3307, PHP 8.3.37. SQL-Schema für Strategien, Spieler, Bot-Ratings, Partien mit JSON-Protokoll und Elo-Historie. Drei Zufallsbots mit initial 1000 Elo; Wiederinstallation soll Ratings erhalten. PDO-Verbindung mit privater Konfiguration außerhalb Webroot, lesender separater CLI-Test mit zwei logischen SQL-Abfragen, Budget 20 pro Verbindungsobjekt. Kein globaler Rate-Limiter, IONOS-Limits unbekannt. Keine Spielintegration, keine Live-Elo-Berechnung, Trainingsspeicherung und weitere Tabellen folgen. SQL-Import und lokale Abnahme noch nicht ausgeführt. GitHub Desktop bleibt Synchronisationsweg.

## 0.9.9.3 – Heuristiken für Ansagen (19.12.2026)

Die Entscheidung vor der Aufnahme nutzt die eigene Hand. Für Null zählt der Bot Lücken in den niedrigen Kartenreihen. Nach dem Drücken bewertet er Null ouvert erneut. Für starke Handspiele prüft er Buben, Trumpflänge und hohe zusammenhängende Nebenfarben. Die Zusatzansage erhöht den berücksichtigten Spielwert und das Reizlimit. Beim Gegenspiel gegen Null ouvert kann der Bot die offene Hand nutzen. Die Regeln sind heuristisch und noch nicht auf Spielstärke optimiert. Die geänderten Reizentscheidungen sind beim Vergleich künftiger Trainingsserien zu berücksichtigen.

## 0.9.9.4 (19.12.2026)

Serien vergleichen feste Strategien. Zufällige Gebungen beeinflussen die Elo. Die Bots ändern ihre Strategie noch nicht.

## 0.9.9.5 (19.12.2026)

Taktik B nutzt erlaubte Karten, Rollen und den laufenden Stich. Pro Paar zählt die Siegdifferenz B − A (−1, 0, +1). Das konservative 95-%-Intervall nach Hoeffding gilt für die festgelegte Paarzahl.

## 0.9.9.7 (19.12.2026)

Ein erster Probelauf zeigte Verluste im Gegenspiel. Taktik 2 schmiert jetzt erst in Hinterhand und spart als Alleinspieler bei wenigen Augen Trumpf. Die [Abschlussmessung](BENCHMARK_HISTORY.md#0997-19122026) verwendet einen anderen Seed. Reizung, Drücken und Ansagen sind pro Paar fest.

## 0.9.9.8 (19.12.2026)

In den Probespielen half es, hohe Farbkarten früh auszuspielen. Pauschales Hochspielen in Mittelhand schadete dem Alleinspieler. Bei 25 000 Paaren mit vorgegebenem Grand ohne Reizung auf Zufallsblättern zeigte der Entwurf keinen klaren Vorteil (Seed 98191227, insgesamt −0,27 Prozentpunkte, 95-%-Intervall −1,99 bis +1,45). Deshalb ändert sich nur das Gegenspiel in Farbspielen. Die [Abschlussmessung](BENCHMARK_HISTORY.md#0998-19122026) nutzt einen eigenen Seed.

## 0.9.9.10 (20.12.2026)

In 8848 Farbspielen zur Auswahl der Strategie half es, beim Trumpfziehen wenige Augen anzubieten und die Trumpfvollen zum Stechen aufzuheben. Die [Abschlussmessung](BENCHMARK_HISTORY.md#09910-20122026) nutzt einen anderen Seed. Die Ergebnisse gelten für die getesteten Bots.

## 0.9.9.11 (20.12.2026)

Aus 25 000 simulierten Verteilungen und weiteren Probeläufen wurden die Gewichte und Grenzwerte für normale Farbspiele abgeleitet. Unter 74 Bewertungspunkten passt der Bot, bei 74–79 reizt er höchstens 20. Ab 80 gilt die sichere Reizgrenze. Strengere Varianten führten zu häufigem Einpassen. Die [Abschlussmessung](BENCHMARK_HISTORY.md#09911-20122026) nutzt einen eigenen Seed.

## 0.9.9.12 (20.12.2026)

In Probeläufen mit denselben 4800 Farbspielen half es, kleine Karten auszuspielen und hohe Karten zurückzuhalten. Blindes Schmieren in Mittelhand kostete Siege. Die gewählte Variante nutzt bekannte Fehlfarben und schont Trumpf, sofern kein entscheidender Stich erkennbar ist. Die [Abschlussmessung](BENCHMARK_HISTORY.md#09912-20122026) nutzt einen eigenen Seed.

## 0.9.9.13 (20.12.2026)

Für 29 000 Farbspiele wurden 481 524 Varianten mit zwei gedrückten Nebenfarbkarten simuliert. Ein hoher Bonus für freie Farben kostete Siege. Die gewählte Bewertung bevorzugt kurze Nebenfarben und schützt Ass und Zehn. Die Trumpfzahl hat Vorrang. Bei gleichwertigen Blättern zählen die gedrückten Augen. Die [Abschlussmessung](BENCHMARK_HISTORY.md#09913-20122026) nutzt einen eigenen Seed.
