# File storage

[Deutsch](README.md) · **English**

From 0.9.9.15 each installation has a protected `data/` folder. [Setup](../README.en.md#installation). Use Apache with access restrictions enforced. PHP’s built-in server ignores `.htaccess`.

- `sessions/` holds active games and training until session expiry. Playback, display options and the local log view remain in the browser.
- `games/` holds one JSON file per saved game. Automatic bot games with a declarer update `ratings.json`. Training, human games and manual simulations leave these ratings unchanged.
- Windows localhost records completed games by default. On IONOS create an empty `enable-writes` file to opt in. `disable-writes` takes precedence. Each new bot simulation can create a file. Monitor disk space.
- `benchmark-results/` holds Python comparisons. `--output` selects a subdirectory of `data/`. Tests use temporary files there.
- When idle, back up and restore `games/`, `ratings.json` and any `pending.json` together. A file lock serializes access. The next access completes any interrupted update. Previous records are not automatically imported.
- `online/` holds temporary tables with private cards. HTTP access restrictions protect this folder against direct downloads. Expired tables are removed on the next lobby request.
