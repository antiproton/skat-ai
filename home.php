<?php
/**
 * Projekt:             Web Skat AI
 * Erstellungsdatum:    29.12.2026
 * Letzte Bearbeitung:  02.01.2027
 * Version:             0.9.9.142
 * Ersteller:           ChatGPT / Dr. R. Urban
 * Lizenz:              MIT
 */
declare(strict_types=1);
if (!isset($config, $lang)) {
    http_response_code(404);
    exit;
}
$t = static fn(string $de, string $en): string => $lang === 'en' ? $en : $de;
$seated = isset($_SESSION['online_table']);
$training = skatTrainingAllowed($_SERVER);
$human = $t('Mensch', 'Human');
$modes = [
    [$t('Drei Bots', 'Three bots'), 'Bot vs. Bot vs. Bot', $t('Zuschauen', 'Watch game')],
    [$t('Gegen zwei Bots', 'Against two bots'), "$human vs. Bot vs. Bot", $t('Selbst spielen', 'Play now')],
    [$t('Zu zweit mit Bot', 'Two players and a bot'), "$human vs. $human vs. Bot", $t('Tisch eröffnen', 'Create table')],
    [$t('Zu dritt', 'Three players'), "$human vs. $human vs. $human", $t('Tisch eröffnen', 'Create table')],
];
?>
<!doctype html>
<html lang="<?= $lang ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= skatBrand() ?></title>
    <link rel="icon" type="image/svg+xml" sizes="any" href="assets/favicon.svg">
    <link rel="stylesheet" href="online/offer.css?v=<?= $config['version'] ?>">
    <link rel="stylesheet" href="assets/css/home.css?v=<?= $config['version'] ?>">
    <script defer src="online/offer.js?v=<?= $config['version'] ?>"></script>
</head>
<body data-settings="<?= skatBrowserSettings(false) ?>">
<!-- Gemeinsame Symbole für die drei Plätze der Miniaturtische. -->
<svg class="symbols" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <defs>
        <g id="bot">
            <circle r="19" fill="#204b44" stroke="#f8e6ba" stroke-width="2"/>
            <g stroke="#ffedc8" fill="none" stroke-width="2" stroke-linecap="round">
                <rect x="-10" y="-6" width="20" height="14" rx="4"/>
                <path d="M0 -7v-4M-13 0v3M13 0v3M-4 0v2M4 0v2"/>
            </g>
            <circle cy="-11" r="1.7" fill="#ffedc8"/>
        </g>
        <g id="person">
            <circle r="19" fill="#ffce76" stroke="#fff1d2" stroke-width="2"/>
            <circle cy="-5" r="5.6" fill="#174338"/>
            <path d="M-10 10Q-10 2 0 2T10 10Z" fill="#174338"/>
        </g>
    </defs>
</svg>
<header>
    <nav class="wrap">
        <a class="brand" href="index.php"><span aria-hidden="true">♣</span> <?= skatBrand() ?></a>
        <a href="#modes"><?= $t('Spielmodi', 'Game modes') ?></a>
        <a href="#guide"><?= $t('Kurzanleitung', 'Quick guide') ?></a>
        <?php if ($training): ?><a href="training/?lang=<?= $lang ?>"><?= $t('Bot-Training', 'Bot training') ?></a><?php endif; ?>
        <div class="langs">
            <?php foreach (['de' => 'Deutsch', 'en' => 'English'] as $code => $name): ?>
                <a lang="<?= $code ?>" aria-label="<?= $name ?>" href="?lang=<?= $code ?>" <?= $code === $lang ? 'aria-current="true"' : '' ?>><?= strtoupper($code) ?></a>
            <?php endforeach; ?>
        </div>
    </nav>
