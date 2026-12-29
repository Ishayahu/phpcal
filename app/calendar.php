<?php

function isLeap($year){
    return date("L", mktime(0,0,0, 7,7, $year));
}
function isJewishLeapYear($year) {
    if ($year % 19 == 0 || $year % 19 == 3 || $year % 19 == 6 ||
        $year % 19 == 8 || $year % 19 == 11 || $year % 19 == 14 ||
        $year % 19 == 17)
        return true;
    else
        return false;
}
function getJewishMonthName($jewishMonth, $jewishYear) {
    $jewishMonthNamesLeap = array("Tishri", "Heshvan", "Kislev", "Tevet",
                            "Shevat", "AdarI", "AdarII", "Nisan",
                            "Iyyar", "Sivan", "Tammuz", "Av", "Elul");
//            $jewishMonthNamesNonLeap = array("Tishri", "Heshvan", "Kislev", "Tevet",
//                                       "Shevat", "Adar", "", "Nisan",
//                                       "Iyyar", "Sivan", "Tammuz", "Av", "Elul");
    $jewishMonthNamesNonLeap = array("Tishri", "Heshvan", "Kislev", "Tevet",
                               "Shevat", "Adar", "Adar", "Nisan",
                               "Iyyar", "Sivan", "Tammuz", "Av", "Elul");
    if (isJewishLeapYear($jewishYear))
        return $jewishMonthNamesLeap[$jewishMonth-1];
    else
        return $jewishMonthNamesNonLeap[$jewishMonth-1];
}

function getJewishDate(DateTimeImmutable $date): array
{
    $jd = gregoriantojd((int) $date->format('n'), (int) $date->format('j'), (int) $date->format('Y'));
    [$month, $day, $year] = explode('/', jdtojewish($jd));
    return [
        'day' => (int) $day,
        'month' => (int) $month,
        'year' => (int) $year,
        'monthName' => getJewishMonthName($month, $year),
        'isLeapYear' => isJewishLeapYear($year),
    ];
}

/**
 * The displayed date follows the synagogue's first Maariv, including CSV
 * overrides, rather than a separately calculated astronomical boundary.
 * Historical and future pages always show their daytime date.
 *
 * ```mermaid
 * flowchart TD
 *   A[Selected date and Moscow current time] --> B{Selected date is today?}
 *   B -- No --> C[Daytime Jewish date]
 *   B -- Yes --> D{First Maariv exists?}
 *   D -- No --> C
 *   D -- Yes --> E{Current time at or after first Maariv?}
 *   E -- No --> C
 *   E -- Yes --> F[Next Jewish date]
 * ```
 */
function getDisplayedJewishDate(
    array $calendar,
    DateTimeImmutable $now,
    ?array $maarivFirst
): array {
    $now = $now->setTimezone(new DateTimeZone('Europe/Moscow'));

    if ($calendar['selectedDate']->format('Y-m-d') !== $now->format('Y-m-d')) {
        return $calendar['jewishDate'];
    }

    if ($maarivFirst === null) {
        return $calendar['jewishDate'];
    }

    $maarivTime = $now->setTime($maarivFirst[0], $maarivFirst[1]);

    if ($now >= $maarivTime) {
        return $calendar['nextJewishDate'];
    }

    return $calendar['jewishDate'];
}

function isShabbatMevarchim(DateTimeImmutable $date): bool
{
    if ($date->format('w') !== '6') {
        return false;
    }

    $jewishDate = getJewishDate($date);

    if ($jewishDate['day'] === 1 ||
        $jewishDate['day'] === 30) {
        return false;
    }

    // The synagogue uses the Mevarchim schedule for every month, including Tishri.
    // The omission of the blessing for Tishri does not change the prayer schedule.
    // No molad calculation or external Python process is needed.
    for ($i = 1; $i <= 7; $i++) {
        $nextDate = $date->modify("+$i days");
        $nextJewishDate = getJewishDate($nextDate);

        if ($nextJewishDate['day'] === 1 ||
            $nextJewishDate['day'] === 30) {
            return true;
        }
    }

    return false;
}


/**
 * Molad Tohu and the mean lunar month are expressed in integer chalakim.
 * ```mermaid
 * flowchart TD
 * A[Year and month] --> B[Count complete cycles and remaining months]
 * B --> C[Add elapsed lunar months to Molad Tohu]
 * C --> D[Convert to civil clock and weekday]
 * ```
 */
