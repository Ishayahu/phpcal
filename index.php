<?php

require_once __DIR__ . '/torah.inc';
require_once __DIR__ . '/app/calendar.php';
require_once __DIR__ . '/app/zmanim.php';
require_once __DIR__ . '/app/schedule.php';
require_once __DIR__ . '/app/liturgy.php';
require_once __DIR__ . '/app/localization.php';
require_once __DIR__ . '/app/formatting.php';

/** Assemble one presentation-independent model for all renderers.
 * Calendar and schedule rules remain in their respective modules.
 */
function buildCalendarPage(DateTimeImmutable $date, DateTimeImmutable $now, string $lang): array
{
    $calendar = getCalendarData($date);
    $daily = [
        'selected' => getDailyZmanim($date),
        'friday' => getDailyZmanim($calendar['fridayDate']),
        'shabbat' => getDailyZmanim($calendar['shabbatDate']),
    ];
    $schedule = getPrayerSchedule($calendar, $daily);
    $names = getLocalization($lang);
    $today = $date->format('Y-m-d') === $now->format('Y-m-d');
    $row = static function (string $id, string $key, array | DateTimeInterface | null $time, ?DateTimeImmutable $eventDate = null) use ($names, $date, $now, $today): array {
        $eventDate ??= $date;
        $formatted = $time === null ? null : formatTime($time);
        $past = $today && $formatted !== null &&
            $eventDate->format('Y-m-d') === $now->format('Y-m-d') &&
            $formatted <= $now->format('H:i');
        return ['id' => $id, 'label' => $names[$key], 'time' => $formatted,
            'date' => $eventDate->format('Y-m-d'), 'past' => $past];
    };
    $prayers = [];
    foreach ([
        ['shakharit730', 'Shacharit', 'shacharit1'],
        ['shakharit830', $schedule['tehillim'] !== null ? 'Tehillim' : 'Shacharit', $schedule['tehillim'] !== null ? 'tehillim' : 'shacharit2'],
        ['shakharit915', 'Shacharit', 'shacharit3'],
        ['shakharit1000', 'Shacharit', 'shacharit4'],
        ['shakharit1100', 'Shacharit', 'shacharit5'],
        ['minkhagdola', 'Mincha Gdola', 'minchaGedola'],
        ['minkhaktana', 'Mincha before sunset', 'minchaKetana'],
        ['maariv', 'Maariv at nightfall', 'maarivFirst'],
        ['maarivlast', 'Maariv', 'maarivLast'],
    ] as [$id, $key, $slot]) {
        $prayers[] = $row($id, $key, $schedule[$slot]);
    }
    $zmanim = [];
    foreach ([
        ['alot', 'Dawn', 'alosHashachar'],
        ['netz', 'Sunrise', 'sunrise'],
        ['shma', 'Latest shema', 'sofZmanShmaBaalHatanya'],
        ['hatzot', 'Midday', 'chatzos'],
        ['shkia', 'Sunset', 'sunset'],
        ['zeit', 'Nightfall', 'tzaisBaalHatanya'],
    ] as [$id, $key, $slot]) {
        $zmanim[] = $row($id, $key, $daily['selected'][$slot] ?: null);
    }
    $holy = [];
    $lighting = getCandleLightingTime($calendar['candleLighting']);
    if ($lighting !== null) {
        $holy[] = $row('candles', 'Candle lighting', $lighting['time'], $lighting['date']);
    }
    $end = $calendar['kodeshEndDate'];
    if ($end !== null) {
        $flags = getHolidayFlags(getJewishDate($end), (int) $end->format('w'));
        $key = $end->format('w') === '6'
            ? ($flags['isYomTov'] ? 'Shabbat and Yom tov end' : 'Shabbat ends')
            : 'Yom tov ends';
        $holy[] = $row('kodesh-end', $key, getKodeshEndTime($end), $end);
    }
    if ($calendar['holidays']['erevYomTov'] || $calendar['holidays']['firstDayOfYomTov']) {
        $holy[] = $row('yom-tov-shacharit', 'Shacharit yom tov', $schedule['shacharitYomTov'], $calendar['nextDate']);
    } elseif (!$calendar['holidays']['mozeiYomTov']) {
        $holy[] = $row('kabbalat-shabbat', 'Kabbalat shabbat', $schedule['kabbalatShabbat'], $calendar['fridayDate']);
        $holy[] = $row('shabbat-shacharit', 'Shacharit shabbat', $schedule['shacharitShabbat'], $calendar['shabbatDate']);
    }
    $insertions = array_map(
        static fn(array $keys): array => array_map(static fn(string $key): string => $names[$key], $keys),
        getLiturgicalInsertions($calendar)
    );
    return [
        'lang' => $lang, 'names' => $names, 'isToday' => $today,
        'date' => $date->format('Y-m-d'),
        'previousDate' => $date->modify('-1 day')->format('Y-m-d'),
        'nextDate' => $calendar['nextDate']->format('Y-m-d'),
        'today' => $now->format('Y-m-d'),
        'civilDate' => formatDate($date, $names),
        'jewishDate' => formatDate(getDisplayedJewishDate($calendar, $now, $schedule['maarivFirst']), $names),
        'reading' => formatTorahReading($calendar['torahReadingIds'], $names),
        'molad' => $calendar['molad'] === null ? null : formatMolad($calendar['molad'], $names),
        'pirkeiAvot' => $calendar['pirkeiAvot'],
        'prayers' => $prayers, 'zmanim' => $zmanim, 'holy' => $holy,
        'insertions' => $insertions,
        'lessons' => [
            ['label' => html_entity_decode($names['Adv1']), 'time' => '09:30'],
            ['label' => html_entity_decode($names['Adv2']), 'time' => '10:00'],
            ['label' => html_entity_decode($names['Adv3']), 'time' => '09:30'],
        ],
        'dedication' => $names['Dedic'],
    ];
}

require_once __DIR__ . '/app/request.php';

// One Moscow clock snapshot for the whole request.
date_default_timezone_set('Europe/Moscow');
$now = new DateTimeImmutable('now');
try {
    $date = isset($_GET['date']) ? resolveSelectedDate($_GET) : $now->setTime(0, 0);
} catch (ValueError | TypeError $e) {
    http_response_code(400);
    exit('Invalid date. Expected YYYY-MM-DD.');
}

$lang = resolveLanguage($_GET, $_SERVER);
$lang = in_array($lang, ['ru', 'en', 'he'], true) ? $lang : 'ru';
$theme = ($_GET['theme'] ?? '') === 'classic' ? 'classic' : 'modern';

// Both visual modes consume the same data and semantic markup.
$page = buildCalendarPage($date, $now, $lang);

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
