"""Web Skat AI | 16.12.2026 | 0.8.2
ChatGPT / Dr. R. Urban | MIT
"""
import random
import unittest
from skat_engine import DECK, Game, effective_suit
from probability import probabilities
from memory_strategy import card_memory


class ProbabilityTests(unittest.TestCase):
    def test_initial(self):
        result = probabilities(DECK[:10], [], [], "grand", 0)
        self.assertEqual(len(result), 22)
        for row in result.values():
            self.assertAlmostEqual(row[1], 10 / 22)
            self.assertAlmostEqual(row[2], 10 / 22)
            self.assertAlmostEqual(row["skat"], 2 / 22)

    def test_random_positions(self):
        rng = random.Random(20261216)
        for mode in ("C", "S", "H", "D", "grand", "null"):
            for _ in range(10):
                deck = rng.sample(DECK, 32)
                game = Game(mode, [deck[:10], deck[10:20], deck[20:30]], deck[30:])
                for _ in range(rng.randrange(30)):
                    game.play(game.turn, rng.choice(game.legal()))
                p = game.turn
                for known in ((), tuple(game.skat)):
                    result = probabilities(game.hands[p], game.trick, game.history, mode, p, known)
                    _, voids = card_memory(game.hands[p], game.trick, game.history, mode)
                    for card, row in result.items():
                        self.assertAlmostEqual(sum(row.values()), 1)
                        for q in range(3):
                            if q != p and effective_suit(card, mode) in voids[q]:
                                self.assertEqual(row[q], 0)
                    for q in range(3):
                        if q != p:
                            self.assertAlmostEqual(sum(row[q] for row in result.values()), len(game.hands[q]))
                    self.assertAlmostEqual(sum(row["skat"] for row in result.values()), 2-len(known))


if __name__ == "__main__":
    unittest.main()
