"""Web Skat AI | 16.12.2026 | 25.12.2026 | 0.9.9.15
ChatGPT / Dr. R. Urban | MIT
"""
import sys
sys.dont_write_bytecode = True
import argparse
import random
import time
import os
import json
import csv
from pathlib import Path
from datetime import datetime, timezone
from itertools import combinations
from concurrent.futures import ProcessPoolExecutor
from skat_engine import DECK, Game, POINTS
from strategy import choose
from memory_strategy import choose as choose_memory
from monte_carlo import choose as choose_mc
from adaptive_mc import choose as choose_adaptive
from confidence_mc import choose as choose_confidence
from memory_mc import choose as choose_memory_mc


def play(deck, mode, dealer, declarer, strategy, rng, samples):
    mc_rng = random.Random(rng.getstate()[1][1])
    game = Game(mode, [deck[:10], deck[10:20], deck[20:30]], deck[30:], dealer)
    while game.turn is not None:
        p = game.turn
        if strategy == 6 and p == declarer:
            card = choose_memory_mc(game.hands[p], game.trick, game.history, mode, p, declarer, mc_rng, samples)
        elif strategy == 5 and p == declarer:
            card = choose_confidence(game.hands[p], game.trick, game.history, mode, p, declarer, mc_rng, samples)
        elif strategy == 4 and p == declarer:
            card = choose_adaptive(game.hands[p], game.trick, game.history, mode, p, declarer, mc_rng, samples)
        elif strategy == 3 and p == declarer:
            card = choose_mc(game.hands[p], game.trick, game.history, mode, p, declarer, mc_rng, samples)
        elif strategy == 2 and p == declarer:
            card = choose_memory(game.hands[p], game.trick, game.history, mode, p, declarer)
        elif strategy == 1 and p == declarer:
            card = choose(game.hands[p], game.trick, mode, p, declarer)
        else:
            card = rng.choice(game.legal())
        game.play(p, card)
    assert len(game.history) == 10
    assert sum(game.points) + sum(POINTS[c[1:]] for c in game.skat) == 120
    return game.points[declarer] + sum(POINTS[c[1:]] for c in game.skat)


NAMES = ("Random", "Heuristic", "Memory", "Monte Carlo", "Adaptive MC", "Confidence MC", "Memory MC")
KEYS = ("random", "heuristic", "memory", "mc", "adaptive", "confidence", "memory-mc")


def evaluate(task):
    deck, mode, dealer, declarer, seed, samples, selected = task
    results = []
    for j in selected:
        start = time.perf_counter()
        eyes = play(deck, mode, dealer, declarer, j, random.Random(seed), samples)
        results.append((eyes, time.perf_counter() - start))
    return results


