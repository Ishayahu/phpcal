<?php

require_once __DIR__ . '/torah.inc';
require_once __DIR__ . '/app/request.php';
require_once __DIR__ . '/app/calendar.php';
require_once __DIR__ . '/app/zmanim.php';
require_once __DIR__ . '/app/schedule.php';
require_once __DIR__ . '/app/liturgy.php';
require_once __DIR__ . '/app/localization.php';
require_once __DIR__ . '/app/formatting.php';

// Request context
date_default_timezone_set('Europe/Moscow');
$now = new DateTimeImmutable('now');
try {
    $date = resolveSelectedDate($_GET + ['date' => $now->format('Y-m-d')]);
} catch (ValueError | TypeError $e) {
    http_response_code(400);
    exit('Invalid date. Expected YYYY-MM-DD.');
}
$localNames = getLocalization(resolveLanguage($_GET, $_SERVER));
$lang = $localNames['language'];
$theme = in_array($_GET['theme'] ?? '', ['classic', 'modern', 'accessible'], true) ? $_GET['theme'] : 'modern';
$baseTheme = $theme === 'classic' ? 'classic' : 'modern';
$showAccessSwitch = ($_GET['accessibility'] ?? '') !== '0';
$accessQuery = $showAccessSwitch ? [] : ['accessibility' => '0'];
$accessLabels = [
    'ru' => ['Доступная версия', 'Перенести ссылку вниз', 'Вернуть ссылку наверх'],
    'he' => ['גרסה נגישה', 'העברת הקישור לתחתית', 'החזרת הקישור לראש הדף'],
    'en' => ['Accessible version', 'Move link to footer', 'Move link to top'],
][$lang];

// Calendar, astronomical times, prayer schedule and liturgy
$calendar = getCalendarData($date);
$zmanim = [
    'selected' => getDailyZmanim($date),
    'friday' => getDailyZmanim($calendar['fridayDate']),
    'shabbat' => getDailyZmanim($calendar['shabbatDate']),
];
$schedule = getPrayerSchedule($calendar, $zmanim);
$insertions = getLiturgicalInsertions($calendar);
$jewishDate = getDisplayedJewishDate($calendar, $now, $schedule['firstMaarivTime']);
$lighting = getCandleLightingTime($calendar['candleLighting']);
$endDate = $calendar['kodeshEndDate'];
$endTime = getKodeshEndTime($endDate);

// Display order and labels, without copying the underlying schedule.
$prayerLabels = [
    'shacharit1' => 'Shacharit',
    'shacharit2' => 'Shacharit',
    'tehillim' => 'Tehillim',
    'shacharit3' => 'Shacharit',
    'shacharit4' => 'Shacharit',
    'shacharit5' => 'Shacharit',
    'minchaGedola' => 'Mincha Gdola',
    'minchaKetana' => 'Mincha before sunset',
    'maarivFirst' => 'Maariv at nightfall',
    'maarivMiddle' => 'Maariv',
    'maarivLast' => 'Maariv',
];
$zmanimLabels = [
    'alosHashachar' => 'Dawn',
    'sunrise' => 'Sunrise',
    'sofZmanShmaBaalHatanya' => 'Latest shema',
    'chatzos' => 'Midday',
    'sunset' => 'Sunset',
    'tzaisBaalHatanya' => 'Nightfall',
];
$holyEvents = [];
if ($lighting !== null) {
    $nextDay = $lighting['date']->modify('+1 day');
    $ordinaryShabbatLighting = $lighting['date']->format('w') === '5'
        && !getHolidayFlags(getJewishDate($nextDay), 6)['isYomTov']
        && !getHolidayFlags(getJewishDate($lighting['date']), 5)['isYomTov'];
    $holyEvents[] = [$ordinaryShabbatLighting ? 'Candle lighting' : 'Next candle lighting', $lighting['date'], $lighting['time']];
}
if ($endDate !== null) {
    $endHolidays = getHolidayFlags(getJewishDate($endDate), (int) $endDate->format('w'));
    $endLabel = $endDate->format('w') === '6'
        ? ($endHolidays['isYomTov'] ? 'Shabbat and Yom tov end' : 'Shabbat ends')
        : 'Yom tov ends';
    $holyEvents[] = [$endLabel, $endDate, $endTime];
}
if ($calendar['holidays']['erevYomTov'] || $calendar['holidays']['firstDayOfYomTov']) {
    if ($schedule['shacharitYomTov'] !== null) $holyEvents[] = ['Shacharit yom tov', $calendar['nextDate'], $schedule['shacharitYomTov']];
} elseif (!$calendar['holidays']['mozeiYomTov']) {
    if ($schedule['kabbalatShabbat'] !== null) {
        $holyEvents[] = ['Kabbalat shabbat', $calendar['fridayDate'], $schedule['kabbalatShabbat']];
    }
    if ($schedule['shacharitShabbat'] !== null) $holyEvents[] = ['Shacharit shabbat', $calendar['shabbatDate'], $schedule['shacharitShabbat']];
}
$lessons = ['Adv1' => [9, 30], 'Adv2' => [10, 0], 'Adv3' => [9, 30]];

