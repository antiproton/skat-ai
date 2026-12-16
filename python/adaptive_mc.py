"""Web Skat AI | 16.12.2026 | 0.8.5
ChatGPT / Dr. R. Urban | MIT
"""
from monte_carlo import sampler, Game, POINTS, legal_cards, memory, heuristic


def choose(hand, trick, history, mode, player, declarer, rng, samples=32):
    legal = legal_cards(hand, [c for _,c in trick], mode)
    if len(legal) == 1 or mode == "null":
        return memory(hand, trick, history, mode, player, declarer)
    sample = sampler(hand, trick, history, mode, player)
    scores = {c: [0, 0] for c in legal}
    active = list(legal)
    preferred = memory(hand, trick, history, mode, player, declarer)
    budget = samples * len(legal)
    used = 0
    rounds = 0
    while used + len(active) <= budget:
        hands, skat = sample(rng)
        for candidate in active:
            game = Game.__new__(Game)
            game.mode = mode
            game.hands = [h.copy() for h in hands]
            game.skat = skat.copy()
            game.turn = player
            game.trick = list(trick)
            game.history = list(history)
            game.points = [0, 0, 0]
            for _, winner, points in history:
                game.points[winner] += points
            game.play(player, candidate)
            while game.turn is not None:
                p = game.turn
                card = heuristic(game.hands[p], game.trick, mode, p, declarer)
                game.play(p, card)
            eyes = game.points[declarer] + sum(POINTS[c[1:]] for c in skat)
            won = eyes >= 61
            scores[candidate][0] += int(won if player == declarer else not won)
            scores[candidate][1] += eyes if player == declarer else 120-eyes
        used += len(active)
        rounds += 1
        if rounds >= max(4, samples // 2) and rounds % max(4, samples // 2) == 0 and len(active) > 2:
            active.sort(key=lambda c: (*scores[c], c == preferred), reverse=True)
            active = active[:(len(active) + 1) // 2]
    return max(active, key=lambda c: (*scores[c], c == preferred))
