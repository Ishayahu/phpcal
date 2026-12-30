<?php
require_once __DIR__ . '/../app/calendar.php';
require_once __DIR__ . '/../app/zmanim.php';
require_once __DIR__ . '/../app/schedule.php';
require_once __DIR__ . '/../torah.inc';

function checkSchedule($actual, $expected, string $label): void
{
    if ($actual !== $expected) {
        throw new RuntimeException($label . ': expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

$cases = [
    ['2026-01-12', [[7,30],[8,30],[9,15],[10,0],[11,0]], null, 'tzaisBaalHatanya', [22,0]],
    ['2026-01-11', [[8,0],[9,0],null,[10,0],[11,0]], null, 'tzaisBaalHatanya', [22,0]],
    ['2026-01-16', [[7,30],[8,30],[9,15],[10,0],[11,0]], null, 'tzaisBaalHatanya', null],
    ['2026-01-10', [null,null,null,[10,0],null], null, 'tzais', null],
    ['2026-01-17', [null,null,null,[10,30],null], [8,30], 'tzais', null],
    ['2026-04-02', [null,null,null,[10,0],null], null, 'tzais', null],
    ['2026-04-03', [null,null,null,[10,0],null], null, 'tzais', null],
    ['2026-05-23', [null,null,null,[10,0],null], null, 'tzais', null],
    ['2026-09-13', [null,null,null,[10,0],null], null, 'tzais', null],
    ['2026-09-21', [null,null,null,[10,0],null], null, 'tzais', null],
];

$tz = new DateTimeZone('Europe/Moscow');
$csv = __DIR__ . '/../maariv-dated.csv';
// Temporarily isolate the deployment schedule in the test checkout.
$backup = $csv . '.test-backup';
if (file_exists($backup)) {
    throw new RuntimeException('Unexpected schedule backup');
}
if (file_exists($csv)) {
    if (!rename($csv, $backup)) {
        throw new RuntimeException('Cannot isolate schedule');
    }
    register_shutdown_function(static function () use ($csv, $backup) {
        rename($backup, $csv);
    });
}
foreach ($cases as [$value, $morning, $tehillim, $nightfall, $late]) {
    $date = new DateTimeImmutable($value, $tz);
    $calendar = getCalendarData($date);
    $zmanim = [
        'selected' => getDailyZmanim($date),
        'friday' => getDailyZmanim($calendar['fridayDate']),
        'shabbat' => getDailyZmanim($calendar['shabbatDate']),
    ];
    $schedule = getPrayerSchedule($calendar, $zmanim);
    $actualMorning = [];
    for ($i = 1; $i <= 5; $i++) {
        $actualMorning[] = $schedule['shacharit' . $i];
    }
    checkSchedule($actualMorning, $morning, "$value Shacharit");
    checkSchedule($schedule['tehillim'], $tehillim, "$value Tehillim");
    checkSchedule($schedule['maarivFirst'], roundTimeUp($zmanim['selected'][$nightfall]), "$value Maariv");
    checkSchedule($schedule['maarivLast'], $late, "$value late Maariv");
    checkSchedule($schedule['minchaGedola'], roundTimeUp($zmanim['selected']['minchaGedolaBaalHatanya']), "$value Mincha Gedola");
    // CSV must override both ordinary and holy-day nightfall.
    try {
        file_put_contents($csv, $date->format('j,n,Y') . ",21:55\n");
        $override = getPrayerSchedule($calendar, $zmanim);
        checkSchedule($override['maarivFirst'], [21,55], "$value CSV priority");
        checkSchedule($override['maarivLast'], null, "$value late Maariv after CSV");
    } finally {
        unlink($csv);
    }
}
echo count($cases) . " prayer schedule cases passed\n";

foreach ([
    '2026-01-12' => true,
    '2026-01-16' => true,
    '2026-01-17' => false,
    '2026-03-29' => false,
    '2026-04-02' => false,
    '2026-04-03' => false,
    '2026-09-11' => true,
    '2026-09-12' => false,
] as $value => $expected) {
    $date = new DateTimeImmutable($value, $tz);
    $calendar = getCalendarData($date);
    $zmanim = [
        'selected' => getDailyZmanim($date),
        'friday' => getDailyZmanim($calendar['fridayDate']),
        'shabbat' => getDailyZmanim($calendar['shabbatDate']),
    ];
    checkSchedule(getPrayerSchedule($calendar, $zmanim)['kabbalatShabbat'] !== null, $expected, "$value Kabbalat Shabbat");
}
echo "8 Kabbalat Shabbat eligibility cases passed\n";

// CSV has priority in both directions; exactly ten minutes is allowed.
$entries = [];
foreach ([45,46,50,55,60,64,65] as $minute) {
    $entries[] = ['minute' => $minute, 'calculated' => false, 'fromCsv' => $minute === 55];
}
checkSchedule(array_column(filterMinyanim($entries, 10), 'minute'), [45,55,65], 'CSV symmetric interval');
checkSchedule(count(filterMinyanim($entries, 0)), 7, 'Disabled interval');
