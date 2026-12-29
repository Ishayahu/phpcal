<?php
require_once __DIR__ . '/../vendor-web/autoload.php';
require_once __DIR__ . '/../torah.inc';
require_once __DIR__ . '/../app/calendar.php';
require_once __DIR__ . '/../app/zmanim.php';
require_once __DIR__ . '/../app/schedule.php';

$zone = new DateTimeZone('Europe/Moscow');
$count = 0;
foreach (['2026-01-12', '2026-01-10', '2026-04-02', '2026-09-11', '2026-04-17'] as $day) {
    $date = new DateTimeImmutable($day, $zone);
    $calendar = getCalendarData($date);
    $zmanim = [
        'selected' => getDailyZmanim($date),
        'friday' => getDailyZmanim($calendar['fridayDate']),
        'shabbat' => getDailyZmanim($calendar['shabbatDate']),
    ];
    $schedule = getPrayerSchedule($calendar, $zmanim);
    foreach ([$schedule['maarivFirst'], [18, 35], [21, 55]] as $maariv) {
        $boundary = $date->setTime($maariv[0], $maariv[1]);
        $cases = [
            [$boundary->modify('-1 second'), $calendar['jewishDate']],
            [$boundary, $calendar['nextJewishDate']],
            [$boundary->modify('+1 second'), $calendar['nextJewishDate']],
            [$boundary->modify('-1 day'), $calendar['jewishDate']],
            [$boundary->modify('+1 day'), $calendar['jewishDate']],
            [$boundary->setTimezone(new DateTimeZone('UTC')), $calendar['nextJewishDate']],
        ];
        foreach ($cases as [$now, $expected]) {
            if (getDisplayedJewishDate($calendar, $now, $maariv) !== $expected) {
                throw new RuntimeException("Displayed date mismatch: $day " . $now->format(DATE_ATOM));
            }
            $count++;
        }
    }
    if (getDisplayedJewishDate($calendar, $date->setTime(23, 59), null) !== $calendar['jewishDate']) {
        throw new RuntimeException("Missing Maariv boundary: $day");
    }
    $count++;
}
echo "$count displayed Jewish date checks passed\n";