// HTML escaping and navigation URLs are presentation helpers only.
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$dateUrl = static fn(DateTimeInterface $day): string => '?' . http_build_query([
    'date' => $day->format('Y-m-d'), 'lang' => $lang, 'theme' => $theme,
] + $accessQuery);
$isToday = $date->format('Y-m-d') === $now->format('Y-m-d');
?>
<!DOCTYPE html>
<html lang="<?= $escape($lang) ?>" dir="<?= $lang === 'he' ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MJCC — <?= $escape($localNames['Prayers']) ?></title>
    <link rel="stylesheet" href="css/<?= $baseTheme ?>.css?v=<?= hash_file('sha256', __DIR__ . '/css/' . $baseTheme . '.css') ?>">
    <link rel="stylesheet" href="css/access-switch.css?v=<?= hash_file('sha256', __DIR__ . '/css/access-switch.css') ?>">
    <?php if ($theme === 'accessible'): ?>
        <link rel="stylesheet" href="css/accessible.css?v=<?= hash_file('sha256', __DIR__ . '/css/accessible.css') ?>">
    <?php endif; ?>
    <script src="js/common.js?v=<?= hash_file('sha256', __DIR__ . '/js/common.js') ?>" defer></script>
    <?php if ($theme !== 'classic'): ?>
        <script src="js/modern.js?v=<?= hash_file('sha256', __DIR__ . '/js/modern.js') ?>" defer></script>
    <?php endif; ?>
</head>
<body data-theme="<?= $escape($theme) ?>" class="<?= $escape($baseTheme . ($theme === 'accessible' ? ' accessible' : '')) ?>" data-date="<?= $escape($date->format('Y-m-d')) ?>" data-today="<?= $isToday ? '1' : '0' ?>">
<?php if ($theme !== 'accessible' && $showAccessSwitch): ?>
<div id="access-switch">
    <a data-preference="theme" data-value="accessible" href="<?= $escape('?' . http_build_query((isset($_GET['date']) ? ['date' => $date->format('Y-m-d')] : []) + ['lang' => $lang, 'theme' => 'accessible'])) ?>"><?= $escape($accessLabels[0]) ?></a>
    <button type="button" hidden data-down="<?= $escape($accessLabels[1]) ?>" data-up="<?= $escape($accessLabels[2]) ?>" aria-label="<?= $escape($accessLabels[1]) ?>">×</button>
</div>
<?php endif; ?>
<header>
    <h1><?= $escape($localNames['Synagogue title']) ?></h1>
    <p><time datetime="<?= $escape($date->format('Y-m-d')) ?>"><?= $escape(formatDate($date, $localNames)) ?></time> —
        <span id="jewish-date" data-evening-start="<?= $escape(formatTime($schedule['firstMaarivTime']) ?? '') ?>" data-daytime="<?= $escape(formatDate($calendar['jewishDate'], $localNames)) ?>" data-evening="<?= $escape(formatDate($calendar['nextJewishDate'], $localNames)) ?>"><?= $escape(formatDate($jewishDate, $localNames)) ?></span></p>
    <p><?= $escape($localNames['Torah portion']) ?>: <?= $escape(formatTorahReading($calendar['torahReadingIds'], $localNames)) ?></p>
    <?php if ($calendar['molad'] !== null): ?>
        <p><?= $escape($localNames['Molad']) ?>: <?= $escape(formatMolad($calendar['molad'], $localNames)) ?></p>
    <?php endif; ?>
    <?php if ($calendar['pirkeiAvot']): ?>
        <p><?= $escape($localNames['Pirkei Avot']) ?>: <?= $escape(implode(', ', $calendar['pirkeiAvot'])) ?></p>
    <?php endif; ?>
