"""Web Skat AI | 16.12.2026 | 0.8.3
ChatGPT / Dr. R. Urban | MIT
"""
import argparse
import random
from skat_engine import DECK, Game, POINTS
from strategy import choose
from memory_strategy import choose as choose_memory
from monte_carlo import choose as choose_mc


def play(deck, mode, dealer, declarer, strategy, rng, samples):
    mc_rng = random.Random(rng.getstate()[1][1])
    game = Game(mode, [deck[:10], deck[10:20], deck[20:30]], deck[30:], dealer)
    while game.turn is not None:
        p = game.turn
        if strategy == 3 and p == declarer:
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


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--games", type=int, default=10000)
    parser.add_argument("--seed", type=int, default=20261216)
    parser.add_argument("--samples", type=int, default=8)
    args = parser.parse_args()
    if args.samples < 1:
        parser.error("--samples must be positive")
    if args.games < 1:
        parser.error("--games must be positive")
    rng = random.Random(args.seed)
    wins = [0, 0, 0, 0]
    eyes = [0, 0, 0, 0]
    for i in range(args.games):
        deck = rng.sample(DECK, len(DECK))
        mode = ("C", "S", "H", "D", "grand")[i % 5]
        dealer, declarer = i % 3, (i // 3) % 3
        seed = rng.randrange(2**32)
        for j in range(4):
            result = play(deck, mode, dealer, declarer, j, random.Random(seed), args.samples)
            wins[j] += result >= 61
            eyes[j] += result
    print(f"Paired deals: {args.games:,} | Seed: {args.seed}")
    for j, name in enumerate(("Random", "Heuristic", "Memory", "Monte Carlo")):
        print(f"{name}: {wins[j]/args.games:.2%} wins | {eyes[j]/args.games:.2f} mean eyes")


if __name__ == "__main__":
    main()
