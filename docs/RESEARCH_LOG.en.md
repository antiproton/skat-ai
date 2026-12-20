# Research log

[Deutsch](RESEARCH_LOG.md) · **English**

These initial findings come from local tests reported by the user as of 16 December 2026.

- **0.8.0** Rule-based card selection beat the random baseline.
- **0.8.1** Memory of publicly played cards improved on the heuristic.
- **0.8.2** Exact conditional card probabilities via dynamic programming passed functional tests. Compatible assignments were equally likely. The model drew no inferences from bids.
- **0.8.3** Monte Carlo rollouts used heuristic follow-up moves. Full ISMCTS remained outside the scope of this strategy. In the reference test, 32 samples beat 8. Increasing to 128 did not improve on 32.
- **0.8.4** Six processes reproduced the aggregate results. An independent seed confirmed the advantage against random opponents. MC32 remains the reference.
- **0.8.5** Fixed successive halving reduced the win rate and was rejected.
- **0.8.6** A conservative Hoeffding check matched the win rate with no demonstrated advantage.
- **0.8.7** Memory rollouts gained 0.8 percentage points in the reference test at roughly twice the processing time. Independent validation pending.
- **0.8.8** Added selective benchmarks, timing, JSON/CSV and paired outcome counts. Export was reported. File contents and historical comparisons were still unverified.

## Method

Comparisons used identical random deals and fixed seeds. Strategies received no hidden opponent cards. Suit or Grand and the declarer were predetermined, so bidding did not select deals. Opponents played randomly. The tests do not establish strength against humans. Further work needs new seeds, paired significance tests and stronger opponents. Evolutionary learning was still pending.

## 0.9.8.0 – Database foundation (17 December 2026)

The local target was MariaDB 11.8.10 at `127.0.0.1:3307` with PHP 8.3.37. The SQL schema covers strategies, players, bot ratings, game records with JSON logs and Elo history. Three random bots start at 1000 Elo. Reinstallation should preserve ratings. PDO reads private settings outside the web root. A separate read-only CLI test uses two logical queries out of 20 per connection object. There is no global rate limiter. IONOS limits were unknown. Game integration, live Elo, training storage and further tables were planned. SQL import and local acceptance were pending. Synchronisation uses GitHub Desktop.

## 0.9.9.3 – Announcement heuristics (19 December 2026)

Before pickup, the bot uses its own hand. For Null it counts gaps in low sequences and reassesses Null ouvert after discarding. For strong Hand games it considers jacks, trump length and consecutive high side-suit cards. Additional announcements raise the assessed game value and bidding limit. Defenders against Null ouvert can use the exposed hand. These heuristics have yet to be optimised for playing strength. Future training comparisons must account for the changed bidding decisions.

## 0.9.9.4 (19 December 2026)

Series compare fixed strategies. Random deals affect Elo. Bots do not yet adapt their strategy.

## 0.9.9.5 (19 December 2026)

Tactics B uses legal cards, roles and the current trick. Each pair contributes the win difference B − A (−1, 0, +1). The conservative 95% Hoeffding interval applies to the preset pair count.

## 0.9.9.7 (19 December 2026)

An initial pilot showed weaker defence. Tactics 2 now loads partner tricks only in third seat and saves declarer trumps on low-value tricks. The [final comparison](BENCHMARK_HISTORY.en.md#0997-19-december-2026) uses a separate seed. Bidding, discards and announcements are fixed within each pair.

## 0.9.9.8 (19 December 2026)

Pilot games favoured early high suit leads. Always playing high in second seat hurt the declarer. The prototype showed no clear advantage in 25,000 forced Grand pairs with random hands and no bidding (seed 98191227, overall −0.27 percentage points, 95% interval −1.99 to +1.45). The change therefore applies only to defenders in suit games. The [final comparison](BENCHMARK_HISTORY.en.md#0998-19-december-2026) uses a separate seed.

## 0.9.9.10 (20 December 2026)

In 8,848 exploratory suit games it helped to draw trumps with low point cards and save the trump ace and ten for ruffing. The [final comparison](BENCHMARK_HISTORY.en.md#09910-20-december-2026) uses a separate seed. Results apply to the bots tested.

## 0.9.9.11 (20 December 2026)

Weights and thresholds for ordinary suit games were derived from 25,000 simulated deals and further trials. The bot passes below 74 evaluation points, bids up to 20 at 74–79 and uses its safe limit from 80. Stricter thresholds led to frequent passed-out deals. The [final comparison](BENCHMARK_HISTORY.en.md#09911-20-december-2026) uses a separate seed.

## 0.9.9.12 (20 December 2026)

Trials on the same 4,800 suit games favoured leading low and holding back high cards. Adding points blindly in middlehand lost games. The selected variant uses known voids and saves trumps unless a trick looks decisive. The [final comparison](BENCHMARK_HISTORY.en.md#09912-20-december-2026) uses a separate seed.

## 0.9.9.13 (20 December 2026)

Trials on 29,000 suit games simulated 481,524 choices of two non-trumps. A large bonus for voids cost wins. The selected evaluation favours short side suits and protects aces and tens. Trump count takes priority. Discarded card points break ties. The [final comparison](BENCHMARK_HISTORY.en.md#09913-20-december-2026) uses a separate seed.
