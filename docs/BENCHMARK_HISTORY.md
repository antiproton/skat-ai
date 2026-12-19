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
