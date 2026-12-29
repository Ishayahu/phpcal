<?php
require_once __DIR__ . '/../app/calendar.php';

// Gregorian fixtures cross-checked with PyLuach, independent of PHP calendar.
$cases = [
    ['2026-01-10', false, 'ordinary Shabbat'],
    ['2026-01-17', true, 'Shevat'],
    ['2026-02-14', true, 'two-day Rosh Chodesh Adar'],
    ['2026-04-11', true, 'Rosh Chodesh on the following Shabbat'],
    ['2026-04-18', false, 'Rosh Chodesh itself'],
    ['2026-09-05', true, 'Tishri schedule despite omitted blessing'],
    ['2026-10-10', true, 'Cheshvan'],
    ['2027-01-02', true, 'Shevat on the following Shabbat'],
    ['2027-01-09', false, 'Rosh Chodesh itself'],
    ['2027-02-06', true, 'Adar I'],
    ['2027-03-06', true, 'Adar II'],
    ['2027-04-03', true, 'Nisan'],
    ['2027-04-08', false, 'weekday Rosh Chodesh'],
];
foreach ($cases as [$date, $expected, $description]) {
    $actual = isShabbatMevarchim(new DateTimeImmutable($date, new DateTimeZone('Europe/Moscow')));
    if ($actual !== $expected) {
        throw new RuntimeException("$date: $description; expected " . var_export($expected, true));
    }
}
echo count($cases) . " Shabbat Mevarchim checks passed\n";
