# Benchmark-Historie

**Deutsch** · [English](BENCHMARK_HISTORY.en.md)

Stand 16.12.2026. Nutzerberichte, keine nachträglich erfundenen Rohdaten. Gewinnquote in Prozent; Augen als Mittelwert.

| Version | Seed | Verteilungen | Strategie | Samples | Gewinnquote | Augen |
|---|---:|---:|---|---:|---:|---:|
| 0.8.0 | 20261216 | 10000 | Random | – | 23.90 | 44.96 |
| 0.8.0 | 20261216 | 10000 | Heuristic | – | 39.70 | 55.36 |
| 0.8.1 | 20261216 | 10000 | Memory | – | 41.27 | 56.08 |
| 0.8.3 | 20261216 | 1000 | Random | – | 21.00 | 42.98 |
| 0.8.3 | 20261216 | 1000 | Heuristic | – | 35.60 | 54.04 |
| 0.8.3 | 20261216 | 1000 | Memory | – | 37.00 | 54.73 |
| 0.8.3 | 20261216 | 1000 | MC | 8 | 40.90 | 55.56 |
| 0.8.3.1 | 20261216 | 1000 | MC | 32 | 44.70 | 55.92 |
| 0.8.3.1 | 20261216 | 1000 | MC | 128 | 44.10 | 55.63 |
| 0.8.4 | 20261217 | 10000 | Random | – | 24.99 | 45.11 |
| 0.8.4 | 20261217 | 10000 | Heuristic | – | 39.97 | 55.88 |
| 0.8.4 | 20261217 | 10000 | Memory | – | 41.35 | 56.59 |
| 0.8.4 | 20261217 | 10000 | MC | 32 | 45.74 | 57.26 |
| 0.8.5 | 20261216 | 1000 | Adaptive MC | 32 | 42.50 | 55.68 |
| 0.8.6 | 20261216 | 1000 | Confidence MC | 32 | 44.70 | 55.95 |
| 0.8.7 | 20261216 | 1000 | Memory MC | 32 | 45.50 | 56.34 |

## Laufzeiten

MC32, vier Strategien, 1000 Verteilungen: 123.80 s (1 Prozess), 43.48 s (6 Prozesse). MC128 sequenziell 731.33 s. Unabhängiger MC32-Test 10000 Verteilungen: 582.75 s (6 Prozesse). Adaptive-Benchmark 92.27 s, Confidence 152.17 s, Memory MC 275.23 s (jeweils alle damaligen Strategien). Selektiver MC/Memory MC 0.8.8: 151.99 s gesamt, 293.50 / 611.43 s aufsummierte Worker-Zeit. Nicht alle Laufzeiten sind direkt vergleichbar.

Python-Zufallsbenchmark: 100000 Spiele 23.648 s (1 Prozess), 3.076 s (6); 1 Mio. 26.977 s (6); 10 Mio. 416.299 s (6).

Rohdaten ab 0.8.8 lokal in benchmark-results; nicht automatisch in Git. Unabhängige Memory-MC-Validierung ausstehend.

## 0.9.9.3 (19.12.2026)

Die Testserien dienten der Regel- und Funktionsprüfung. Für diese Version liegt keine neue Messung von Durchsatz oder Spielstärke vor.

## 0.9.9.4 (19.12.2026)

Linux, PHP 8.4.28, je ein Lauf. 100 / 1000 / 10 000 gewertete Spiele in 0,12 / 1,38 / 12,53 s Rechenzeit ohne Netzwerk.

## 0.9.9.5 (19.12.2026)

Linux, PHP 8.4.28, ein Vergleichslauf mit 50 000 Paaren in 66,75 s Rechenzeit. Gegen zwei Standardbots gewann A 43,81 % und B 56,88 %. Vorteil B +13,07 Prozentpunkte (95-%-Intervall +11,85 bis +14,29).

## 0.9.9.6 (19.12.2026)

Linux, PHP 8.4.28, 25 000 Paare. Vorteil B +12,62 Prozentpunkte (95-%-Intervall +10,90 bis +14,34).

## 0.9.9.7 (19.12.2026)

Linux, PHP 8.4.28, Seed 97191226. Je 25 000 Paare mit denselben Karten. Nur der wechselnde Testplatz wechselt von A auf B (Taktik 2). Die beiden anderen Plätze spielen A. Die Quoten beziehen sich auf den Testplatz.

