# Benchmark history

[Deutsch](BENCHMARK_HISTORY.md) · **English**

User reports as of 16 December 2026. Missing raw data has not been reconstructed. Win rates are percentages. Card points are means.

| Version | Seed | Deals | Strategy | Samples | Win rate | Card points |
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

## Timings

With four strategies across 1,000 deals, MC32 took 123.80 s with one process and 43.48 s with six. Sequential MC128 took 731.33 s. An independent six-process MC32 test over 10,000 deals took 582.75 s. Runs with all strategies available at the time took 92.27 s for Adaptive, 152.17 s for Confidence and 275.23 s for Memory MC. The selective MC/Memory MC run in 0.8.8 took 151.99 s overall, with cumulative worker times of 293.50 and 611.43 s respectively. The workloads differ, limiting direct comparison.

The Python random benchmark took 23.648 s for 100,000 games on one process and 3.076 s on six. With six processes, one million games took 26.977 s and ten million took 416.299 s.

Since 0.8.8 raw data stays in the local `benchmark-results` directory and is excluded from automatic Git tracking. Independent Memory MC validation is pending.

## 0.9.9.3 (19 December 2026)

The series checked rules and functionality. This release has no new throughput or playing-strength measurements.

## 0.9.9.4 (19 December 2026)

Linux, PHP 8.4.28, one run each. 100 / 1,000 / 10,000 rated games took 0.12 / 1.38 / 12.53 s of compute time excluding network overhead.

## 0.9.9.5 (19 December 2026)

Linux, PHP 8.4.28, one run of 50,000 pairs in 66.75 s of compute time. Against two standard bots A won 43.81% and B 56.88%. B led by 13.07 percentage points (95% interval +11.85 to +14.29).

## 0.9.9.6 (19 December 2026)

Linux, PHP 8.4.28, 25,000 pairs. B led by 12.62 percentage points (95% interval +10.90 to +14.34).

## 0.9.9.7 (19 December 2026)

Linux, PHP 8.4.28, seed 97191226. Each run used the same 25,000 paired deals. Only the rotating test seat switched from A to B (Tactics 2). Both other seats played A. Rates refer to the test seat.

| Reference A | Wins A → B | Solo A → B | Defence A → B | B lead in percentage points (95% Hoeffding interval) |
|---|---:|---:|---:|---:|
| 0.9.9.6 | 44.16 → 56.03% | 68.61 → 89.73% | 31.76 → 38.95% | +11.87 (+10.15 to +13.59) |
| Tactics 1 | 47.33 → 53.79% | 58.00 → 70.31% | 41.93 → 45.42% | +6.46 (+4.73 to +8.18) |

Each run included 8,409 solo games and no overbids at the test seat. Mean solo scores in table order were 3.47 → 26.41 and −6.01 → 5.11. Mean time per game including shared preparation was 0.70 and 0.81 ms respectively. The 24,778 suit games dominate the result. The 7 Grand and 215 Null games are too few for reliable separate conclusions.

```powershell
& C:\xampp\php83\php.exe tests\strategy_benchmark.php
& C:\xampp\php83\php.exe tests\strategy_benchmark.php --v1
```

## 0.9.9.8 (19 December 2026)

Linux, PHP 8.4.28, seed 98191228. Each of 25,000 deals was played twice. Only the rotating test seat switched from Tactics 2 to 3. The other two bots used Tactics 2.

| Role | Pairs | Tactics 2 wins | Tactics 3 wins |
|---|---:|---:|---:|
| Defence | 16,670 | 4,297 (25.78%) | 5,511 (33.06%) |
| Solo | 8,330 | 6,238 (74.89%) | 6,238 (74.89%) |
| Overall | 25,000 | 10,535 (42.14%) | 11,749 (47.00%) |

Overall gain from unrounded rates +4.86 percentage points (95% Hoeffding interval +3.13 to +6.58). Only suit games changed (24,769 pairs). Optional flags `--v1` and `--standard` compare against Tactics 1 and 0.9.9.6 respectively.

```powershell
& C:\xampp\php83\php.exe tests\strategy_benchmark.php
```

## 0.9.9.9 (19 December 2026)

Linux, PHP 8.4.28. The first 10,000 pairs of the previous comparison (seed 98191228) gave Tactics 2 a win rate of 42.16% and Tactics 3 a win rate of 47.33%. The strategies are unchanged. The second command reproduces the previous run length.

```powershell
& C:\xampp\php83\php.exe tests\strategy_benchmark.php
& C:\xampp\php83\php.exe tests\strategy_benchmark.php --games=50000
```

