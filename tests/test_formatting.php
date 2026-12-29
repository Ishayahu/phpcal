<?php
require_once __DIR__ . '/../torah.inc';
require_once __DIR__ . '/../app/calendar.php';
require_once __DIR__ . '/../app/localization.php';
require_once __DIR__ . '/../app/formatting.php';

function checkEqual($actual, $expected): void
{
    if ($actual !== $expected) {
        throw new RuntimeException(var_export([$actual, $expected], true));
    }
}

$ru = getLocalization('ru');
$en = getLocalization('en');
$he = getLocalization('he');
checkEqual(formatTime(null), null);
checkEqual(formatTime([7, 5]), '07:05');
checkEqual(formatTime(new DateTimeImmutable('2027-01-15 07:05:59')), '07:05');
checkEqual(formatDate(new DateTimeImmutable('2027-01-15'), $ru), '15 января 2027');
checkEqual(formatDate(new DateTimeImmutable('2027-01-15'), $en), '15 January 2027');
checkEqual(formatDate(new DateTimeImmutable('2027-01-15'), $he), '15 ינואר 2027');
checkEqual(formatDate(['day'=>1,'monthName'=>'AdarII','year'=>5787], $ru), '1 Адара II 5787');
checkEqual(formatMolad(['monthName'=>'Shevat','weekday'=>1,'hour'=>8,'minutes'=>42,'parts'=>7], $ru), 'Швата: понедельник, 08:42, 7 халаким');
checkEqual(formatTorahReading([21,22], $en), 'Vayakhel, Pekudei');
checkEqual(formatTorahReading([21,22], $he), 'ויקהל, פקודי');

$count = 0;
for ($jd = jewishtojd(1,1,5750); $jd < jewishtojd(1,1,5850); $jd++) {
    if (jddayofweek($jd) !== 6) {
        continue;
    }
    [$month,$day,$year] = array_map('intval', explode('/', jdtojewish($jd)));
    $date = ['month'=>$month,'day'=>$day,'year'=>$year,'monthName'=>getJewishMonthName($month,$year)];
    $ids = getShabbatReadingIds($date);
    checkEqual(formatTorahReading($ids,$ru), getShabbatReadingTitle($date));
    foreach ([$en,$he] as $dictionary) {
        if (formatTorahReading($ids,$dictionary) === '') {
            throw new RuntimeException("Missing reading translation: $jd");
        }
    }
    $count++;
}
echo "$count Shabbat readings and 10 formatting checks verified\n";
