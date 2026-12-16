"""Web Skat AI | 16.12.2026 | 0.8.0
ChatGPT / Dr. R. Urban | MIT
"""
from skat_engine import POINTS, effective_suit, strength


def choose(hand, trick, mode, player, declarer):
    """Choose from own cards and public trick only."""
    from skat_engine import legal_cards
    legal = legal_cards(hand, [c for _, c in trick], mode)
    def cost(c):
        return (effective_suit(c, mode) == "trump", POINTS[c[1:]], strength(c, mode))
    if mode == "null":
        # Experimental heuristic: declarer sheds high cards, defenders lead low.
        return (max if player == declarer else min)(legal, key=lambda c: strength(c, mode))
    if not trick:
        return max(legal, key=lambda c: (c[1:] == "A" and effective_suit(c, mode) != "trump", strength(c, mode)))
    lead = effective_suit(trick[0][1], mode)
    def key(c):
        suit = effective_suit(c, mode)
        return (2 if suit == "trump" else 1 if suit == lead else 0, strength(c, mode))
    winner, winning_card = max(trick, key=lambda entry: key(entry[1]))
    partner_winning = player != declarer and winner != declarer
    winners = [c for c in legal if key(c) > key(winning_card)]
    if partner_winning and len(trick) == 2:
        return max(legal, key=lambda c: (key(c) <= key(winning_card), POINTS[c[1:]], -strength(c, mode)))
    if winners and not partner_winning:
        return min(winners, key=cost)
    return min(legal, key=cost)
