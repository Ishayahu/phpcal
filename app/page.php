<?php

require_once __DIR__ . '/../torah.inc';
require_once __DIR__ . '/calendar.php';
require_once __DIR__ . '/zmanim.php';
require_once __DIR__ . '/schedule.php';
require_once __DIR__ . '/liturgy.php';
require_once __DIR__ . '/localization.php';
require_once __DIR__ . '/formatting.php';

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
