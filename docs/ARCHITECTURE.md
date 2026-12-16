# Architektur

Stand 16.12.2026, konzeptionelle Bestandsbeschreibung.

PHP: Karten, Regeln, Spielzustand, Reizen, Bewertung, Drücken, Abrechnung und Bot-Simulation. JavaScript: Wiedergabe vorberechneter Bot-Partien, Kartenanzeige, Bedienung, Sprachausgabe und lokales Protokoll. PHP-Sitzung hält Partie, Browser speichert Wiedergabefortschritt. Deutsch/Englisch über Sprachwahl. Python: unabhängige Regelengine, Vergleichstests, Forschungsstrategien und parallele Benchmarks. MySQL als geplante Persistenzschicht.

Bot-vs-Bot darf offene Karten zeigen. Mensch-vs-Bot benötigt serverseitige Zustandsmaschine, gefilterte öffentliche Antworten, serverseitige Zugvalidierung, CSRF-Schutz und Wiederaufnahme. Keine verdeckten Karten im Client. Python-KI ist noch nicht in den Webspielbetrieb integriert. Keine Behauptung vollständiger Regelkonformität oder Sicherheitsprüfung.
