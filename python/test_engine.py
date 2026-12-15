"""Web Skat AI | 15.12.2026 | Version 0.7.0 | ChatGPT / Dr. R. Urban | MIT"""
import random
import unittest
from skat_engine import DECK, MODES, POINTS, Game, legal_cards, trick_winner


class EngineTest(unittest.TestCase):
    def test_rules(self):
        self.assertEqual(trick_winner(["SJ", "CJ", "CA"], "C"), 1)
        self.assertEqual(trick_winner(["C10", "CK", "CA"], "null"), 2)
        self.assertEqual(trick_winner(["C10", "CK", "C7"], "grand"), 0)
        self.assertEqual(legal_cards(["CJ", "C7", "SA"], ["HJ"], "grand"), ["CJ"])

    def test_games(self):
        rng = random.Random(20261215)
        for mode in MODES:
            for i in range(100):
                deck = list(DECK)
                rng.shuffle(deck)
                game = Game(mode, [deck[:10], deck[10:20], deck[20:30]], deck[30:], i % 3)
                while game.turn is not None:
                    game.play(game.turn, rng.choice(game.legal()))
                self.assertEqual(len(game.history), 10)
                self.assertEqual(sum(game.points) + sum(POINTS[c[1:]] for c in game.skat), 120)
                self.assertEqual(sorted(c for plays, _, _ in game.history for _, c in plays) + [], sorted(deck[:30]))


if __name__ == "__main__":
    unittest.main()
