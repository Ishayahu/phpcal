<?php

function readScheduleOverride(
    string $filename,
    DateTimeImmutable $date
): ?array {
    $handle = @fopen($filename, 'r');
    if ($handle === false) {
        return null;
    }
    try {
        while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
            if (count($row) !== 4) {
                continue;
            }
            [$day, $month, $year, $time] = $row;
            // Match the complete date to prevent annual recurrence.
            if ($day != $date->format('j') ||
                $month != $date->format('n') ||
                $year != $date->format('Y')) {
                continue;
            }
            if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim($time), $matches)) {
                return [(int) $matches[1], (int) $matches[2]];
            }
        }
        return null;
    } finally {
        fclose($handle);
    }
}

function getPrayerSchedule(array $calendar, array $zmanim): array
{
    $weekday = $calendar['weekday'];
    $date = $calendar['selectedDate'];
    $shacharit1 = [7, 30];
    $shacharit2 = [8, 30];
    $shacharit3 = [9, 15];
    $shacharit4 = [10, 0];
    $shacharit5 = [11, 0];
    $tehillim = null;
    if ($weekday == 0) {
        $shacharit1 = [8, 0];
        $shacharit2 = [9, 0];
        $shacharit3 = null;
    }
    if ($weekday == 6) {
        $shacharit1 = null;
        $shacharit2 = null;
        $shacharit3 = null;
        $shacharit5 = null;
        if ($calendar['shabbatMevarchim']) {
            $tehillim = [8, 30];
            $shacharit4 = [10, 30];
        }
    }
    // Yom Tov has one morning minyan, even when it coincides with Shabbat.
    if ($calendar['holidays']['isYomTov']) {
        $shacharit1 = null;
        $shacharit2 = null;
        $shacharit3 = null;
        $shacharit4 = [10, 0];
        $shacharit5 = null;
        $tehillim = null;
    }
    // Round up so services never start before Baal Hatanya's calculated time.
    $minchaGedola = roundTimeUp($zmanim['selected']['minchaGedolaBaalHatanya']);
    $minchaKetana = readScheduleOverride(__DIR__ . '/../minha-dated.csv', $date);
    if ($minchaKetana === null) {
        $minchaKetana = roundTimeDown(DateTimeImmutable::createFromInterface($zmanim['selected']['sunset'])->modify('-20 minutes'));
    }
    $maarivFirst = readScheduleOverride(__DIR__ . '/../maariv-dated.csv', $date);
    if ($maarivFirst === null) {
        $maarivFirst = roundTimeUp($zmanim['selected']['tzaisBaalHatanya']);
        // Holy-day Maariv uses the same nightfall as the end of holiness,
        // even if another holy day follows. Explicit CSV times take priority.
        if ($weekday == 6 || $calendar['holidays']['isYomTov']) {
            $maarivFirst = roundTimeUp($zmanim['selected']['tzais']);
        }
    }
    // Preserve the ten-minute separation and omit late Maariv on Friday, Shabbat and Yom Tov.
    $maarivMiddle = [20, 0];
    $maarivLast = [22, 0];
    if ($weekday == 5 || $weekday == 6 || $calendar['holidays']['isYomTov']) {
        $maarivMiddle = null;
        $maarivLast = null;
    }
    if ($maarivFirst[0] * 60 + $maarivFirst[1] > 19 * 60 + 50) {
        $maarivMiddle = null;
    }
    if ($maarivFirst[0] >= 22 || ($maarivFirst[0] == 21 && $maarivFirst[1] >= 51)) {
        $maarivLast = null;
    }
    $kabbalatShabbat = null;
    $canShowKabbalatShabbat = $weekday !== 6;
    for ($day = $date; $canShowKabbalatShabbat && $day <= $calendar['fridayDate']; $day = $day->modify('+1 day')) {
        if (getHolidayFlags(getJewishDate($day), (int) $day->format('w'))['isYomTov']) {
            $canShowKabbalatShabbat = false;
        }
    }
    if ($canShowKabbalatShabbat) {
        $kabbalatShabbat = roundTimeDown(DateTimeImmutable::createFromInterface($zmanim['friday']['candleLighting'])->modify('+1 hour'));
    }
    $shacharitShabbat = [10, 0];
    if ($calendar['upcomingShabbatMevarchim']) {
        $shacharitShabbat = [10, 30];
    }
    return [
        'shacharit1' => $shacharit1,
        'shacharit2' => $shacharit2,
        'shacharit3' => $shacharit3,
        'shacharit4' => $shacharit4,
        'shacharit5' => $shacharit5,
        'tehillim' => $tehillim,
        'minchaGedola' => $minchaGedola,
        'minchaKetana' => $minchaKetana,
        'maarivFirst' => $maarivFirst,
        'maarivMiddle' => $maarivMiddle,
        'maarivLast' => $maarivLast,
        'kabbalatShabbat' => $kabbalatShabbat,
        'shacharitShabbat' => $shacharitShabbat,
        'shacharitYomTov' => [10, 0],
    ];
}
