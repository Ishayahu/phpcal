<?php
require __DIR__ . '/../app/calendar.php';

function checkDay($month, $day, $weekday, $expected) {
    $flags = getHolidayFlags(['monthName' => $month, 'day' => $day], $weekday);
    foreach ($flags as $name => $actual) {
        if ($actual !== in_array($name, $expected, true)) {
            throw new RuntimeException("$month $day weekday $weekday: unexpected $name");
        }
    }
}
checkDay('Nisan', 14, 1, ['erevYomTov']);
checkDay('Nisan', 15, 2, ['firstDayOfYomTov', 'isYomTov']);
checkDay('Nisan', 16, 3, ['secondDayOfYomTov', 'isYomTov', 'mozeiYomTov']);
checkDay('Nisan', 17, 4, ['holAmoed']);
checkDay('Nisan', 20, 0, ['holAmoed', 'erevYomTov']);
checkDay('Nisan', 21, 1, ['firstDayOfYomTov', 'isYomTov']);
checkDay('Nisan', 22, 2, ['lastDayOfYomTov', 'isYomTov', 'mozeiYomTov']);
checkDay('Nisan', 23, 3, []);
checkDay('Tishri', 1, 4, ['firstDayOfYomTov', 'isYomTov']);
checkDay('Tishri', 2, 5, ['lastDayOfYomTov', 'isYomTov', 'mozeiYomTov']);
checkDay('Tishri', 3, 6, []);
checkDay('Tishri', 4, 0, ['tzom']);
checkDay('Tishri', 10, 1, ['lastDayOfYomTov', 'isYomTov', 'mozeiYomTov', 'tzom']);
checkDay('Tishri', 16, 3, ['secondDayOfYomTov', 'isYomTov', 'mozeiYomTov']);
checkDay('Tishri', 21, 1, ['holAmoed', 'erevYomTov']);
checkDay('Tishri', 22, 2, ['firstDayOfYomTov', 'isYomTov']);
checkDay('Tishri', 23, 3, ['lastDayOfYomTov', 'isYomTov', 'mozeiYomTov']);
checkDay('Sivan', 6, 1, ['firstDayOfYomTov', 'isYomTov']);
checkDay('Sivan', 7, 2, ['lastDayOfYomTov', 'isYomTov', 'mozeiYomTov']);
checkDay('AdarII', 11, 4, ['tzom']);
checkDay('AdarII', 13, 6, []);
checkDay('AdarI', 13, 3, []);
checkDay('Tammuz', 17, 6, []);
checkDay('Tammuz', 18, 0, ['tzom']);
checkDay('Av', 9, 6, []);
checkDay('Av', 10, 0, ['tzom', 'tishaBeAv']);
echo "Holiday flags: 26 cases passed\n";
