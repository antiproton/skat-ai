# Architektur

Stand 16.12.2026, konzeptionelle Bestandsbeschreibung.

PHP: Karten, Regeln, Spielzustand, Reizen, Bewertung, Drücken, Abrechnung und Bot-Simulation. JavaScript: Wiedergabe vorberechneter Bot-Partien, Kartenanzeige, Bedienung, Sprachausgabe und lokales Protokoll. PHP-Sitzung hält Partie, Browser speichert Wiedergabefortschritt. Deutsch/Englisch über Sprachwahl. Python: unabhängige Regelengine, Vergleichstests, Forschungsstrategien und parallele Benchmarks. MySQL als geplante Persistenzschicht.

Bot-vs-Bot darf offene Karten zeigen. Mensch-vs-Bot benötigt serverseitige Zustandsmaschine, gefilterte öffentliche Antworten, serverseitige Zugvalidierung, CSRF-Schutz und Wiederaufnahme. Keine verdeckten Karten im Client. Python-KI ist noch nicht in den Webspielbetrieb integriert. Keine Behauptung vollständiger Regelkonformität oder Sicherheitsprüfung.

0.9.0: human.php rendert ausschließlich eigene Karten und generische Kartenrückseiten; keine Bot-Frames im Mensch-Modus. Separate Sitzungsdaten human_deal; CSRF-geschütztes Neugeben. Noch keine interaktive Zustandsmaschine.

0.9.1: Reizzustand und Bot-Limits in PHP-Sitzung, CSRF und Log-Revisionsprüfung für Reizaktionen. Bestehende Reizwerttabelle wiederverwendet; vollständige Regelvalidierung offen.

## 0.9.3 – Skataufnahme und Drücken
Mensch: Wahl Aufnahme/Hand, zwölf Karten bei Aufnahme, zwei eindeutige Karten serverseitig validiert und gespeichert. Bots: bestehende Bewertungs- und Drückheuristik, Handoption. Separate Sitzungsphase choice/discard/announce. Spielansage folgt in 0.9.4. Browser- und Systemabnahme ausstehend; Bot-Vorgang zunächst ohne Animation.
