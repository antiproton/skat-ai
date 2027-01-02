# Web Skat AI

**Deutsch** · [English](README.en.md)

**ChatGPT entwickelt Web Skat AI. Dr. R. Urban leitet das Projekt und testet das Spiel.**

[Skat spielen oder drei Bots beobachten](https://netreal.de/skat-ai/) · [Installation](#installation) · [Dokumentation](#projektdokumentation)

Die Startseite **Online Skat** führt zu allen vier Spielmodi. Online kannst du einen Tisch eröffnen, wartende Spieler finden oder deine Partie fortsetzen. Das Bot-Training erscheint bei entsprechender Freigabe.

Spiele gegen zwei Bots oder beobachte drei Bots beim Reizen und Spielen. Passe Kartengröße, Tempo und Sprachausgabe an. Pausiere die Partie, gehe schrittweise vor oder prüfe Protokoll und Abrechnung.

Nach dem zehnten Stich zeigt die **Spielabrechnung** alle drei Spieler, den Skat und das Stichprotokoll. Bei drei Bots bleibt der letzte Stich drei Sekunden sichtbar. Bis zur nächsten Runde kannst du die Abrechnung erneut öffnen und das Protokoll als JSON herunterladen.

Das Projekt untersucht autonome Entwicklung unter menschlicher Aufsicht. Monte-Carlo-Simulationen unterstützen die Spielwahl und das Farbspiel.

### Skat AI V6 am Spieltisch

Seit 0.9.9.141 spielen die Bots in neuen Partien mit der Arena-Strategie V6. Das gilt auch für klassische Partien mit Reizung. Die historischen Trainingsvergleiche und freie Simulationen ohne Alleinspieler behalten ihre bisherigen Strategien.

V6 läuft vollständig in PHP. Seit 0.9.9.142 übernimmt das Spiel beim ersten Aufruf ein gültiges Reizmodell aus `../skat-bot-arena/.arena/v3.json` in den geschützten Ordner `data/v3.json`, sofern dort noch keine Datei liegt. Bei **Lokales Reizmodell aktiv** spielt V6 unabhängig von der Arena. Ein erneutes Training in der Arena ändert diese Kopie nicht. Für ein Update oder den Umzug auf einen anderen Server nur die gewünschte Modelldatei als `data/v3.json` übertragen. Spielstände, Sitzungen und die übrigen Daten bleiben vor Ort. Git ignoriert die Modelldatei. Fehlt ein gültiges Modell, bleiben Simulationen und Endspielberechnung mit den Basis-Reizgrenzen aktiv.

Tests mit `php tests/v6_test.php` und `php tests/v6_model_test.php`.

## Online spielen

Unter dem Spielangebot stehen „Spieler online“, „Aktive Spiele“ und „Wartende Spieler“. Aktive Spiele zählen laufende Online-Serien mit allen menschlichen Spielern anwesend. Wartende Spieler zählen Menschen an offenen Tischen.

„Wer ist online?“ zeigt aktive Sitzungen, öffentliche Spielernamen am Tisch und die Zahl der übrigen Gäste. Die eigene Sitzung zählt mit, Bots nicht. Die Liste aktualisiert sich alle 15 Sekunden. Nach 60 Sekunden ohne Rückmeldung entfällt der Eintrag.

Am Spieltisch oder in der [Lobby](http://localhost/skat-ai/online.php) **Online-Spielangebot machen** wählen. Der Browser merkt sich deinen Namen für Angebote und Beitritte. Wähle 3 bis 36 Spiele in Dreierschritten. Bei **Mensch vs. Bot vs. Bot** startet der Countdown mit **Spiel starten**. Bei **Mensch vs. Mensch vs. Bot** oder **Mensch vs. Mensch vs. Mensch** kannst du ein Angebot veröffentlichen. Angebote mit gleicher Variante und Serienlänge werden automatisch an einem Tisch zusammengeführt. Bei voller Besetzung startet der Countdown. In der Seitenleiste zeigt „Wartende Spieler“ die Zahl offener Tische und blinkt bei Angeboten goldfarben. Bei reduzierter Bewegung bleibt die Markierung statisch. Bei einem neuen Angebot öffnet sich „Wartende Spieler“ automatisch mit dem neuen Tisch. Nach dem Schließen bleibt dasselbe Angebot im Tab über die Schaltfläche erreichbar. Namen eingeben, Tisch und Variante prüfen und **Beitreten** wählen. Mit **Online-Partie fortsetzen** gelangst du an deinen bestehenden Tisch. Namen und Angebote sind öffentlich. Für jeden Platz einen eigenen Browser oder ein eigenes Profil verwenden.

Nach der Veröffentlichung schließt sich das Fenster. Die Startseite zeigt die belegten Plätze und Namen. Dort kann der Gastgeber das Angebot zurückziehen. Ein offenes Angebot bleibt auch an lokalen Tischen, im Spielprotokoll und im Bot-Training aktiv. Sobald der Tisch voll ist, öffnet er sich im sichtbaren Skat-Tab. Sobald alle Plätze besetzt sind, zählt der Tisch vor dem ersten Spiel drei Sekunden herunter. Menschen dürfen sofort ausspielen. Die erste neue Karte ersetzt den Stich, sonst verschwindet er nach fünf Sekunden. Der Bot wartet vor dem Ausspiel fünf Sekunden. „Letzter Stich“ zeigt weiterhin Gewinner, Augen und Kartenkürzel. Zwischen den Spielen erscheinen nur die Spielnummer, die Gesamtpunkte und ein Countdown von vier Sekunden. Bei eingeschaltetem Spielton piept der Countdown vor dem nächsten Spiel einmal pro Sekunde. Der letzte Ton ist höher. Danach startet das nächste Spiel automatisch. Eingepasste Spiele zählen mit null Punkten. Das Abschlussfenster zeigt nur die Gesamtpunkte. Mit „Weiterspielen“ beginnt am selben Tisch eine neue Serie gleicher Länge mit null Punkten, sobald alle menschlichen Spieler zugestimmt haben. Nach einem Browserneustart führt „Online-Partie fortsetzen“ auf der Hauptseite zurück zum aktiven Tisch. Dafür muss das Sitzplatz-Cookie im selben Browserprofil erhalten bleiben. Wer einen laufenden Tisch verlässt, schließt ihn für alle. Nach 2 Minuten ohne Spielaktion erscheint ein Countdown. Nach insgesamt 20 Minuten schließt der Tisch für alle. Ein Spielzug setzt die Frist zurück, Chat und Neuladen verlängern sie nicht. Keine Anmeldung und keine Elo-Wertung im Online-Modus.

**Runde aufgeben und Tisch verlassen** schließt nach Bestätigung den Spielraum und alle Chats für alle Spieler. Alle kehren in die Lobby zurück. Der Server löscht den Tisch und die zugehörigen Chatdaten.

Ab 900 Pixeln Breite stehen die Chats rechts neben dem Online-Spieltisch. Auf schmaleren Bildschirmen stehen sie darunter. **Ton an** aktiviert Hinweistöne und liest neue Reizaktionen und ausgespielte Karten mit Spielernamen vor. Die Sprachausgabe benötigt eine passende Browserstimme. **Textchat** öffnet den Chat am Tisch. Vorlesen ist optional. Nach dem Neuladen bleibt der Chat geschlossen. Die letzten 50 Nachrichten mit je bis zu 500 Zeichen und die Verbindungsdaten liegen unter `data/online/` und werden mit dem Tisch gelöscht.

**Sprachchat** und **Videochat** erfordern HTTPS oder localhost. Erst wenn alle Menschen zustimmen, fragt der Browser nach dem Mikrofon und bei Video nach der Kamera. Video- und Sprachchat teilen ein Fenster. Der Anruf bleibt über Spielwechsel hinweg aktiv und endet für alle, wenn jemand den Tisch verlässt. Bei drei Menschen wählst du per Namen das große Bild. Beide Mitspieler bleiben hörbar. Mikrofon und Kamera lassen sich getrennt schalten. Beenden trennt den Gruppenanruf. WebRTC nutzt standardmäßig Google STUN und direkte Verbindungen. Dabei können Mitspieler die IP-Adresse sehen. Ohne TURN können manche Netze Anrufe verhindern. Der Server speichert keine Bild- oder Tondaten.

## Spielansage im Mensch-Modus

Nach dem Reizen **Hand spielen** oder **Skat aufnehmen** wählen. Nach der Aufnahme erst zwei Karten drücken. Dann **Spielansage** öffnen, die Variante auswählen und mit **Ansagen** bestätigen.

| Entscheidung | Farbe oder Grand | Nullspiele |
|---|---|---|
| Skat aufgenommen | Einfach | Null (23), Null ouvert (46) |
| Hand gespielt | Einfach, Schneider angesagt, Schwarz angesagt oder ouvert | Null Hand (35), Null ouvert Hand (59) |

Der Reizwert steht über der Auswahl. Zu niedrige Nullwerte sind gesperrt. Bei Ouvert sieht die Gegenpartei vor dem ersten Ausspiel die zehn Karten des Alleinspielers. Bei Schneider angesagt braucht er mindestens 90 Augen, bei Schwarz angesagt und offenen Farb- oder Grandspielen alle zehn Stiche. Bei Null darf er keinen Stich machen. Die Anwendung spielt weiterhin zehn Stiche für das vollständige Protokoll.

## Technik

Das Spiel nutzt PHP, JavaScript und JSON. PHP speichert die Laufzeitdaten unter `data/`. Eine unabhängige Python-3.13-Engine prüft PHP-Ergebnisse und simuliert parallel.

## Bot-Training

[Training unter XAMPP](http://localhost/skat-ai/training/) öffnen. Voreinstellung 20 000, maximal 50 000. Tab offen lassen. Pause, Fortsetzen und JSON-Export sind möglich. Gespeicherte Wertungen bleiben unverändert.

- **Bot-Serie** mit drei aktuellen Bots ab je 1000 Elo.
- **Strategievergleich** für das Ausspielen. Taktik 3 und 4 spielen mit identischen Karten und derselben Reizung. Das 95-%-Intervall gilt für die gesamte Siegdifferenz.
- **Reizvergleich** mit Taktik 4. Nur der wechselnde Testplatz ändert seine Blattbewertung. Vergleiche die Punkte je Gebung, da der Bot unterschiedlich oft Alleinspieler wird. [Reizergebnisse](docs/BENCHMARK_HISTORY.md#09911-20122026)
- **Gegenspielvergleich** mit Taktik 4 und 5. Beide Verteidiger wechseln gemeinsam, der Alleinspieler bleibt bei Taktik 4. [Ergebnisse](docs/BENCHMARK_HISTORY.md#09912-20122026)
- **Drückvergleich** mit Taktik 5. Bei 20 000 Spielen wird jede der 10 000 Gebungen zweimal gespielt. Für A und B erhält der Alleinspieler jeweils dieselben zwölf Karten. Vergleiche die Siegquoten und die Gesamtaugen einschließlich Skat. [Ergebnisse und Befehle](docs/BENCHMARK_HISTORY.md#09913-20122026)

Bei Farbspielen mit Skataufnahme bewertet der Bot alle 66 Kartenpaare. Er erhält die Trumpfstärke und berücksichtigt neben den gedrückten Augen auch Asse, geschützte Zehnen und kurze Nebenfarben. Die drei älteren Vergleiche behalten die bisherige Drückstrategie.

## Installation

Ab **0.9.9.15** genügt Apache mit PHP ab 8.0.28. MySQL entfällt. Alte Daten bleiben separat erhalten. Die drei Bots starten im Dateispeicher mit je 1000 Elo. Vor dem Wechsel Partien beenden und Trainingsstände exportieren. Alte Sitzungen werden nicht übernommen.

### Einstellungen

[config.php](config.php) enthält die Vorgaben für beide Online-Varianten, lokales Spiel, Chat und Training. `_s` steht für Sekunden, `_ms` für Millisekunden. Unter `online` steuern `start_s`, `trick_s`, `last_trick_s` und `standings_s` die vier Pausen. `warn_s` und `close_s` zählen beide ab dem letzten Spielzug. Die Vorgabe `default_games` muss in der jeweiligen Liste `games` stehen.

Eigene Werte vor einem Update sichern und in die neue Konfiguration übernehmen. Nach Änderungen die Seite neu laden. Gespeicherte Sprache, Spielmodus, Ton, Kartengröße und Tempo haben Vorrang. Keine Zugangsdaten eintragen. Die Zeitangaben in dieser Anleitung gelten für die Standardwerte.

### XAMPP unter Windows

**Erstinstallation** – Mit GitHub Desktop nach `C:\xampp\htdocs\skat-ai` klonen. Apache starten. PHP braucht Schreibrechte in `data/`. Apache muss `data/.htaccess` anwenden. Eine harmlose Datei `data/probe.txt` anlegen und [aufrufen](http://localhost/skat-ai/data/probe.txt). Nur bei HTTP 403 fortfahren. Danach die Datei entfernen.

**Update** – Auf `main` **Fetch origin** und **Pull origin** wählen. Zugriffsschutz wie oben prüfen. [Spiel](http://localhost/skat-ai/) und [20 Testmodule](http://localhost/skat-ai/tests/) öffnen. [Speicherung und Sicherung](storage/README.md).

### IONOS mit FileZilla

Zuerst die passwortgeschützte Testkopie `/netreal/skat-ai-test/` aktualisieren, anschließend `/netreal/skat-ai/`. Pro Installation ein eigenes `data/` anlegen. Nur `data/.htaccess` übertragen und den Schutz mit einer Testdatei wie oben prüfen. Keine lokalen Laufzeitdaten hochladen. Bestehenden Verzeichnisschutz und private Einstellungen erhalten.

**Erstinstallation** – Zusätzlich zur folgenden Update-Liste `assets/`, `engine/`, `game_view.php` und `language.php` übertragen. Öffentlich `engine/comparison.php` und `engine/training.php` auslassen. Nur für die Testkopie auch `training/training.css` hochladen.

### Update mit FileZilla

**0.9.9.89 → 0.9.9.90** – `online/round.php`, `online/tables.php`, `online/view.php`, `online.php`, `online/offer.php`, `online/offer.js`, `config.php`. Eigene Einstellungen erhalten.

**0.9.9.88 → 0.9.9.89** – Auf beiden Seiten `online/watch.js`, `online/offer.js`, `online/offer.php`, `online.php`, `protokoll.php`, `index.php` und zuletzt `config.php` übertragen. Nur in der Testkopie zusätzlich `training/index.php`. Eigene Einstellungen erhalten.

**0.9.9.87 → 0.9.9.88** – Auf beiden Seiten `assets/css/home.css`, `online/offer.js`, `online/tables.php`, `online.php`, `home.php`, `index.php` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.86 → 0.9.9.87** – Auf beiden Seiten `online/offer.php`, `online/tables.php` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.85 → 0.9.9.86** – Auf beiden Seiten `assets/css/home.css` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.84 → 0.9.9.85** – Auf beiden Seiten `home.php`, `assets/css/home.css`, `online/presence.php`, `online/offer.js` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.83 → 0.9.9.84** – Auf beiden Seiten `assets/favicon.svg`, `home.php`, `human.php`, `online.php`, `protokoll.php`, `index.php` und zuletzt `config.php` übertragen. Nur in der Testkopie zusätzlich `training/index.php`. Eigene Einstellungen erhalten.

**0.9.9.82 → 0.9.9.83** – Auf beiden Seiten `home.php`, `assets/css/home.css`, `assets/css/sidebar.css`, `online/offer.js`, `game_view.php`, `human.php`, `index.php` und zuletzt `config.php` übertragen. Nur in der Testkopie zusätzlich `training/index.php`. Eigene Einstellungen erhalten.

**0.9.9.81 → 0.9.9.82** – Auf beiden Seiten `online/chat.js`, `online/table.css` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.80 → 0.9.9.81** – Auf beiden Seiten `online/view.php`, `online/table.css` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.79 → 0.9.9.80** – Auf beiden Seiten `online/table.css` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.78 → 0.9.9.79** – Auf beiden Seiten `online/chat.js`, `online/table.js` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.77 → 0.9.9.78** – Auf beiden Seiten `online/round.php`, `online/tables.php`, `online/view.php`, `online/table.css` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.76 → 0.9.9.77** – Auf beiden Seiten `online/table.css` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.75 → 0.9.9.76** – Auf beiden Seiten `online/table.css`, `online/view.php` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.74 → 0.9.9.75** – Auf beiden Seiten `assets/js/dialog.js`, `online/table.css`, `online/table.js` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.73 → 0.9.9.74** – Auf beiden Seiten `online/table.js` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.72 → 0.9.9.73** – Auf beiden Seiten `online/table.css`, `online/view.php` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.71 → 0.9.9.72** – Auf beiden Seiten `online/view.php` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.70 → 0.9.9.71** – Auf beiden Seiten `online/table.css`, `online/view.php` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.69 → 0.9.9.70** – Auf beiden Seiten `online/table.css` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.68 → 0.9.9.69** – Auf beiden Seiten `online/chat.js`, `online.php` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.67 → 0.9.9.68** – Auf beiden Seiten `online/table.css`, `online/view.php` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.66 → 0.9.9.67** – Auf beiden Seiten `online/tables.php`, `index.php` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.65 → 0.9.9.66** – Auf beiden Seiten `online/table.css`, `online/view.php` und zuletzt `config.php` übertragen. Eigene Einstellungen erhalten.

**0.9.9.64 → 0.9.9.65** – Auf beiden Seiten `config.php` aktualisieren und eigene Einstellungen erhalten.

**0.9.9.63 → 0.9.9.64** – Auf beiden Seiten `online/table.css`, `online/table.js`, `online/view.php`, `online.php` und zuletzt `config.php` übertragen. Eigene Einstellungen und `data/` erhalten.

**0.9.9.62 → 0.9.9.63** – Auf beiden Seiten `online/chat.css`, `online/chat.js` und zuletzt `config.php` übertragen. Eigene Einstellungen und `data/` erhalten.

**0.9.9.61 → 0.9.9.62** – Auf beiden Seiten `online/table.css` und zuletzt `config.php` übertragen. Eigene Einstellungen und `data/` erhalten.

**0.9.9.60 → 0.9.9.61** – Auf beiden Seiten `online/table.js`, `online/view.php` und zuletzt `config.php` übertragen. Eigene Einstellungen und `data/` erhalten.

**0.9.9.59 → 0.9.9.60** – Auf beiden Seiten `online/table.css`, `online/view.php` und zuletzt `config.php` übertragen. Eigene Einstellungen und `data/` erhalten.

**0.9.9.58 → 0.9.9.59** – Auf beiden Seiten `online/round.php`, `online/view.php`, `online/table.js` und zuletzt `config.php` übertragen. Eigene Einstellungen und `data/` erhalten.

**0.9.9.57 → 0.9.9.58** – Nur `config.php` aktualisieren. Eigene Einstellungen erhalten und unter `online` die Werte `trick_s` und `last_trick_s` auf `5` setzen.

**0.9.9.56 → 0.9.9.57** – Auf beiden Seiten `online/table.js`, `online/view.php` und zuletzt `config.php` übertragen. Eigene Einstellungen und `data/` erhalten.

**0.9.9.55 → 0.9.9.56** – Auf beiden Seiten `online/table.css`, `online/table.js`, `online/view.php` und zuletzt `config.php` übertragen. Eigene Einstellungen und `data/` erhalten.

**0.9.9.54 → 0.9.9.55** – Auf beiden Seiten `online/view.php` und zuletzt `config.php` übertragen. Eigene Einstellungen und `data/` erhalten.

**0.9.9.53 → 0.9.9.54** – Auf beiden Seiten `online/table.css`, `online/view.php` und zuletzt `config.php` übertragen. Eigene Einstellungen und `data/` erhalten.

**0.9.9.52 → 0.9.9.53** – Auf beiden Seiten `online/table.css`, `online/view.php` und zuletzt `config.php` übertragen. Eigene Einstellungen und `data/` erhalten.

**0.9.9.51 → 0.9.9.52** – Auf beiden Seiten zuerst `config.php` übertragen, dann `game_view.php`, `index.php`, `human.php`, `online.php`, `assets/js/game.js`, `assets/js/human.js`, `online/chat.js`, `online/chat.php`, `online/offer.js`, `online/offer.php`, `online/presence.php`, `online/round.php`, `online/table.js`, `online/tables.php`. Nur auf der Testseite zusätzlich `engine/training.php`, `training/index.php` und `ionos/index.php`. `data/` unverändert lassen.

**0.9.9.50 → 0.9.9.51** – Für beide Installationen `online/table.css`, `online/view.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.49 → 0.9.9.50** – Für beide Installationen `online/table.js`, `online/round.php`, `online/view.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.48 → 0.9.9.49** – Für beide Installationen `online/table.css`, `online/round.php`, `online/tables.php`, `online/view.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.47 → 0.9.9.48** – Für beide Installationen `online/offer.js` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.46 → 0.9.9.47** – Für beide Installationen `online/table.css`, `online/table.js`, `online/tables.php`, `online/view.php`, `online.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.45 → 0.9.9.46** – Für beide Installationen `online/table.css`, `online/table.js`, `online/tables.php`, `online/offer.php`, `online.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.44 → 0.9.9.45** – Für beide Installationen `online/table.css`, `online/view.php`, `online.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.43 → 0.9.9.44** – Für beide Installationen `online/table.css`, `online/tables.php`, `online/round.php`, `online/view.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.42 → 0.9.9.43** – Für beide Installationen `online/table.css`, `online/table.js`, `online/round.php`, `online/view.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.41 → 0.9.9.42** – Für beide Installationen `online/table.css`, `online/view.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.40 → 0.9.9.41** – Für beide Installationen `online/table.css`, `online/view.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.39 → 0.9.9.40** – Für beide Installationen `online/table.css`, `online/view.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.38 → 0.9.9.39** – Für beide Installationen `online/table.css`, `online/chat.css`, `online/view.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.37 → 0.9.9.38** – Für beide Installationen `online/table.css`, `online/view.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.36 → 0.9.9.37** – Für beide Installationen `online/chat.css`, `online/chat.js` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.35 → 0.9.9.36** – Für beide Installationen `online/round.php`, `online/tables.php`, `online/view.php`, `online/offer.php`, `online.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.34 → 0.9.9.35** – Für beide Installationen `index.php`, `human.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.33 → 0.9.9.34** – Für beide Installationen `assets/css/sidebar.css`, `assets/js/human.js`, `index.php`, `human.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.32 → 0.9.9.33** – Für beide Installationen `online/presence.php`, `online/offer.js`, `assets/css/sidebar.css`, `game_view.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.31 → 0.9.9.32** – Für beide Installationen `assets/css/sidebar.css`, `game_view.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.30 → 0.9.9.31** – Für beide Installationen `online/chat.js` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.29 → 0.9.9.30** – Für beide Installationen `online/chat.js`, `online.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.28 → 0.9.9.29** – Für beide Installationen `online/chat.css`, `online/chat.js`, `online/table.css`, `online/view.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.27 → 0.9.9.28** – Für beide Installationen `online/chat.css` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.26 → 0.9.9.27** – Für beide Installationen `online/table.css`, `online/table.js`, `online/tables.php`, `online.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.25 → 0.9.9.26** – Für beide Installationen `online/chat.php`, `online/chat.css`, `online/chat.js`, `online/tables.php`, `online.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.24 → 0.9.9.25** – Für beide Installationen `online/table.css`, `online.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.23 → 0.9.9.24** – Für beide Installationen `online/table.css` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.22 → 0.9.9.23** – Für beide Installationen `online/offer.php`, `online/offer.css`, `online/offer.js` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.21 → 0.9.9.22** – Für beide Installationen `online/table.css` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.20 → 0.9.9.21** – Für beide Installationen `assets/css/sidebar.css`, `game_view.php`, `index.php`, `human.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.19 → 0.9.9.20** – Für beide Installationen `online/tables.php`, `online/table.js`, `online.php` und zuletzt `config.php` übertragen.

**0.9.9.18 → 0.9.9.19** – Auf beiden Seiten `assets/js/dialog.js`, `assets/js/human.js`, `online/offer.css`, `online/table.css`, `online/table.js`, `online/view.php`, `online.php` und `human.php` übertragen. Nur im Test zusätzlich `training/index.php` und `training/training.js`. Jeweils `config.php` zuletzt übertragen. `data/` unverändert lassen.

**0.9.9.17 → 0.9.9.18** – Für beide Installationen `online/offer.php`, `online/offer.css`, `online/offer.js`, `online/table.js`, `online.php` und zuletzt `config.php` übertragen. `data/` unverändert lassen.

**0.9.9.16 → 0.9.9.17** – Auf Test- und öffentlicher Seite `online/` vollständig, `assets/js/game.js`, `assets/js/human.js`, `online.php`, `index.php`, `human.php` und zuletzt `config.php` hochladen. `data/` unverändert lassen.

**0.9.9.15 → 0.9.9.16** – Für Test und öffentliche Seite den ganzen Ordner `online/`, die Datei `online.php`, `index.php`, `human.php` und zuletzt `config.php` übertragen. PHP legt `data/online/` selbst an. Bei Erstinstallation und älteren Versionen auch die folgenden Schritte beachten.

Von 0.9.9.14 auf 0.9.9.15 während einer Spielpause übertragen.

1. In beiden Installationen `data/.htaccess`, `storage/files.php`, `storage/games.php`, `storage/ratings.php`, `storage/ionos_probe.php`, `training/access.php`, `human.php`, `protokoll.php` und `index.php`.
2. Nur im Test zusätzlich `ionos/index.php`, `training/index.php` und `training/training.js`. Die leere Datei `data/enable-tests` auf dem Testserver anlegen.
3. Jeweils `config.php` zuletzt übertragen. Alte Projektdateien aus `database/` nach Sicherung entfernen. Eigene Dateien behalten. [IONOS prüfen](docs/IONOS_TEST.md). Für ältere Versionen die Erstinstallation berücksichtigen.

## Optionale Python-Werkzeuge

Tests und Benchmark in PowerShell im Projektverzeichnis ausführen.

```powershell
python python\test_engine.py
python python\benchmark.py --games 100000 --workers 1
```

Sechs lokale Python-Prozesse simulierten 10 Millionen Spiele mit zufälligen erlaubten Zügen in rund 6 min 56 s.

## Lizenz

Der Projektcode steht unter der MIT-Lizenz. Für die [SVG-Karten](https://github.com/htdebeer/SVG-cards) von David Bellot gilt separat die LGPL-2.1. Siehe [Hinweise zu den Kartenbildern](assets/cards/README.md).

Web Skat AI ist ein unabhängiges Forschungs- und Demonstrationsprojekt. Es ist kein offizielles Produkt von OpenAI.

## Projektdokumentation

Die frühen Einträge sind zum Teil rekonstruiert und können Lücken enthalten.

| Deutsch | English |
|---|---|
| [Dateispeicherung](storage/README.md) | [File storage](storage/README.en.md) |
| [IONOS-Testumgebung](docs/IONOS_TEST.md) | [IONOS test installation](docs/IONOS_TEST.en.md) |
| [Entwicklungsgeschichte und Abnahmen](docs/DEVELOPMENT_HISTORY.md) | [Development history and acceptance tests](docs/DEVELOPMENT_HISTORY.en.md) |
| [Änderungschronik](docs/CHANGELOG.md) | [Changelog](docs/CHANGELOG.en.md) |
| [Architektur](docs/ARCHITECTURE.md) | [Architecture](docs/ARCHITECTURE.en.md) |
| [Entwicklungsumgebung](docs/ENVIRONMENT.md) | [Development environment](docs/ENVIRONMENT.en.md) |
| [Forschungsprotokoll](docs/RESEARCH_LOG.md) | [Research log](docs/RESEARCH_LOG.en.md) |
| [Benchmark-Ergebnisse](docs/BENCHMARK_HISTORY.md) | [Benchmark history](docs/BENCHMARK_HISTORY.en.md) |
| [Roadmap](docs/ROADMAP.md) | [Roadmap](docs/ROADMAP.en.md) |
| [Kartenbilder und Lizenz](assets/cards/README.md) | [Card artwork and licence](assets/cards/README.en.md) |
| [Entwicklungsregeln](AGENTS.md) | [Development instructions](AGENTS.en.md) |