def tasks(args):
    rng = random.Random(args.seed)
    for i in range(args.games):
        deck = rng.sample(DECK, len(DECK))
        mode = ("C", "S", "H", "D", "grand")[i % 5]
        yield deck, mode, i % 3, (i // 3) % 3, rng.randrange(2**32), args.samples, args.selected


def report(results, args, start):
    n = len(args.selected)
    wins = [0] * n
    eyes = [0] * n
    times = [0.0] * n
    pairs = {(a,b): [0,0] for a,b in combinations(range(n), 2)}
    last_update = start
    for done, row in enumerate(results, 1):
        for j, (result, seconds) in enumerate(row):
            wins[j] += result >= 61
            eyes[j] += result
            times[j] += seconds
        for (a,b), counts in pairs.items():
            counts[0] += row[a][0] >= 61 and row[b][0] < 61
            counts[1] += row[b][0] >= 61 and row[a][0] < 61
        now = time.perf_counter()
        if done == args.games or now - last_update >= 1:
            elapsed = now - start
            eta = elapsed / done * (args.games - done)
            filled = 30 * done // args.games
            bar = "#" * filled + "-" * (30 - filled)
            print(f"\r[{bar}] {done/args.games:6.1%} | {done:,}/{args.games:,} | "
                  f"Laufzeit: {elapsed:.0f}s | Rest: ca. {eta:.0f}s | "
                  f"{NAMES[args.selected[-1]]}: {wins[-1]/done:.2%}", end="", flush=True)
            last_update = now
    elapsed = time.perf_counter()-start
    print()
    print(f"Gesamtlaufzeit: {elapsed:.2f}s")
    print(f"Paired deals: {args.games:,} | Seed: {args.seed}")
    rows = []
    for j, strategy in enumerate(args.selected):
        row = dict(strategy=KEYS[strategy], wins=wins[j], win_rate=wins[j]/args.games,
                   mean_eyes=eyes[j]/args.games, worker_seconds=times[j])
        rows.append(row)
        print(f"{NAMES[strategy]}: {row['win_rate']:.2%} wins | {row['mean_eyes']:.2f} mean eyes | {times[j]:.2f}s worker time")
    folder = Path(args.output)
    folder.mkdir(parents=True, exist_ok=True)
    stamp = datetime.now(timezone.utc).strftime("%Y%m%dT%H%M%S%fZ")
    base = folder / ("benchmark-" + stamp)
    payload = dict(version="0.9.9.15", games=args.games, seed=args.seed, samples=args.samples,
                   workers=args.workers, elapsed_seconds=elapsed, results=rows,
                   paired=[dict(a=KEYS[args.selected[a]], b=KEYS[args.selected[b]],
                                a_only=v[0], b_only=v[1]) for (a,b),v in pairs.items()])
    for old in sorted(folder.glob("benchmark-*.json"), reverse=True):
        try:
            previous = json.loads(old.read_text(encoding="utf-8"))
            if any(previous.get(k) != payload[k] for k in ("games","seed","samples")):
                continue
            lookup = {r["strategy"]: r for r in previous["results"]}
            shared = [r for r in rows if r["strategy"] in lookup]
            if shared:
                print(f"Previous comparable run: {old.name}")
                for r in shared:
                    delta = 100*(r["win_rate"]-lookup[r["strategy"]]["win_rate"])
                    print(f"  {r['strategy']}: {delta:+.2f} percentage points")
                break
        except (OSError, ValueError, KeyError, TypeError):
            continue
    base.with_suffix(".json").write_text(json.dumps(payload, indent=2), encoding="utf-8")
    with base.with_suffix(".csv").open("w", newline="", encoding="utf-8") as handle:
        writer = csv.DictWriter(handle, fieldnames=["games","seed","samples","workers",*rows[0]])
        writer.writeheader()
        for row in rows:
            writer.writerow(dict(games=args.games, seed=args.seed, samples=args.samples, workers=args.workers, **row))
    print(f"Results: {base}.json / .csv")


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--games", type=int, default=10000)
    parser.add_argument("--seed", type=int, default=20261216)
    parser.add_argument("--samples", type=int, default=8)
    parser.add_argument("--workers", type=int, default=1)
    parser.add_argument("--strategies", nargs="+", choices=KEYS, default=list(KEYS))
    parser.add_argument("--output", default="benchmark-results")
    args = parser.parse_args()
    root = Path(__file__).resolve().parents[1] / "data"
    args.output = (root / args.output).resolve()
    if root not in args.output.parents:
        parser.error("Choose a subdirectory of data/")
    args.selected = tuple(KEYS.index(k) for k in dict.fromkeys(args.strategies))
    if args.games < 1 or args.samples < 1 or not 1 <= args.workers <= (os.cpu_count() or 1):
        parser.error("Invalid games, samples or workers")
    print(f"Verteilungen: {args.games:,} | Simulationen/Karte: {args.samples} | "
          f"Prozesse: {args.workers} | Seed: {args.seed}", flush=True)
    start = time.perf_counter()
    if args.workers == 1:
        report(map(evaluate, tasks(args)), args, start)
    else:
        with ProcessPoolExecutor(max_workers=args.workers) as pool:
            report(pool.map(evaluate, tasks(args), chunksize=4), args, start)


if __name__ == "__main__":
    main()
