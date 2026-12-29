<?php
require_once __DIR__ . '/../app/zmanim.php';

function check($actual, $expected, string $label): void
{
    if ($actual !== $expected) {
        throw new RuntimeException($label . ': ' . var_export($actual, true));
    }
}

$cases = [
    ['12:30:00', [12, 30], [12, 30]],
    ['12:30:01', [12, 30], [12, 31]],
    ['12:30:59', [12, 30], [12, 31]],
    ['12:59:59', [12, 59], [13, 0]],
    ['23:59:59', [23, 59], [0, 0]],
    ['12:30:00.000001', [12, 30], [12, 31]],
];
foreach ($cases as [$value, $down, $up]) {
    $time = new DateTimeImmutable('2027-01-01 ' . $value);
    check(roundTimeDown($time), $down, 'Round down ' . $value);
    check(roundTimeUp($time), $up, 'Round up ' . $value);
}

// Seasonal dates exercise the full-precision interface, not a separate
// astronomical reference model.
$keys = [
    'alosHashachar', 'sunrise', 'sofZmanShmaBaalHatanya', 'chatzos',
    'minchaGedolaBaalHatanya', 'sunset', 'tzaisBaalHatanya',
    'candleLighting', 'tzais'
];
foreach (['2027-03-20', '2027-06-21', '2027-09-23', '2027-12-22'] as $value) {
    $date = new DateTimeImmutable($value, new DateTimeZone('Europe/Moscow'));
    $calendar = getZmanimCalendar($date);
    $zmanim = getDailyZmanim($date);
    check(array_keys($zmanim), $keys, 'Keys ' . $value);
    foreach ($keys as $key) {
        $method = match ($key) {
            'alosHashachar' => 'getAlos16Point1Degrees',
            'chatzos' => 'getChatzosHayom',
            'tzais' => 'getTzaisGeonim8Point5Degrees',
            default => 'get' . ucfirst($key),
        };
        $expected = $calendar->$method();
        $actual = $zmanim[$key];
        check($actual?->format('Y-m-d H:i:s.u e'), $expected?->format('Y-m-d H:i:s.u e'), $value . ' ' . $key);
    }
}
echo "Zmanim tests passed\n";