function calculateMolad(int $year, int $month): array
{
    $cycles = intdiv($year - 1, 19);
    $months = $cycles * 235;
    for ($y = $cycles * 19 + 1; $y < $year; $y++) {
        $months += isJewishLeapYear($y) ? 13 : 12;
    }
    // PHP skips month 6 (Adar I) in ordinary years.
    for ($m = 1; $m < $month; $m++) {
        if ($m === 6 && !isJewishLeapYear($year)) {
            continue;
        }
        $months++;
    }
    $partsPerHour = 1080;
    $partsPerDay = 24 * $partsPerHour;
    $lunarMonth = 29 * $partsPerDay + 12 * $partsPerHour + 793;
    $moladTohu = 2 * $partsPerDay + 5 * $partsPerHour + 204;
    // Traditional hours start at 18:00; announcements use civil hours.
    $totalParts = $moladTohu + $months * $lunarMonth - 6 * $partsPerHour;
    $weekday = intdiv($totalParts, $partsPerDay) % 7;
    $remainingParts = $totalParts % $partsPerDay;
    return [
        'weekday' => $weekday === 0 ? 7 : $weekday,
        'hour' => intdiv($remainingParts, 1080),
        'minutes' => intdiv($remainingParts % 1080, 18),
        'parts' => $remainingParts % 18,
    ];
}

/**
 * Called only for Shabbat Mevarchim, including before Tishri.
 * Search through eight days because Rosh Chodesh may start on day 30.
 * ```mermaid
 * flowchart TD
 * A[Shabbat Mevarchim] --> B[Find next day one within eight days]
 * B --> C{Found?}
 * C -- Yes --> D[Calculate molad of new month]
 * C -- No --> E[Return null]
 * ```
 */
function getShabbatMolad(DateTimeImmutable $date): ?array
{
    for ($i = 1; $i <= 8; $i++) {
        $jewishDate = getJewishDate($date->modify("+$i days"));
        if ($jewishDate['day'] === 1) {
            return [
                'year' => $jewishDate['year'],
                'month' => $jewishDate['month'],
                'monthName' => $jewishDate['monthName'],
                ...calculateMolad($jewishDate['year'], $jewishDate['month']),
            ];
        }
    }
    return null;
}

// A festival reading replaces the ordinary weekly portion in the website header.
function getShabbatReadingTitle(array $date): string
{
    $day = $date['day'];
    $month = $date['monthName'];
    if ($month === 'Tishri') {
        if ($day === 1 || $day === 2) return 'Рош а-Шана';
        if ($day === 10) return 'Йом Кипур';
        if ($day === 15 || $day === 16) return 'Суккот';
        if ($day >= 17 && $day <= 21) return 'Холь а-моэд Суккот';
        if ($day === 22) return 'Шмини Ацерет';
        if ($day === 23) return 'Симхат Тора';
    }
    if ($month === 'Nisan') {
        if ($day === 15 || $day === 16 || $day === 21 || $day === 22) return 'Песах';
        if ($day >= 17 && $day <= 20) return 'Холь а-моэд Песах';
    }
    if ($month === 'Sivan' && ($day === 6 || $day === 7)) return 'Шавуот';
    return getTorahSections($date['month'], $day, $date['year']);
}

// Keep identifiers independent of presentation for the multilingual template.
function getShabbatReadingIds(array $date): array
{
    $day = $date['day'];
    $month = $date['monthName'];
    if ($month === 'Tishri') {
        if ($day === 1 || $day === 2) return [70];
        if ($day === 10) return [73];
        if ($day === 15 || $day === 16) return [74];
        if ($day >= 17 && $day <= 21) return [84];
        if ($day === 22) return [85];
        if ($day === 23) return [53];
    }
    if ($month === 'Nisan') {
        if ($day === 15 || $day === 16 || $day === 21 || $day === 22) return [89];
        if ($day >= 17 && $day <= 20) return [90];
    }
    if ($month === 'Sivan' && ($day === 6 || $day === 7)) return [94];
    return getTorahSectionIds($date['month'], $day, $date['year']);
}

