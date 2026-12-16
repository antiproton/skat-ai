"""Web Skat AI | 16.12.2026 | 0.8.6
ChatGPT / Dr. R. Urban | MIT
"""
from math import log, sqrt
from monte_carlo import sampler, Game, POINTS, legal_cards, memory, heuristic


def choose(hand, trick, history, mode, player, declarer, rng, samples=32):
    legal = legal_cards(hand, [c for _,c in trick], mode)
    if len(legal) == 1 or mode == "null":
        return memory(hand, trick, history, mode, player, declarer)
    sample = sampler(hand, trick, history, mode, player)
    scores = {c: [0, 0] for c in legal}
    active = list(legal)
    differences = {(a,b): [0,0] for a in legal for b in legal if a != b}
    preferred = memory(hand, trick, history, mode, player, declarer)
    budget = samples * len(legal)
    used = 0
    rounds = 0
    while used + len(active) <= budget:
        hands, skat = sample(rng)
        outcomes = {}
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
            outcomes[candidate] = int(won if player == declarer else not won)
            scores[candidate][0] += outcomes[candidate]
            scores[candidate][1] += eyes if player == declarer else 120-eyes
        used += len(active)
        rounds += 1
        for a in active:
            for b in active:
                if a != b:
                    differences[a,b][0] += outcomes[a] - outcomes[b]
                    differences[a,b][1] += 1
        if rounds >= 16 and rounds % 8 == 0 and len(active) > 1:
            leader = max(active, key=lambda c: (*scores[c], c == preferred))
            # One-sided Hoeffding bound for paired differences in [-1, 1].
            # Union bound across ordered pairs and all possible inspection rounds.
            alpha = 0.05 / (len(legal) * (len(legal)-1) * max(1, budget // 8))
            survivors = [leader]
            for c in active:
                if c == leader:
                    continue
                total, n = differences[leader,c]
                radius = sqrt(2 * log(1 / alpha) / n)
                if total / n <= radius:
                    survivors.append(c)
            active = survivors
            if len(active) == 1:
                break
    return max(active, key=lambda c: (*scores[c], c == preferred))
