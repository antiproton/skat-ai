"""Web Skat AI | 15.12.2026 | 0.7.2
ChatGPT / Dr. R. Urban | MIT
"""
import argparse
import os
import platform
import random
import time
from concurrent.futures import ProcessPoolExecutor
from skat_engine import DECK, MODES, POINTS, Game


def simulate(task):
    start, count, seed = task
    rng = random.Random(seed + start)
    deck = list(DECK)
    for i in range(count):
        rng.shuffle(deck)
        game = Game(MODES[(start + i) % len(MODES)],
                    [deck[:10], deck[10:20], deck[20:30]],
                    deck[30:], (start + i) % 3)
        while game.turn is not None:
            game.play(game.turn, rng.choice(game.legal()))
        if len(game.history) != 10 or sum(game.points) + sum(
                POINTS[c[1:]] for c in game.skat) != 120:
            raise RuntimeError("Ungültiges Spielergebnis")
    return count


def main():
    parser = argparse.ArgumentParser(description="Web Skat AI Benchmark 0.7.2")
    parser.add_argument("--games", type=int, default=100000)
    parser.add_argument("--workers", type=int, default=1)
    parser.add_argument("--seed", type=int, default=20261215)
    args = parser.parse_args()
    if args.games < 1 or args.workers < 1 or args.workers > (os.cpu_count() or 1):
        parser.error("Ungültige Partien- oder Prozessanzahl")
    tasks = [(i, min(10000, args.games-i), args.seed)
             for i in range(0, args.games, 10000)]
    print(f"Web Skat AI Benchmark 0.7.2 | Python {platform.python_version()}")
    print(f"System: {platform.system()} | Logische CPUs: {os.cpu_count()}")
    print(f"Partien: {args.games:,} | Prozesse: {args.workers}", flush=True)
    begin = time.perf_counter()
    done = 0
    if args.workers == 1:
        for task in tasks:
            done += simulate(task)
            print(f"{done:,}/{args.games:,}", flush=True)
    else:
        with ProcessPoolExecutor(max_workers=args.workers) as pool:
            for count in pool.map(simulate, tasks):
                done += count
                print(f"{done:,}/{args.games:,}", flush=True)
    elapsed = time.perf_counter() - begin
    print(f"Laufzeit: {elapsed:.3f} s")
    print(f"Partien/s: {done/elapsed:,.2f}")
    print(f"Kartenzuege/s: {30*done/elapsed:,.2f}")


if __name__ == "__main__":
    main()
