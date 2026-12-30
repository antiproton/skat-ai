<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  30.12.2026
 * Version:             0.9.9.89
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
require_once __DIR__ . '/storage/files.php';
require_once __DIR__ . '/online/offer.php';
skatStartSession();
$lang = $_SESSION['skat_lang'] ?? 'de';
session_write_close();
require_once __DIR__ . '/language.php';
?>
<!doctype html>
<html lang="<?= $lang ?>">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Web Skat AI – <?= tr('Spielprotokoll') ?></title>
        <link rel="icon" type="image/svg+xml" sizes="any" href="assets/favicon.svg">
        <link rel="stylesheet" href="assets/css/style.css?v=0.7.15">
        <?php skatWatchOffer(); ?>
    </head>
    <body>
        <main class="protocol-page">
            <h1><?= tr('Spielprotokoll') ?></h1>
            <p id="protocolStatus"><?= tr('Warte auf eine Partie …') ?></p>
            <table>
                <thead>
                    <tr>
                        <th><?= tr('Stich') ?></th><th><?= tr('Ausgespielte Karten') ?></th><th><?= tr('Gewinner') ?></th><th><?= tr('Augen') ?></th>
                    </tr>
                </thead>
                <tbody id="protocolRows">
                </tbody>
            </table>
            <p>Web Skat AI · Version 0.7.15</p>
        </main>
        <script src="assets/js/protocol.js?v=0.7.15"></script>
    </body>
</html>
