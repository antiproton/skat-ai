# IONOS prüfen

**Deutsch** · [English](IONOS_TEST.en.md)

1. [FileZilla-Liste](../README.md#update-mit-filezilla) beachten. Unter `skat-ai-test` sind HTTPS, Verzeichnisschutz, `REMOTE_USER` oder `REDIRECT_REMOTE_USER` und die leere Datei `data/enable-tests` erforderlich.
2. Nach Anmeldung die Sperre mit `data/probe.txt` prüfen. Bei HTTP 200 den Betrieb stoppen und die Apache-Regeln korrigieren.
3. Im [Systemtest](https://netreal.de/skat-ai-test/ionos/) den Lesetest und dann den isolierten Elo-Test starten. Training und alle vier Spielmodi prüfen. `data/enable-tests` entfernen, um Systemtest und Training zu sperren.
4. Auf der [öffentlichen Seite](https://netreal.de/skat-ai/) Version 0.9.9.89 und alle vier Spielmodi prüfen. Testseiten und Freigabedateien dort weglassen.
5. Zwei und drei getrennte Browserprofile verwenden. Angebot, Beitritt, eigene Karten, sofortiges Ausspiel und Abräumen nach höchstens fünf Sekunden, kompakten Zwischen- und Endstand, Neuladen und automatischen Start vier Sekunden nach dem Zwischenstand prüfen.
6. Auf getrennten Geräten Spielton, Text und Vorlesen testen. Anruf ablehnen, dann annehmen. Bei zwei und drei Menschen Bild und Ton in beide Richtungen, Stummschalten und Auflegen prüfen.