| Referenz A | Siege A → B | Allein A → B | Gegen A → B | Vorteil B in Prozentpunkten (95 % nach Hoeffding) |
|---|---:|---:|---:|---:|
| 0.9.9.6 | 44,16 → 56,03 % | 68,61 → 89,73 % | 31,76 → 38,95 % | +11,87 (+10,15 bis +13,59) |
| Taktik 1 | 47,33 → 53,79 % | 58,00 → 70,31 % | 41,93 → 45,42 % | +6,46 (+4,73 bis +8,18) |

Je 8409 Alleinspiele, keine Überreizung am Testplatz. Mittlere Spielpunkte als Alleinspieler in Tabellenreihenfolge 3,47 → 26,41 und −6,01 → 5,11. Pro Partie im Mittel 0,70 bzw. 0,81 ms inklusive gemeinsamer Vorbereitung. Die 24 778 Farbspiele prägen das Ergebnis. 7 Grand und 215 Null erlauben keine belastbare Einzelbewertung.

```powershell
& C:\xampp\php83\php.exe tests\strategy_benchmark.php
& C:\xampp\php83\php.exe tests\strategy_benchmark.php --v1
```

## 0.9.9.8 (19.12.2026)

Linux, PHP 8.4.28, Seed 98191228. Jede der 25 000 Gebungen wurde zweimal gespielt. Nur der Bot am wechselnden Testplatz nutzte im zweiten Spiel Taktik 3. Die beiden anderen Bots spielten Taktik 2.

| Rolle | Paare | Siege Taktik 2 | Siege Taktik 3 |
|---|---:|---:|---:|
| Gegenspiel | 16 670 | 4 297 (25,78 %) | 5 511 (33,06 %) |
| Alleinspiel | 8 330 | 6 238 (74,89 %) | 6 238 (74,89 %) |
| Gesamt | 25 000 | 10 535 (42,14 %) | 11 749 (47,00 %) |

Gesamtvorteil aus ungerundeten Quoten +4,86 Prozentpunkte (95 % nach Hoeffding +3,13 bis +6,58). Nur Farbspiele änderten sich (24 769 Paare). Mit `--v1` oder `--standard` dient Taktik 1 bzw. 0.9.9.6 als Referenz.

```powershell
& C:\xampp\php83\php.exe tests\strategy_benchmark.php
```

## 0.9.9.9 (19.12.2026)

Linux, PHP 8.4.28. Die ersten 10 000 Paare des vorigen Vergleichs (Seed 98191228) ergaben 42,16 % für Taktik 2 und 47,33 % für Taktik 3. Die Spielstrategien blieben gleich. Der zweite Befehl wiederholt die frühere Länge.

```powershell
& C:\xampp\php83\php.exe tests\strategy_benchmark.php
& C:\xampp\php83\php.exe tests\strategy_benchmark.php --games=50000
```

## 0.9.9.10 (20.12.2026)

Linux, PHP 8.4.28, Seed 10201226. 50 000 Spiele in 25 000 Paaren mit identischen Karten und gleicher Reizung. Nur der wechselnde Testplatz spielt im zweiten Durchgang Taktik 4. Beide anderen Bots bleiben bei Taktik 3.

| Testplatz | Paare | Siege Taktik 3 | Siege Taktik 4 |
|---|---:|---:|---:|
| Alleinspiel | 8 380 | 5 460 (65,16 %) | 5 906 (70,48 %) |
| Gegenspiel | 16 620 | 5 796 (34,87 %) | 5 796 (34,87 %) |
| Gesamt | 25 000 | 11 256 (45,02 %) | 11 702 (46,81 %) |

Aus ungerundeten Quoten ergeben sich +5,32 Prozentpunkte im Alleinspiel und +1,784 insgesamt (95 % nach Hoeffding +0,066 bis +3,502). Die ersten 20 000 Spiele allein blieben offen (+1,69, Intervall −1,03 bis +4,41). Der zweite Befehl wiederholt den vollständigen Vergleich. Optional wählen `--v2`, `--v1` oder `--standard` eine ältere Referenz.

