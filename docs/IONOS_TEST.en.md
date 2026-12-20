# Testing Web Skat AI 0.9.9.10 on IONOS

[Deutsch](IONOS_TEST.md) · **English**

## Start locally

Run these commands in PowerShell from the project directory.

```powershell
& C:\xampp\php83\php.exe tests\elo_test.php
& C:\xampp\php83\php.exe tests\ionos_test.php
& C:\xampp\php83\php.exe database\check_elo.php
```

The final check needs `CREATE TEMPORARY TABLES`. For a new rated bot game under XAMPP, verify that it has three history rows. Reloading must leave game counts unchanged.

## Separate test environment

1. Create a separate `skat-ai-test` folder next to the demo. Before uploading, protect the whole folder with server-side directory authentication and HTTPS. Use a private browser window to verify access is blocked without login. Protecting only the test page leaves the other PHP pages exposed.
2. Transfer project files from the GitHub Desktop checkout to the test folder. Exclude the Git directory and local credentials. Leave the demo folder `skat-ai` unchanged.
3. Use a separate empty MariaDB test database with its own account. Check the host, port and database name in the IONOS panel. Import `database/schema.sql` once into the selected test database. Read access to the five tables suffices for the read test.
4. Save `database/settings.ionos-test.example.php` as `settings.ionos-test.php` outside all public directories. For `/basis/web/skat-ai-test/database/connection.php` the default location is `/basis/skat-private/settings.ionos-test.php`. Alternatively set `SKAT_TEST_DB_CONFIG` to the absolute private file path. Check web PHP and CLI separately. The folder name selects this configuration for the whole test installation.
5. Enter the test credentials only there. Set `enable_ionos_tests` to `true` and keep `enable_game_writes` set to `false`. Keep credentials out of Git, screenshots and chat.

## Verification

For netreal.de, open the [protected test page](https://netreal.de/skat-ai-test/ionos/). If a 404 follows login, verify the actual directory name, private test switch, PHP server value `HTTPS` (on or 1) and either `REMOTE_USER` or `REDIRECT_REMOTE_USER`. Remove any temporary `ionos/diagnose.php` after diagnosis. The page stays locked if the server does not pass authentication to PHP. CLI access remains available.

- **Run read test** checks PHP, PDO MySQL, MariaDB version, JSON, five InnoDB tables and Elo for three bots. A successful test uses three logical SQL statements.
- **Run Elo test** requires `CREATE TEMPORARY TABLES` and uses 17 logical SQL statements. Four temporary tables live on a dedicated connection. This checks storage, Elo, statistics, duplicate handling and rollback. The tables disappear on disconnect. Permanent write permissions on game tables remain untested.
- The report shows PHP run time and the query budget used. The budget excludes transaction control, connections and other processes. Check contractual IONOS limits separately. This procedure does not measure load capacity.

Alternatively, run these commands via SSH from the test folder with private settings.

```sh
/usr/bin/php8.3-cli database/check.php
/usr/bin/php8.3-cli database/check_elo.php
```

Enable persistent game writes on the test installation only after verifying limits and database selection. When finished, set `enable_ionos_tests` back to `false`. Keep directory protection enabled.

For the 0.9.9.10 update, follow the [FileZilla file list](../README.en.md#update-with-filezilla). With tests enabled, check the 20,000-game default under `training/`, run a short 100-game strategy comparison and export JSON. No SQL changes. Check for `tactics-v3` and `tactics-v4` under `comparison.strategies`.
