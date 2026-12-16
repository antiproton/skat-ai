"""Web Skat AI | 16.12.2026 | 0.8.3
ChatGPT / Dr. R. Urban | MIT
"""
from functools import lru_cache
from skat_engine import Game, POINTS, effective_suit, legal_cards
from memory_strategy import card_memory, choose as memory
from strategy import choose as heuristic


def sampler(hand, trick, history, mode, player):
    unknown, voids = card_memory(hand, trick, history, mode)
    cards = sorted(unknown)
    opponents = [p for p in range(3) if p != player]
    played = [p for h in history for p, _ in h[0]] + [p for p, _ in trick]
    capacities = tuple(10 - played.count(p) for p in opponents) + (2,)
    allowed = [tuple(i for i, p in enumerate(opponents)
                     if effective_suit(c, mode) not in voids[p]) + (2,)
               for c in cards]

    @lru_cache(None)
    def count(i, remaining):
        if i == len(cards):
            return int(not any(remaining))
        return sum(count(i+1, tuple(n-(j == slot) for j,n in enumerate(remaining)))
                   for slot in allowed[i] if remaining[slot])

    def sample(rng):
        groups = [[], [], []]
        remaining = capacities
        for i, card in enumerate(cards):
            options = []
            for slot in allowed[i]:
                if remaining[slot]:
                    nxt = tuple(n-(j == slot) for j,n in enumerate(remaining))
                    weight = count(i+1, nxt)
                    if weight:
                        options.append((slot, nxt, weight))
            ticket = rng.randrange(sum(o[2] for o in options))
            for slot, nxt, weight in options:
                if ticket < weight:
                    groups[slot].append(card)
                    remaining = nxt
                    break
                ticket -= weight
        hands = [[], [], []]
        hands[player] = list(hand)
        for i,p in enumerate(opponents):
            hands[p] = groups[i]
        return hands, groups[2]
    return sample


def choose(hand, trick, history, mode, player, declarer, rng, samples=8):
    legal = legal_cards(hand, [c for _,c in trick], mode)
    if len(legal) == 1 or mode == "null":
        return memory(hand, trick, history, mode, player, declarer)
    sample = sampler(hand, trick, history, mode, player)
    scores = {c: [0, 0] for c in legal}
    for _ in range(samples):
        hands, skat = sample(rng)
        for candidate in legal:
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
    preferred = memory(hand, trick, history, mode, player, declarer)
    return max(legal, key=lambda c: (*scores[c], c == preferred))