```powershell
& C:\xampp\php83\php.exe tests\strategy_benchmark.php
& C:\xampp\php83\php.exe tests\strategy_benchmark.php --games=50000
```

## 0.9.9.11 (20.12.2026)

Reizvergleich unter Linux, PHP 8.4.28, Seed 11201226. Nur der wechselnde Testplatz reizt in B neu. Die beiden anderen Bots reizen wie A. Alle spielen mit Taktik 4. Gegenspiel und Einpassen zählen am Testplatz je null Spielpunkte.

| 25 000 Gebungen, 50 000 Runden | A · 0.9.9.10 | B · 0.9.9.11 |
|---|---:|---:|
| Gewonnene Alleinspiele | 5 819 / 8 339 (69,78 %) | 4 923 / 6 054 (81,32 %) |
| Siege in beiden Rollen zusammen | 10 838 | 10 595 |
| Eingepasst / überreizt | 68 / 0 | 164 / 0 |
| Spielpunkte | 40 480 | 98 084 |
| Punkte je Gebung | 1,62 | 3,92 |

B erzielte trotz weniger Siege im Mittel 2,30 Punkte mehr je Gebung. Bei den ersten 20 000 Runden betrug der Vorteil 2,28 Punkte (1,52 → 3,80). Die Alleinspielquoten beruhen auf unterschiedlich ausgewählten Blättern. Der Browser mischt neu.

```powershell
& C:\xampp\php83\php.exe tests\strategy_benchmark.php --bidding
& C:\xampp\php83\php.exe tests\strategy_benchmark.php --bidding --games=50000
```

## 0.9.9.12 (20.12.2026)

Gegenspielvergleich unter Linux, PHP 8.4.28, Seed 12201226. Nur Farbspiele ohne Zusatzansage gegen Taktik 4. Jeder Teamsieg zählt einmal. Der längere Lauf enthält die ersten 10 000 Paare.

| Partien | Paare | A · Taktik 4 | B · Taktik 5 | Zusätzliche Siege | Vorteil in Prozentpunkten |
|---:|---:|---:|---:|---:|---:|
| 20 000 | 10 000 | 1969 (19,69 %) | 2382 (23,82 %) | 413 | 4,13 |
| 50 000 | 25 000 | 4867 (19,47 %) | 5908 (23,63 %) | 1041 | 4,16 |

Bei 25 000 Paaren gewann nur A 1700-mal und nur B 2741-mal. Das konservative 95-%-Intervall nach Hoeffding reicht nach außen gerundet von +2,44 bis +5,89 Prozentpunkten. Augen je Spiel im Mittel 45,14 für A und 45,23 für B. Im Browser werden die Karten neu gemischt.

```powershell
& C:\xampp\php83\php.exe tests\strategy_benchmark.php --defence
& C:\xampp\php83\php.exe tests\strategy_benchmark.php --defence --games=50000
```

## 0.9.9.13 (20.12.2026)

Drückvergleich unter Linux, PHP 8.4.28, Seed 13201226. Nur Farbspiele mit Skataufnahme. Alle Bots spielen mit Taktik 5. Der längere Lauf umfasst die ersten 10 000 Paare.

| Partien | Paare | A · 0.9.9.12 | B · 0.9.9.13 | Zusätzliche Siege | Vorteil in Prozentpunkten |
|---:|---:|---:|---:|---:|---:|
| 20 000 | 10 000 | 7553 (75,53 %) | 8099 (80,99 %) | 546 | 5,46 |
| 50 000 | 25 000 | 18 938 (75,75 %) | 20 171 (80,68 %) | 1233 | 4,93 |

Bei 25 000 Paaren änderte sich die Wahl 18 216-mal. Nur A gewann 1180-mal, nur B 2413-mal. Das 95-%-Intervall nach Hoeffding reicht nach außen gerundet von +3,21 bis +6,65 Prozentpunkten. Die gedrückten Augen sanken im Mittel von 10,53 auf 9,46. Die Gesamtaugen stiegen von 74,60 auf 77,69 und die Spielpunkte je Partie von 10,93 auf 15,65. Im Browser werden die Karten neu gemischt.

```powershell
& C:\xampp\php83\php.exe tests\strategy_benchmark.php --discard
& C:\xampp\php83\php.exe tests\strategy_benchmark.php --discard --games=50000
```