</header>
<main>
    <section id="prayers"<?= $isToday ? ' data-today' : '' ?>>
        <h2><?= $escape($localNames['Prayers']) ?></h2>
        <table>
            <tbody>
            <?php foreach ($schedule['minyanim'] as $entry): ?>
                <?php $key = $entry['id']; $label = $prayerLabels[$key] ?? ['shacharit'=>'Shacharit','tehillim'=>'Tehillim','mincha'=>'Mincha','maariv'=>'Maariv'][$entry['section']]; ?>
                <?php $time = formatTime($entry['time']); $past = $isToday && $time <= $now->format('H:i'); ?>
                <tr data-track-time id="<?= $escape($key) ?>"<?= $past ? ' class="past"' : '' ?>>
                    <th scope="row"><?= $past ? '<s>' : '' ?><?= $escape($localNames[$label]) ?><?= $past ? '</s>' : '' ?></th>
                    <td><?= $past ? '<s>' : '' ?><time datetime="<?= $escape($time) ?>"><?= $escape($time) ?></time><?= $past ? '</s>' : '' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <section id="zmanim">
        <h2><?= $escape($localNames['Zmanim']) ?></h2>
        <table>
            <tbody>
            <?php foreach ($zmanimLabels as $key => $label): ?>
                <?php $time = formatTime($zmanim['selected'][$key]); ?>
                <tr data-track-time id="<?= $escape($key) ?>"<?= $isToday && $time !== null && $time <= $now->format('H:i') ? ' class="past"' : '' ?>>
                    <th scope="row"><?= $escape($localNames[$label]) ?></th>
                    <td><?php if ($time === null): ?>—<?php else: ?><time datetime="<?= $escape($time) ?>"><?= $escape($time) ?></time><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <?php if ($holyEvents): ?>
    <section id="holy">
        <h2><?= $escape($localNames['Shabbat and holidays']) ?></h2>
        <table>
            <tbody>
            <?php foreach ($holyEvents as [$label, $eventDate, $eventTime]): ?>
                <?php $time = formatTime($eventTime); ?>
                <tr>
                    <th scope="row"><?= $escape($localNames[$label]) ?></th>
                    <?php if ($label === 'Next candle lighting'): ?>
                        <td><time datetime="<?= $escape($eventDate->format('Y-m-d')) ?>"><?= $escape(formatDate($eventDate, $localNames)) ?></time></td>
                    <?php endif; ?>
                    <td><time datetime="<?= $escape($eventDate->format('Y-m-d') . 'T' . $time . ':00+03:00') ?>"><?= $escape($time) ?></time></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <?php endif; ?>
    <?php foreach (['daytime' => 'Daytime insertions', 'evening' => 'Evening insertions'] as $key => $heading): ?>
        <section id="<?= $escape($key) ?>"<?= $theme !== 'classic' && $isToday && (($key === 'daytime') === ($schedule['firstMaarivTime'] !== null && $now->format('H:i') >= formatTime($schedule['firstMaarivTime']))) ? ' class="past"' : '' ?>>
            <h2><?= $escape($localNames[$heading]) ?></h2>
            <ul>
                <?php foreach ($insertions[$key] as $label): ?>
                    <li><?= $escape($localNames[$label]) ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
    <section id="lessons">
        <h2><?= $escape($localNames['Lessons']) ?></h2>
        <table>
            <tbody>
            <?php foreach ($lessons as $key => $lessonTime): ?>
                <tr>
                    <th scope="row"><?= $escape(html_entity_decode($localNames[$key], ENT_QUOTES, 'UTF-8')) ?></th>
                    <td><time datetime="<?= formatTime($lessonTime) ?>"><?= formatTime($lessonTime) ?></time></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</main>
<nav aria-label="<?= $escape($localNames['Date']) ?>">
    <a href="<?= $escape($dateUrl($date->modify('-1 day'))) ?>"><?= $escape($localNames['Previous day']) ?></a> |
    <a href="<?= $escape($dateUrl($now)) ?>"><?= $escape($localNames['Today']) ?></a> |
    <a href="<?= $escape($dateUrl($calendar['nextDate'])) ?>"><?= $escape($localNames['Next day']) ?></a>
    <form method="get">
        <label for="date"><?= $escape($localNames['Date']) ?></label>
        <input type="text" id="date" name="date" value="<?= $escape($date->format('Y-m-d')) ?>" placeholder="YYYY-MM-DD" required>
        <input type="hidden" name="lang" value="<?= $escape($lang) ?>">
        <input type="hidden" name="theme" value="<?= $escape($theme) ?>">
        <?php if (!$showAccessSwitch): ?><input type="hidden" name="accessibility" value="0"><?php endif; ?>
        <button type="submit"><?= $escape($localNames['Go to date']) ?></button>
    </form>
    <div class="preferences">
        <?php foreach (['ru' => 'Русский', 'he' => 'עברית', 'en' => 'English'] as $code => $name): ?>
            <a lang="<?= $code ?>" data-preference="lang" data-value="<?= $code ?>"<?= $lang === $code ? ' aria-current="true"' : '' ?> href="<?= $escape('?' . http_build_query((isset($_GET['date']) ? ['date' => $date->format('Y-m-d')] : []) + ['lang' => $code, 'theme' => $theme] + $accessQuery)) ?>"><?= $escape($name) ?></a>
        <?php endforeach; ?>
        <?php foreach (['classic', 'modern'] as $choice): ?>
            <a data-preference="theme" data-value="<?= $choice ?>"<?= $theme === $choice ? ' aria-current="true"' : '' ?> href="<?= $escape('?' . http_build_query((isset($_GET['date']) ? ['date' => $date->format('Y-m-d')] : []) + ['lang' => $lang, 'theme' => $choice] + $accessQuery)) ?>"><?= $escape($localNames[$choice === 'classic' ? 'Classic theme' : 'Modern theme']) ?></a>
        <?php endforeach; ?>
    </div>
</nav>
<footer>
    <p><?= $escape($localNames['Dedic']) ?></p>
    <p><a href="https://lasil.ru">LaSil/IT</a></p>
</footer>
</body>
</html>
