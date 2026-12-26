# Dateispeicherung

**Deutsch** · [English](README.en.md)

Ab 0.9.9.15 gilt je Installation ein eigener geschützter Ordner `data/`. [Einrichtung](../README.md#installation). Nur Apache mit wirksamer Zugriffssperre verwenden. Der eingebaute PHP-Webserver ignoriert `.htaccess`.

- `sessions/` enthält laufende Spiele und Training bis zum Sitzungsablauf. Wiedergabe, Anzeigeoptionen und lokale Protokollansicht bleiben im Browser.
- `games/` enthält pro gespeicherter Partie eine JSON-Datei. Automatische Bot-Partien mit Alleinspieler verändern `ratings.json`. Training, Mensch-Partien und manuelle Simulationen ändern diese Elo nicht.
- Dauerhafte Partieaufzeichnung ist unter Windows auf localhost aktiv. Auf IONOS kann die leere Datei `enable-writes` sie aktivieren. `disable-writes` hat Vorrang. Jede neue Bot-Simulation kann eine Datei erzeugen. Speicherplatz überwachen.
- `benchmark-results/` enthält Python-Vergleiche. `--output` wählt einen Unterordner in `data/`. Tests nutzen temporäre Dateien dort.
- Im Leerlauf `games/`, `ratings.json` und gegebenenfalls `pending.json` zusammen sichern und wiederherstellen. Die Dateisperre serialisiert Zugriffe. Ein unterbrochener Abschluss wird beim nächsten Zugriff nachgeholt. Keine automatische Übernahme alter Daten.
- `online/` enthält temporäre Tische mit privaten Karten. Nur die HTTP-Sperre schützt diesen Ordner vor direkten Downloads. Abgelaufene Tische werden beim nächsten Lobbyabruf entfernt.