function getCalendarData(DateTimeImmutable $date): array
{
    $weekday = (int) $date->format('w');
    $nextDate = $date->modify('+1 day');
    // Keep Friday and Saturday in the same Shabbat pair, including on Saturday.
    $fridayDate = $date->modify(sprintf('%+d days', 5 - $weekday));
    $shabbatDate = $date->modify(sprintf('%+d days', 6 - $weekday));
    $shabbatJewishDate = getJewishDate($shabbatDate);
    $jewishDate = getJewishDate($date);
    $shabbatMevarchim = isShabbatMevarchim($date);
    return [
        'selectedDate' => $date,
        'nextDate' => $nextDate,
        'fridayDate' => $fridayDate,
        'shabbatDate' => $shabbatDate,
        'weekday' => $weekday,
        'shabbatMevarchim' => $shabbatMevarchim,
        'molad' => $shabbatMevarchim ? getShabbatMolad($date) : null,
        'upcomingShabbatMevarchim' => isShabbatMevarchim($shabbatDate),
        'isGregorianLeapYear' => (bool) isLeap((int) $date->format('Y')),
        'jewishDate' => $jewishDate,
        'holidays' => getHolidayFlags($jewishDate, $weekday),
        'candleLighting' => getCandleLightingData($date),
        'kodeshEndDate' => getKodeshEndDate($date, $shabbatDate),
        'nextJewishDate' => getJewishDate($nextDate),
        'shabbatJewishDate' => $shabbatJewishDate,
        'torahSections' => getShabbatReadingTitle($shabbatJewishDate),
        'torahReadingIds' => getShabbatReadingIds($shabbatJewishDate),
        'pirkeiAvot' => getPirkeiAvotChapters($date),
    ];
}

/**
 * Diaspora holiday phases describe the evening liturgical transition:
 * first day: another Yom Tov follows;
 * second day: Hol Hamoed follows (Yaale Veyavo and Havdalah);
 * last day: the festival ends (Havdalah, no festival Yaale Veyavo).
 * Shabbat and other independent liturgical obligations are handled separately.
 */
function getHolidayFlags(array $jewishDate, int $weekday): array
{
    $day = $jewishDate['day'];
    $month = $jewishDate['monthName'];
    $erevYomTov = false;
    $firstDayOfYomTov = false;
    $secondDayOfYomTov = false;
    $lastDayOfYomTov = false;
    $holAmoed = false;
    $tishaBeAv = false;
    $tzom = false;

    // Rosh Hashanah
    if ($month === 'Elul' && $day === 29) {
        $erevYomTov = true;
    }
    if ($month === 'Tishri') {
        if ($day === 1) {
            $firstDayOfYomTov = true;
        }
        if ($day === 2) {
            $lastDayOfYomTov = true;
        }

        // Fast of Gedaliah: postpone from Shabbat to Sunday.
        if ($day === 3 && $weekday !== 6) {
            $tzom = true;
        }
        if ($day === 4 && $weekday === 0) {
            $tzom = true;
        }

        // Yom Kippur is a single-day festival.
        if ($day === 9) {
            $erevYomTov = true;
        }
        if ($day === 10) {
            $lastDayOfYomTov = true;
            $tzom = true;
        }

        // Sukkot
        if ($day === 14) {
            $erevYomTov = true;
        }
        if ($day === 15) {
            $firstDayOfYomTov = true;
        }
        if ($day === 16) {
            $secondDayOfYomTov = true;
        }
        if ($day >= 17 && $day <= 21) {
            $holAmoed = true;
        }

        // Shemini Atzeret and Simchat Torah
        if ($day === 21) {
            $erevYomTov = true;
        }
        if ($day === 22) {
            $firstDayOfYomTov = true;
        }
        if ($day === 23) {
            $lastDayOfYomTov = true;
        }
    }

    // Tenth of Tevet
    if ($month === 'Tevet' && $day === 10) {
        $tzom = true;
    }

    // Fast of Esther: advance to Thursday when 13 Adar is Shabbat.
    if ($month === 'Adar' || $month === 'AdarII') {
        if ($day === 13 && $weekday !== 6) {
            $tzom = true;
        }
        if ($day === 11 && $weekday === 4) {
            $tzom = true;
        }
    }

    // Pesach
    if ($month === 'Nisan') {
        if ($day === 14) {
            $erevYomTov = true;
        }
        if ($day === 15) {
            $firstDayOfYomTov = true;
        }
        if ($day === 16) {
            $secondDayOfYomTov = true;
        }
        if ($day >= 17 && $day <= 20) {
            $holAmoed = true;
        }
        if ($day === 20) {
            $erevYomTov = true;
        }
        if ($day === 21) {
            $firstDayOfYomTov = true;
        }
        if ($day === 22) {
            $lastDayOfYomTov = true;
        }
    }

    // Shavuot
    if ($month === 'Sivan') {
        if ($day === 5) {
            $erevYomTov = true;
        }
        if ($day === 6) {
            $firstDayOfYomTov = true;
        }
        if ($day === 7) {
            $lastDayOfYomTov = true;
        }
    }

    // Seventeenth of Tammuz
    if ($month === 'Tammuz') {
        if ($day === 17 && $weekday !== 6) {
            $tzom = true;
        }
        if ($day === 18 && $weekday === 0) {
            $tzom = true;
        }
    }

    // Ninth of Av
    if ($month === 'Av') {
        if ($day === 9 && $weekday !== 6) {
            $tishaBeAv = true;
            $tzom = true;
        }
        if ($day === 10 && $weekday === 0) {
            $tishaBeAv = true;
            $tzom = true;
        }
    }

    return [
        'erevYomTov' => $erevYomTov,
        'firstDayOfYomTov' => $firstDayOfYomTov,
        'secondDayOfYomTov' => $secondDayOfYomTov,
        'lastDayOfYomTov' => $lastDayOfYomTov,
        'isYomTov' => $firstDayOfYomTov || $secondDayOfYomTov || $lastDayOfYomTov,
        'mozeiYomTov' => $secondDayOfYomTov || $lastDayOfYomTov,
        'holAmoed' => $holAmoed,
        'tishaBeAv' => $tishaBeAv,
        'tzom' => $tzom,
    ];
}

