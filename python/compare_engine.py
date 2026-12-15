"""Web Skat AI | 15.12.2026 | 0.7.1 | ChatGPT / Dr. R. Urban | MIT"""
import json
import sys
from skat_engine import Game

with open(sys.argv[1], encoding="utf-8") as source:
    cases = json.load(source)
for i, case in enumerate(cases):
    game = Game(case["mode"], case["hands"], case["skat"], case["dealer"])
    for step in case["steps"]:
        assert game.turn == step["player"], (i, "turn")
        assert sorted(game.legal()) == sorted(step["legal"]), (i, "legal")
        game.play(step["player"], step["card"])
        assert game.points == step["points"], (i, "points")
        assert game.turn == step["next"], (i, "next")
    assert game.turn is None
    assert [winner for _, winner, _ in game.history] == case["winners"], (i, "winners")
print(f"OK: {len(cases)} PHP/Python games, {len(cases)*30} moves")