</header>
<main>
    <section class="hero">
        <div class="wrap">
            <div class="copy">
                <div class="suits" aria-hidden="true">♣ ♦ ♥ ♠</div>
                <h1><?= $t('Eine Runde <em>Skat?</em>', 'A game of <em>Skat?</em>') ?></h1>
                <p><?= $t('Spiel mit Freunden, tritt gegen Bots an oder schau den Bots beim Spielen zu.', 'Play with friends, take on two bots or watch the bots play.') ?></p>
                <div class="offer-menu">
                    <?php if (!empty($pendingOffer)): ?>
                        <form id="pendingOffer" method="post" action="online.php?lang=<?= $lang ?>">
                            <input type="hidden" name="csrf" value="<?= $_SESSION['online_csrf'] ?>">
                            <input type="hidden" name="fromHome" value="1">
                            <input type="hidden" name="id" value="<?= $pendingOffer['id'] ?>">
                            <input type="hidden" name="revision" value="<?= $pendingOffer['revision'] ?>">
                            <button name="action" value="<?= $pendingOffer['host'] ? 'withdraw' : 'leave' ?>">
                                <?= $pendingOffer['host'] ? $t('Angebot zurückziehen', 'Withdraw offer') : $t('Tisch verlassen', 'Leave table') ?>
                            </button>
                            <div role="status">
                                <?= $pendingOffer['host'] ? $t('Angebot veröffentlicht.', 'Offer published.') : '' ?>
                                <?= $t('Warten auf Mitspieler', 'Waiting for players') ?>
                                <b><?= count($pendingOffer['names']) ?>/<?= $pendingOffer['humans'] ?></b>
                                <small><?= htmlspecialchars(implode(' · ', $pendingOffer['names']), ENT_QUOTES, 'UTF-8') ?></small>
                            </div>
                        </form>
                    <?php elseif ($seated): ?>
                        <a href="online.php?lang=<?= $lang ?>"><?= $t('Online-Partie fortsetzen', 'Resume online game') ?> →</a>
                    <?php else: ?>
                        <button class="offer-open" data-humans="<?= $config['online']['default_humans'] ?>" aria-haspopup="dialog"><span aria-hidden="true">+</span><?= $t('Spielangebot machen', 'Offer a game') ?></button>
                    <?php endif; ?>
                    <div class="live-stats">
                        <details class="presence" hidden>
                            <summary title="<?= $t('Wer ist online?', 'Who is online?') ?>">
                                <i></i><?= $t('Spieler online', 'Players online') ?> <b class="presence-count">…</b>
                            </summary>
                            <ul></ul>
                        </details>
                        <span><?= $t('Aktive Spiele', 'Active games') ?> <b data-active>…</b></span>
                        <?php if ($seated): ?>
                            <span><?= $t('Wartende Spieler', 'Waiting players') ?> <b data-waiting>…</b></span>
                        <?php else: ?>
                            <button class="waiting-open" aria-live="polite" aria-haspopup="dialog">
                                <?= $t('Wartende Spieler', 'Waiting players') ?> <b data-waiting>…</b>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="jacks" aria-hidden="true">
                <?php foreach (['D','H','S','C'] as $suit) skatCard(['suit' => $suit, 'rank' => 'J', 'id' => $suit . 'J']); ?>
            </div>
        </div>
    </section>
    <section class="wrap modes" id="modes">
        <h2><?= $t('Spielmodus wählen', 'Choose a game mode') ?></h2>
        <div class="grid">
            <?php foreach ($modes as $i => [$title, $line, $action]):
                $online = $i > 0;
                $tag = $online && !$seated ? 'button' : 'a';
                $url = $online ? (!empty($pendingOffer) ? '#pendingOffer' : 'online.php') : 'online.php?bots=1&amp;lang=' . $lang;
                ?>
                <<?= $tag ?> class="mode<?= $tag === 'button' ? ' offer-open' : '' ?>"
                    <?php if ($tag === 'button'): ?>data-humans="<?= $i ?>" aria-haspopup="dialog"
                    <?php else: ?>href="<?= $url ?>"<?php endif; ?>>
                    <span class="type"><?= $online ? 'Online' : $t('Lokal', 'Local') ?></span>
                    <svg class="mini" viewBox="0 0 200 120" aria-hidden="true">
                        <ellipse cx="100" cy="63" rx="78" ry="43" fill="#0c382c"/>
                        <ellipse cx="100" cy="59" rx="77" ry="42" fill="#1e654b" stroke="#c69a54" stroke-width="3"/>
                        <ellipse cx="100" cy="59" rx="69" ry="35" fill="none" stroke="#bad1ab" stroke-opacity=".42"/>
                        <g fill="#fffdf3" stroke="#174939" stroke-width=".7">
                            <rect x="83" y="46" width="16" height="23" rx="2" transform="rotate(-21 91 58)"/>
                            <rect x="92" y="43" width="16" height="23" rx="2"/>
                            <rect x="101" y="46" width="16" height="23" rx="2" transform="rotate(21 109 58)"/>
                        </g>
                        <text x="109" y="62" text-anchor="middle" fill="#b53222" font-size="12">♥</text>
                        <?php foreach ([[100,98],[42,29],[158,29]] as $seat => [$x,$y]): ?>
                            <use href="#<?= $seat < $i ? 'person' : 'bot' ?>" x="<?= $x ?>" y="<?= $y ?>"/>
                        <?php endforeach; ?>
                    </svg>
                    <strong><?= $title ?></strong>
                    <small><?= $line ?></small>
                    <span class="action"><?= $online && $seated ? (!empty($pendingOffer) ? $t('Zum Angebot', 'View offer') : $t('Zurück zum Tisch', 'Return to table')) : $action ?></span>
                </<?= $tag ?>>
            <?php endforeach; ?>
        </div>
        <p><strong>Skat AI V6</strong> · <?= SkatV6::model() !== null
            ? $t('Lokales Reizmodell aktiv', 'Local bidding model active')
            : $t('Standardreizung ohne Arena-Modell', 'Standard bidding without Arena model') ?></p>
    </section>
    <details class="wrap guide" id="guide">
        <summary><?= $t('Kurzanleitung', 'Quick guide') ?></summary>
        <p><?= $t('Bei „Gegen zwei Bots“ wählst du deinen Namen und die Anzahl der Spiele. Beide Bots sitzen sofort mit am Tisch. Unter „Drei Bots“ kannst du zuschauen.', 'Choose “Against two bots” to enter your name and select the number of games. Both bots join immediately. Choose “Three bots” to watch a game.') ?></p>
        <p><a href="index.php?play=bot"><?= $t('Drei Bots · klassische Einzelpartie mit Analyse', 'Three bots · classic single game with analysis') ?></a></p>
        <p><a href="index.php?play=human"><?= $t('Lokaler Übungsmodus mit Zugrücknahme und Protokolldownload', 'Local practice with undo and game record download') ?></a></p>
        <p><?= $t('Für eine Online-Runde eröffnest du einen Tisch und wählst die Serienlänge. Über „Wartende Spieler“ trittst du einem offenen Tisch bei. Sobald alle Plätze besetzt sind, startet der Countdown.', 'Create an online table and choose your series length, or join an open table under “Waiting players”. The countdown starts when all seats are filled.') ?></p>
        <p><?= $t('Beim Reizen wird der Alleinspieler bestimmt. Er nimmt den Skat auf und drückt zwei Karten oder spielt Hand. Danach sagt er das Spiel an. Bei Farbspielen und Grand braucht er mindestens 61 Augen, bei Null darf er keinen Stich machen.', 'Bidding determines the declarer, who picks up the skat and discards two cards or plays hand, then declares the game. Suit games and Grand require at least 61 card points. In Null the declarer must take no tricks.') ?></p>
    </details>
</main>
<footer class="wrap"><?= skatBrand() ?> <?= $config['show_version'] ? ' · ' . $config['version'] : '' ?> <span>ChatGPT / Dr. R. Urban</span></footer>
<?php skatOfferDialog($lang); ?>
</body>
</html>
