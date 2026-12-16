"""Web Skat AI | 16.12.2026 | 0.8.7
ChatGPT / Dr. R. Urban | MIT
"""
import argparse
import random
import time
import os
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


def evaluate(task):
    deck, mode, dealer, declarer, seed, samples = task
    return [play(deck, mode, dealer, declarer, j, random.Random(seed), samples)
            for j in range(7)]


def tasks(args):
    rng = random.Random(args.seed)
    for i in range(args.games):
        deck = rng.sample(DECK, len(DECK))
        mode = ("C", "S", "H", "D", "grand")[i % 5]
        yield deck, mode, i % 3, (i // 3) % 3, rng.randrange(2**32), args.samples


def report(results, args, start):
    wins = [0] * 7
    eyes = [0] * 7
    last_update = start
    for done, results_row in enumerate(results, 1):
        for j, result in enumerate(results_row):
            wins[j] += result >= 61
            eyes[j] += result
        now = time.perf_counter()
        if done == args.games or now - last_update >= 1:
            elapsed = now - start
            eta = elapsed / done * (args.games - done)
            filled = 30 * done // args.games
            bar = "#" * filled + "-" * (30 - filled)
            print(f"\r[{bar}] {done/args.games:6.1%} | {done:,}/{args.games:,} | "
                  f"Laufzeit: {elapsed:.0f}s | Rest: ca. {eta:.0f}s | "
                  f"MC: {wins[3]/done:.2%} | Memory MC: {wins[6]/done:.2%}", end="", flush=True)
            last_update = now
    print()
    print(f"Gesamtlaufzeit: {time.perf_counter()-start:.2f}s")
    print(f"Paired deals: {args.games:,} | Seed: {args.seed}")
    for j, name in enumerate(("Random", "Heuristic", "Memory", "Monte Carlo", "Adaptive MC", "Confidence MC", "Memory MC")):
        print(f"{name}: {wins[j]/args.games:.2%} wins | {eyes[j]/args.games:.2f} mean eyes")


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--games", type=int, default=10000)
    parser.add_argument("--seed", type=int, default=20261216)
    parser.add_argument("--samples", type=int, default=8)
    parser.add_argument("--workers", type=int, default=1)
    args = parser.parse_args()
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
