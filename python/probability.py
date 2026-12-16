"""Web Skat AI | 16.12.2026 | 0.8.2
ChatGPT / Dr. R. Urban | MIT
"""
from functools import lru_cache
from skat_engine import DECK, effective_suit
from memory_strategy import card_memory


def probabilities(hand, trick, history, mode, player, known_skat=()):
    """Exact marginals under uniform deals consistent with public evidence."""
    unknown, voids = card_memory(hand, trick, history, mode)
    unknown -= set(known_skat)
    opponents = [p for p in range(3) if p != player]
    played = [p for h in history for p, _ in h[0]] + [p for p, _ in trick]
    capacities = tuple(10 - played.count(p) for p in opponents) + (2 - len(known_skat),)
    cards = sorted(unknown)
    allowed = [tuple(i for i, p in enumerate(opponents)
                     if effective_suit(c, mode) not in voids[p]) + (2,)
               for c in cards]
    if sum(capacities) != len(cards) or min(capacities) < 0:
        raise ValueError("Inconsistent card counts")

    @lru_cache(None)
    def count(i, remaining):
        if i == len(cards):
            return int(not any(remaining))
        total = 0
        for slot in allowed[i]:
            if remaining[slot]:
                nxt = list(remaining)
                nxt[slot] -= 1
                total += count(i + 1, tuple(nxt))
        return total

    total = count(0, capacities)
    if not total:
        raise ValueError("No compatible distribution")
    prefix = {capacities: 1}
    result = {}
    for i, card in enumerate(cards):
        weights = [0, 0, 0]
        following = {}
        for remaining, ways in prefix.items():
            for slot in allowed[i]:
                if remaining[slot]:
                    nxt = list(remaining)
                    nxt[slot] -= 1
                    nxt = tuple(nxt)
                    suffix = count(i + 1, nxt)
                    if suffix:
                        weights[slot] += ways * suffix
                        following[nxt] = following.get(nxt, 0) + ways
        result[card] = dict(zip(opponents + ["skat"], (w / total for w in weights)))
        prefix = following
    return result