/**
 * Determine the candle-lighting date and rule.
 *
 * ```mermaid
 * flowchart TD
 *     A["Selected date"] --> B{"Shabbat or Yom Tov?"}
 *     B -->|Yes| C["Search selected day only"]
 *     B -->|No| D["Search from selected day"]
 *     C --> E{"Tomorrow Shabbat or Yom Tov?"}
 *     D --> F{"Tomorrow Shabbat or Yom Tov?"}
 *     F -->|No| G["Advance one day"]
 *     G --> F
 *     F -->|Yes| H["Lighting date found"]
 *     E -->|No| I["Return null"]
 *     E -->|Yes| H
 *     H --> J{"Today holy, tomorrow Yom Tov but not Shabbat?"}
 *     J -->|Yes| K["Return date, afterTzais = true"]
 *     J -->|No| L["Return date, afterTzais = false"]
 * ```
 */
function getCandleLightingData(DateTimeImmutable $date): ?array
{
    $weekday = (int) $date->format('w');
    $jewishDate = getJewishDate($date);
    $holidays = getHolidayFlags($jewishDate, $weekday);
    $todayIsShabbat = $weekday === 6;
    $todayIsYomTov = $holidays['isYomTov'];

    // Weekdays preview the next lighting; holy days show only their own.
    // Six days suffice because Friday is always within this range.
    $daysToSearch = 6;
    if ($todayIsShabbat || $todayIsYomTov) {
        $daysToSearch = 0;
    }

    for ($i = 0; $i <= $daysToSearch; $i++) {
        $candleDate = $date->modify("+$i days");
        $nextDate = $candleDate->modify('+1 day');
        $nextDayIsShabbat = $nextDate->format('w') === '6';
        $nextDayHolidays = getHolidayFlags(
            getJewishDate($nextDate),
            (int) $nextDate->format('w')
        );
        $nextDayIsYomTov = $nextDayHolidays['isYomTov'];

        if ($nextDayIsShabbat || $nextDayIsYomTov) {
            $candleDayIsShabbat = $candleDate->format('w') === '6';
            $candleDayHolidays = getHolidayFlags(
                getJewishDate($candleDate),
                (int) $candleDate->format('w')
            );
            $candleDayIsYomTov = $candleDayHolidays['isYomTov'];
            $afterTzais = false;

            // Lighting for Shabbat must precede sunset even on Yom Tov.
            if (($candleDayIsShabbat || $candleDayIsYomTov) &&
                $nextDayIsYomTov &&
                !$nextDayIsShabbat) {
                $afterTzais = true;
            }

            return [
                'date' => $candleDate,
                'afterTzais' => $afterTzais
            ];
        }
    }

    return null;
}

