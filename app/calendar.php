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

function getCalendarData(DateTimeImmutable $date): array
{
    $weekday = (int) $date->format('w');
    $nextDate = $date->modify('+1 day');
    // Keep Friday and Saturday in the same Shabbat pair, including on Saturday.
    $fridayDate = $date->modify(sprintf('%+d days', 5 - $weekday));
    $shabbatDate = $date->modify(sprintf('%+d days', 6 - $weekday));
    $shabbatJewishDate = getJewishDate($shabbatDate);
    return [
        'selectedDate' => $date,
        'nextDate' => $nextDate,
        'fridayDate' => $fridayDate,
        'shabbatDate' => $shabbatDate,
        'weekday' => $weekday,
        'isGregorianLeapYear' => (bool) isLeap((int) $date->format('Y')),
        'jewishDate' => getJewishDate($date),
        'nextJewishDate' => getJewishDate($nextDate),
        'shabbatJewishDate' => $shabbatJewishDate,
        'torahSections' => getTorahSections($shabbatJewishDate['month'], $shabbatJewishDate['day'], $shabbatJewishDate['year']),
    ];
}
