<?php
require __DIR__ . '/../torah.inc';
require __DIR__ . '/../app/calendar.php';
for ($d = new DateTimeImmutable('2025-01-01'); $d < new DateTimeImmutable('2029-01-01'); $d = $d->modify('+1 day')) {
    $c = getCalendarData($d);
    echo json_encode(['date'=>$d->format('Y-m-d'),'readingTitle'=>$c['torahSections'],'parsha'=>array_values(array_filter(array_map('trim', explode(',', $c['torahSections'])), fn($name)=>in_array($name,array_map('getTorahSectionName',range(0,52)),true))),'jewish'=>$c['jewishDate'],'flags'=>$c['holidays'],'mevarchim'=>$c['shabbatMevarchim'],'candle'=>$c['candleLighting'] ? [$c['candleLighting']['date']->format('Y-m-d'),$c['candleLighting']['afterTzais']] : null,'end'=>$c['kodeshEndDate']?->format('Y-m-d')], JSON_THROW_ON_ERROR), "\n";
}
