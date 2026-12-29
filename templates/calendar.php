<?php
// This template only renders the prepared page model.
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$n = $page['names'];
$url = static fn(string $date): string => '?' . http_build_query(['date' => $date, 'lang' => $page['lang'], 'theme' => $theme]);
?>
<!doctype html>
<html lang="<?= $escape($page['lang']) ?>" dir="<?= $page['lang'] === 'he' ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MJCC</title>
    <link rel="stylesheet" href="/css/zmanim.lasil.ru.v2.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css">
</head>
<body class="<?= $escape($theme) ?>">
<main class="container">
    <header>
        <h1 class="title">MJCC — Бейт Менахем</h1>
        <nav aria-label="<?= $escape($n['Date']) ?>">
            <a href="<?= $escape($url($page['previousDate'])) ?>"><?= $escape($n['Previous day']) ?></a>
            <a href="<?= $escape($url($page['today'])) ?>"><?= $escape($n['Today']) ?></a>
            <a href="<?= $escape($url($page['nextDate'])) ?>"><?= $escape($n['Next day']) ?></a>
            <form method="get">
                <label for="date"><?= $escape($n['Date']) ?></label>
                <input type="date" id="date" name="date" value="<?= $escape($page['date']) ?>">
                <input type="hidden" name="lang" value="<?= $escape($page['lang']) ?>">
                <input type="hidden" name="theme" value="<?= $escape($theme) ?>">
                <button type="submit"><?= $escape($n['Go to date']) ?></button>
            </form>
        </nav>
        <div class="row" id="subheader">
            <div class="col-3 date" id="jewishDate"><?= $escape($page['jewishDate']) ?></div>
            <div class="col-6 parsha"><?= $escape($page['reading']) ?></div>
            <div class="col-3 date"><time datetime="<?= $escape($page['date']) ?>"><?= $escape($page['civilDate']) ?></time></div>
        </div>
        <?php if ($page['molad'] !== null): ?>
            <p><?= $escape($n['Molad']) ?>: <?= $escape($page['molad']) ?></p>
        <?php endif; ?>
        <?php if ($page['pirkeiAvot']): ?>
            <p><?= $escape($n['Pirkei Avot']) ?>: <?= $escape(implode(', ', $page['pirkeiAvot'])) ?></p>
        <?php endif; ?>
    </header>
    <div class="row" id="mainBlock">
        <?php foreach ([
            ['menu', 'Prayers', $page['prayers']],
            ['sidebar', 'Zmanim', $page['zmanim']],
            ['holy', 'Shabbat and holidays', $page['holy']],
        ] as [$id, $heading, $rows]): ?>
            <section class="col-6 col-xl-3" id="<?= $escape($id) ?>">
                <h2><?= $escape($n[$heading]) ?></h2>
                <?php foreach ($rows as $row): ?>
                    <div id="<?= $escape($row['id']) ?>" class="white<?= $row['past'] ? ' gone' : '' ?>">
                        <div class="leftside-title"><?= $escape($row['label']) ?></div>
                        <div class="leftside-time">
                            <?php if ($row['time'] !== null): ?>
                                <time datetime="<?= $escape($row['date'] . 'T' . $row['time']) ?>"><?= $escape($row['time']) ?></time>
                            <?php else: ?>--:--<?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>
    <section>
        <?php foreach (['daytime' => 'Daytime insertions', 'evening' => 'Evening insertions'] as $key => $heading): ?>
            <h2><?= $escape($n[$heading]) ?></h2>
            <ul><?php foreach ($page['insertions'][$key] as $label): ?><li><?= $escape($label) ?></li><?php endforeach; ?></ul>
        <?php endforeach; ?>
    </section>
    <section class="ads">
        <h2><?= $escape($n['Lessons']) ?></h2>
        <?php foreach ($page['lessons'] as $lesson): ?>
            <div class="advs-block"><span class="leftside-title"><?= $escape($lesson['label']) ?></span>
                <time class="leftside-time"><?= $escape($lesson['time']) ?></time></div>
        <?php endforeach; ?>
    </section>
    <footer id="footer"><p class="dedication"><?= $escape($page['dedication']) ?></p>
        <p class="credits">© Еврейский университет / <a href="https://lasil.ru">LaSil/IT</a></p></footer>
</main>
</body>
</html>
