<?php

require_once __DIR__ . '/calendar.php';

/**
 * The diaspora rain season follows Tekufat Shmuel, not fixed Gregorian dates.
 * November 21 Julian (22 before a Julian leap year) is the evening start.
 * Daytime transitions at Musaf are deliberately represented by whole days.
 *
 * ```mermaid
 * flowchart TD
 *   A[ civil date and Jewish date ] --> B[ Determine Mashiv Haruach season ]
 *   B --> C[ Convert Julian rain start to day number ]
 *   C --> D[ Compare with season start and Pesach ]
 *   D --> E[ Return two seasonal identifiers ]
 * ```
 */
function getSeasonalInsertions(DateTimeImmutable $date, array $jewishDate, bool $evening): array
{
    $month = $jewishDate['month'];
    $day = $jewishDate['day'];
    $wind = 'moridHatal';
    if (($month === 1 && $day >= 22) ||
        ($month >= 2 && $month <= 7) ||
        ($month === 8 && $day <= 14)) {
        $wind = 'mashivHaruach';
    }

    $year = (int) $date->format('Y');
    $jd = gregoriantojd((int) $date->format('n'), (int) $date->format('j'), $year);
    // The evening starts the season; daytime starts on the following civil day.
    $startDay = 21;
    if (($year + 1) % 4 === 0) {
        $startDay = 22;
    }
    $start = juliantojd(11, $startDay, $year);
    $previousYear = $year - 1;
    $previousStartDay = 21;
    if (($previousYear + 1) % 4 === 0) {
        $previousStartDay = 22;
    }
    $previousStart = juliantojd(11, $previousStartDay, $previousYear);
    $rain = 'vetenBracha';
    $effectiveJd = $jd;
    if (!$evening) {
        $effectiveJd--;
    }
    if ($wind === 'mashivHaruach') {
        // A start from the preceding Jewish year must not activate rain
        // during the autumn before the new season.
        $seasonStart = $start;
        if ($effectiveJd < $start) {
            $seasonStart = $previousStart;
        }
        $roshHashanah = jewishtojd(1, 1, $jewishDate['year']);
        if ($seasonStart >= $roshHashanah && $effectiveJd >= $seasonStart) {
            $rain = 'vetenTalUmatar';
        }
    }
    return [$wind, $rain];
}

/**
 * ```mermaid
 * flowchart TD
 *   A[ Jewish date and weekday ] --> B[ Check Rosh Chodesh and Hol Hamoed ]
 *   B --> C[ Check Hanukkah and Purim ]
 *   C --> D[ Check Ten Days of Repentance ]
 *   D --> E[ Check daytime fast insertions ]
 *   E --> F[ Return identifiers ]
 * ```
 */
function getSpecialInsertions(array $date, int $weekday, bool $evening): array
{
    $result = [];
    $day = $date['day'];
    $month = $date['monthName'];
    $holidays = getHolidayFlags($date, $weekday);
    if (($day === 1 && $month !== 'Tishri') || $day === 30 || $holidays['holAmoed']) {
        $result[] = 'yaaleVeyavo';
    }
    $jd = jewishtojd($date['month'], $day, $date['year']);
    $hanukkahStart = jewishtojd(3, 25, $date['year']);
    // In leap years the month names are AdarI and AdarII, not Adar.
    // Purim Katan in AdarI does not require Al Hanissim.
    if (($jd >= $hanukkahStart && $jd < $hanukkahStart + 8) ||
        (($month === 'Adar' || $month === 'AdarII') && $day === 14)) {
        $result[] = 'alHanissim';
    }
    if ($month === 'Tishri' && $day <= 10) {
        $result[] = 'tenDaysOfRepentance';
    }
    // Individual worshippers in Chabad say Aneinu at Mincha, not Maariv.
    if (!$evening && $holidays['tzom'] && !$holidays['isYomTov']) {
        $result[] = 'aneinuMincha';
    }
    if (!$evening && $holidays['tishaBeAv']) {
        $result[] = 'nachemMincha';
    }
    return $result;
}

/**
 * ```mermaid
 * flowchart TD
 *   A[ Calendar data ] --> B[ Calculate daytime block ]
 *   A --> C[ Calculate evening block ]
 *   C --> D{ Holy day ends before weekday Amidah? }
 *   D -->|Yes| E[ Add Ata Chonantanu ]
 *   D -->|No| F[ Return both blocks ]
 *   E --> F
 *   C --> G{ Shabbat into Yom Tov? }
 *   G -->|Yes| H[ Add Vatodienu ]
 *   H --> F
 *   G -->|No| F
 *   B --> F
 * ```
 */
function getLiturgicalInsertions(array $calendar): array
{
    $date = $calendar['selectedDate'];
    $day = $calendar['jewishDate'];
    $nextDay = $calendar['nextJewishDate'];
    $weekday = $calendar['weekday'];
    $nextWeekday = (int) $calendar['nextDate']->format('w');
    $daytime = array_merge(
        getSeasonalInsertions($date, $day, false),
        getSpecialInsertions($day, $weekday, false)
    );
    $evening = array_merge(
        getSeasonalInsertions($date, $nextDay, true),
        getSpecialInsertions($nextDay, $nextWeekday, true)
    );
    $holidays = getHolidayFlags($day, $weekday);
    $nextHolidays = getHolidayFlags($nextDay, $nextWeekday);
    if (($weekday === 6 || $holidays['isYomTov']) &&
        $nextWeekday !== 6 && !$nextHolidays['isYomTov']) {
        $evening[] = 'ataChonantanu';
    }
    // When Shabbat ends and Yom Tov begins, the festive Amidah uses Vatodienu.
    if ($weekday === 6 && $nextHolidays['isYomTov']) {
        $evening[] = 'vatodienu';
    }
    return ['daytime' => $daytime, 'evening' => $evening];
}
