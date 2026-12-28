<?php
require __DIR__ . '/../torah.inc';
require __DIR__ . '/../app/calendar.php';
for ($d = new DateTimeImmutable('2025-01-01'); $d < new DateTimeImmutable('2029-01-01'); $d = $d->modify('+1 day')) {
    $c = getCalendarData($d);
    echo json_encode(['date'=>$d->format('Y-m-d'),'jewish'=>$c['jewishDate'],'flags'=>$c['holidays'],'mevarchim'=>$c['shabbatMevarchim'],'candle'=>$c['candleLighting'] ? [$c['candleLighting']['date']->format('Y-m-d'),$c['candleLighting']['afterTzais']] : null,'end'=>$c['kodeshEndDate']?->format('Y-m-d')], JSON_THROW_ON_ERROR), "\n";
}
