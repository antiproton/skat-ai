"""Web Skat AI | 16.12.2026 | 0.8.1
ChatGPT / Dr. R. Urban | MIT
"""
from skat_engine import DECK, POINTS, effective_suit, strength
from strategy import choose as baseline


def card_memory(hand, trick, history, mode):
    seen = set(hand)
    voids = [set() for _ in range(3)]
    for plays in [h[0] for h in history] + [trick]:
        if not plays:
            continue
        lead = effective_suit(plays[0][1], mode)
        for player, card in plays:
            seen.add(card)
            if effective_suit(card, mode) != lead:
                voids[player].add(lead)
    return set(DECK) - seen, voids


def choose(hand, trick, history, mode, player, declarer):
    unknown, voids = card_memory(hand, trick, history, mode)
    if mode != "null" and not trick and player == declarer:
        def master(card):
            suit = effective_suit(card, mode)
            return not any(effective_suit(c, mode) == suit and
                           strength(c, mode) > strength(card, mode)
                           for c in unknown)
        opponents = [p for p in range(3) if p != player]
        trump_possible = any(effective_suit(c, mode) == "trump" for c in unknown)
        safe = [c for c in hand if master(c) and
                (effective_suit(c, mode) == "trump" or not trump_possible or
                 all(effective_suit(c, mode) not in voids[p] or
                     "trump" in voids[p] for p in opponents))]
        if safe:
            return max(safe, key=lambda c: (POINTS[c[1:]], strength(c, mode)))
    return baseline(hand, trick, mode, player, declarer)
