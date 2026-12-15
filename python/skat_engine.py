"""Web Skat AI | 15.12.2026 | Version 0.7.0
Ersteller: ChatGPT / Dr. R. Urban | MIT
"""
SUITS = "CSHD"
RANKS = ("7", "8", "9", "10", "J", "Q", "K", "A")
DECK = tuple(s + r for s in SUITS for r in RANKS)
POINTS = dict(zip(RANKS, (0, 0, 0, 10, 2, 3, 4, 11)))
MODES = (*SUITS, "grand", "null")


def effective_suit(card, mode):
    if mode != "null" and (card[1:] == "J" or card[0] == mode):
        return "trump"
    return card[0]


def strength(card, mode):
    if mode != "null" and card[1:] == "J":
        return 20 + 3 - SUITS.index(card[0])
    order = ("7", "8", "9", "10", "J", "Q", "K", "A") if mode == "null" else ("7", "8", "9", "Q", "K", "10", "A")
    return order.index(card[1:])


def legal_cards(hand, trick, mode):
    if not trick:
        return list(hand)
    lead = effective_suit(trick[0], mode)
    return [c for c in hand if effective_suit(c, mode) == lead] or list(hand)


def trick_winner(trick, mode):
    if len(trick) != 3:
        raise ValueError("Drei Karten erforderlich")
    lead = effective_suit(trick[0], mode)
    def key(card):
        suit = effective_suit(card, mode)
        return (2 if suit == "trump" else 1 if suit == lead else 0, strength(card, mode))
    return max(range(3), key=lambda i: key(trick[i]))


class Game:
    def __init__(self, mode, hands, skat, dealer=2):
        if mode not in MODES or dealer not in range(3):
            raise ValueError("Ungültige Spielparameter")
        if len(hands) != 3 or any(len(h) != 10 for h in hands) or len(skat) != 2:
            raise ValueError("Ungültige Verteilung")
        if sorted([c for h in hands for c in h] + list(skat)) != sorted(DECK):
            raise ValueError("Ungültiger Kartenbestand")
        self.mode = mode
        self.hands = [list(h) for h in hands]
        self.skat = list(skat)
        self.turn = (dealer + 1) % 3
        self.trick = []
        self.history = []
        self.points = [0, 0, 0]

    def legal(self):
        return [] if self.turn is None else legal_cards(self.hands[self.turn], [c for _, c in self.trick], self.mode)

    def play(self, player, card):
        if self.turn is None or player != self.turn or card not in self.legal():
            raise ValueError("Unzulässiger Zug")
        self.hands[player].remove(card)
        self.trick.append((player, card))
        if len(self.trick) < 3:
            self.turn = (player + 1) % 3
            return
        cards = [c for _, c in self.trick]
        winner = self.trick[trick_winner(cards, self.mode)][0]
        points = sum(POINTS[c[1:]] for c in cards)
        self.points[winner] += points
        self.history.append((self.trick, winner, points))
        self.trick = []
        self.turn = None if len(self.history) == 10 else winner