/**
 * Determine the date on which the displayed period of holiness ends.
 *
 * ```mermaid
 * flowchart TD
 *     A["Selected date"] --> B{"Today Shabbat or Yom Tov?"}
 *     B -->|Yes| C{"Tomorrow Shabbat or Yom Tov?"}
 *     C -->|Yes| D["Return null"]
 *     C -->|No| E["Return selected date"]
 *     B -->|No| F{"Yom Tov through Sunday after upcoming Shabbat?"}
 *     F -->|Yes| D
 *     F -->|No| G["Return upcoming Shabbat date"]
 * ```
 */
function getKodeshEndDate(
    DateTimeImmutable $date,
    DateTimeImmutable $shabbatDate
): ?DateTimeImmutable
{
    $weekday = (int) $date->format('w');
    $jewishDate = getJewishDate($date);
    $holidays = getHolidayFlags($jewishDate, $weekday);

    if ($weekday === 6 || $holidays['isYomTov']) {
        $nextDate = $date->modify('+1 day');
        $nextWeekday = (int) $nextDate->format('w');
        $nextJewishDate = getJewishDate($nextDate);
        $nextHolidays = getHolidayFlags($nextJewishDate, $nextWeekday);

        // Do not display an end time during a continuous holy period.
        if ($nextWeekday === 6 || $nextHolidays['isYomTov']) {
            return null;
        }

        return $date;
    }

    // Preview only an ordinary Shabbat, including its Saturday evening.
    $sundayDate = $shabbatDate->modify('+1 day');

    for (
        $checkDate = $date;
        $checkDate <= $sundayDate;
        $checkDate = $checkDate->modify('+1 day')
    ) {
        $checkWeekday = (int) $checkDate->format('w');
        $checkJewishDate = getJewishDate($checkDate);
        $checkHolidays = getHolidayFlags($checkJewishDate, $checkWeekday);

        if ($checkHolidays['isYomTov']) {
            return null;
        }
    }

    return $shabbatDate;
}

/**
 * Build the diaspora summer reading schedule, with four cycles.
 * The chosen custom omits Shavuot and Shabbat on 8 or 9 Av.
 * ```mermaid
 * flowchart TD
 * A[Selected date] --> B{Shabbat in season?}
 * B -- No --> C[Return empty array]
 * B -- Yes --> D[Collect eligible Shabbat dates]
 * D --> E[Assign first three cycles]
 * E --> F[Combine final cycle pairs as needed]
 * F --> G[Return chapters for selected date]
 * ```
 */
function getPirkeiAvotChapters(DateTimeImmutable $date): array
{
    if ($date->format('w') !== '6') {
        return [];
    }
    $year = getJewishDate($date)['year'];
    $start = jewishtojd(8, 23, $year);
    $end = jewishtojd(1, 1, $year + 1);
    $selected = gregoriantojd((int) $date->format('n'), (int) $date->format('j'), (int) $date->format('Y'));
    if ($selected < $start || $selected >= $end) {
        return [];
    }

    $shabbatot = [];
    for ($jd = $start; $jd < $end; $jd++) {
        if (jddayofweek($jd) !== 6) {
            continue;
        }
        [$month, $day] = array_map('intval', explode('/', jdtojewish($jd)));
        if ($month === 10 && ($day === 6 || $day === 7)) {
            continue;
        }
        if ($month === 12 && ($day === 8 || $day === 9)) {
            continue;
        }
        $shabbatot[] = $jd;
    }
    $index = array_search($selected, $shabbatot, true);
    if ($index === false) {
        return [];
    }
    if ($index < 18) {
        return [$index % 6 + 1];
    }

    // Preserve the first three cycles; combine adjacent pairs from the
    // end of the fourth cycle to finish before Rosh Hashanah.
    $remaining = count($shabbatot) - 18;
    $pairs = max(0, 6 - $remaining);
    $singles = 6 - 2 * $pairs;
    $position = $index - 18;
    if ($position < $singles) {
        return [$position + 1];
    }
    $first = $singles + 2 * ($position - $singles) + 1;
    return [$first, $first + 1];
}
