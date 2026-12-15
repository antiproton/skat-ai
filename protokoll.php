<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    15.12.2026
 * Letzte Bearbeitung:  15.12.2026
 * Version:             0.3.0
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
?>
<!doctype html>
<html lang="de">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Web Skat AI – Spielprotokoll</title>
        <link rel="stylesheet" href="assets/css/style.css?v=0.3.0">
    </head>
    <body>
        <main class="protocol-page">
            <h1>Spielprotokoll</h1>
            <p id="protocolStatus">Warte auf eine Partie …</p>
            <table>
                <thead>
                    <tr>
                        <th>Stich</th><th>Ausgespielte Karten</th><th>Gewinner</th><th>Augen</th>
                    </tr>
                </thead>
                <tbody id="protocolRows">
                </tbody>
            </table>
            <p>Web Skat AI · Version 0.3.0</p>
        </main>
        <script src="assets/js/protocol.js?v=0.3.0"></script>
    </body>
</html>