## 0.9.9.10 (20 December 2026)

Linux, PHP 8.4.28, seed 10201226. 50,000 games in 25,000 pairs with identical cards and bidding. Only the rotating test seat uses Tactics 4 in the second game. Both other bots keep Tactics 3.

| Test seat | Pairs | Tactics 3 wins | Tactics 4 wins |
|---|---:|---:|---:|
| Declarer | 8,380 | 5,460 (65.16%) | 5,906 (70.48%) |
| Defence | 16,620 | 5,796 (34.87%) | 5,796 (34.87%) |
| Overall | 25,000 | 11,256 (45.02%) | 11,702 (46.81%) |

Unrounded rates give a gain of 5.32 percentage points as declarer and 1.784 overall (95% Hoeffding interval +0.066 to +3.502). The first 20,000 games alone were inconclusive (+1.69, interval −1.03 to +4.41). The second command repeats the full comparison. Optional flags `--v2`, `--v1` and `--standard` select earlier references.

```powershell
& C:\xampp\php83\php.exe tests\strategy_benchmark.php
& C:\xampp\php83\php.exe tests\strategy_benchmark.php --games=50000
```

## 0.9.9.11 (20 December 2026)

Bidding comparison on Linux, PHP 8.4.28, seed 11201226. Only the rotating test seat changes its bidding in B. The other two bots bid like A. All use Tactics 4. Defence and passed-out deals each score zero points for the test seat.

| 25,000 deals, 50,000 rounds | A · 0.9.9.10 | B · 0.9.9.11 |
|---|---:|---:|
| Declarer wins | 5,819 / 8,339 (69.78%) | 4,923 / 6,054 (81.32%) |
| Wins across both roles | 10,838 | 10,595 |
| Passed out / overbid | 68 / 0 | 164 / 0 |
| Score | 40,480 | 98,084 |
| Points per deal | 1.62 | 3.92 |

B earned an extra 2.30 points per deal despite winning fewer games. In the first 20,000 rounds the gain was 2.28 points (1.52 → 3.80). Declarer win rates reflect different hand selection. The browser shuffles anew.

```powershell
& C:\xampp\php83\php.exe tests\strategy_benchmark.php --bidding
& C:\xampp\php83\php.exe tests\strategy_benchmark.php --bidding --games=50000
```

## 0.9.9.12 (20 December 2026)

Defence comparison on Linux, PHP 8.4.28, seed 12201226. Only suit games without additional announcements against Tactics 4. Each team win counts once. The longer run includes the first 10,000 pairs.

| Games | Pairs | A · Tactics 4 | B · Tactics 5 | Additional wins | Gain in percentage points |
|---:|---:|---:|---:|---:|---:|
| 20,000 | 10,000 | 1,969 (19.69%) | 2,382 (23.82%) | 413 | 4.13 |
| 50,000 | 25,000 | 4,867 (19.47%) | 5,908 (23.63%) | 1,041 | 4.16 |

Across 25,000 pairs, only A won 1,700 times and only B won 2,741 times. The conservative 95% Hoeffding interval runs from +2.44 to +5.89 percentage points, rounded outwards. A averaged 45.14 card points per game and B averaged 45.23. The browser shuffles again.

```powershell
& C:\xampp\php83\php.exe tests\strategy_benchmark.php --defence
& C:\xampp\php83\php.exe tests\strategy_benchmark.php --defence --games=50000
```

## 0.9.9.13 (20 December 2026)

Discard comparison on Linux, PHP 8.4.28, seed 13201226. Only suit games with skat pickup. All bots use Tactics 5. The longer run includes the first 10,000 pairs.

| Games | Pairs | A · 0.9.9.12 | B · 0.9.9.13 | Additional wins | Gain in percentage points |
|---:|---:|---:|---:|---:|---:|
| 20,000 | 10,000 | 7,553 (75.53%) | 8,099 (80.99%) | 546 | 5.46 |
| 50,000 | 25,000 | 18,938 (75.75%) | 20,171 (80.68%) | 1,233 | 4.93 |

The strategies chose different cards in 18,216 of 25,000 pairs. Only A won 1,180 times and only B won 2,413 times. The 95% Hoeffding interval runs from +3.21 to +6.65 percentage points, rounded outwards. Average discarded card points fell from 10.53 to 9.46. Total card points rose from 74.60 to 77.69 and average score per game rose from 10.93 to 15.65. The browser shuffles again.

```powershell
& C:\xampp\php83\php.exe tests\strategy_benchmark.php --discard
& C:\xampp\php83\php.exe tests\strategy_benchmark.php --discard --games=50000
```
