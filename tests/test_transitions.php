<?php
require_once __DIR__ . '/../app/calendar.php';
require_once __DIR__ . '/../app/zmanim.php';

// Gregorian festival dates independently checked with PyLuach.
// Expected display rules are the agreed website policy, not a second astronomical model.
$cases = [
    ['2026-01-12', '2026-01-16', false, '2026-01-17'],
    ['2026-01-16', '2026-01-16', false, '2026-01-17'],
    ['2026-01-17', null, null, '2026-01-17'],
    ['2026-03-30', '2026-04-01', false, null],
    ['2026-04-02', '2026-04-02', true, null],
    ['2026-04-03', '2026-04-03', false, null],
    ['2026-04-09', null, null, '2026-04-09'],
    ['2026-05-22', '2026-05-22', false, null],
    ['2026-05-23', null, null, '2026-05-23'],
    ['2026-09-12', '2026-09-12', true, null],
    ['2026-09-13', null, null, '2026-09-13'],
    ['2026-09-20', '2026-09-20', false, null],
    ['2026-09-21', null, null, '2026-09-21'],
    ['2025-04-07', '2025-04-11', false, null],
    ['2025-04-12', '2025-04-12', true, null],
    ['2025-04-13', '2025-04-13', true, null],
    ['2025-04-14', null, null, '2025-04-14'],
    ['2028-09-30', null, null, '2028-09-30'],
];

function checkTransition($actual, $expected, string $label): void
{
    if ($actual !== $expected) {
        throw new RuntimeException($label . ': expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

$tz = new DateTimeZone('Europe/Moscow');
foreach ($cases as [$value, $lightingDate, $afterTzais, $endDate]) {
    $date = new DateTimeImmutable($value, $tz);
    $shabbat = $date->modify(sprintf('%+d days', 6 - (int) $date->format('w')));
    $lighting = getCandleLightingData($date);
    $end = getKodeshEndDate($date, $shabbat);
    checkTransition(($lighting['date'] ?? null)?->format('Y-m-d'), $lightingDate, "$value lighting date");
    checkTransition($lighting['afterTzais'] ?? null, $afterTzais, "$value lighting rule");
    checkTransition($end?->format('Y-m-d'), $endDate, "$value end date");

    $lightingTime = getCandleLightingTime($lighting);
    if ($lightingDate === null) {
        checkTransition($lightingTime, null, "$value no lighting");
    } else {
        $reference = getZmanimCalendar(new DateTimeImmutable($lightingDate, $tz));
        $expected = $afterTzais ? roundTimeUp($reference->getTzaisGeonim8Point5Degrees()) : roundTimeDown($reference->getCandleLighting());
        checkTransition($lightingTime['date']->format('Y-m-d'), $lightingDate, "$value calculated lighting date");
        checkTransition($lightingTime['time'], $expected, "$value lighting time");
    }

    $expectedEnd = null;
    if ($endDate !== null) {
        $reference = getZmanimCalendar(new DateTimeImmutable($endDate, $tz));
        $expectedEnd = roundTimeUp($reference->getTzaisGeonim8Point5Degrees());
    }
    checkTransition(getKodeshEndTime($end), $expectedEnd, "$value end time");
}
echo count($cases) . " holy-day transition cases passed\n";
