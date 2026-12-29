<?php
require_once __DIR__ . '/../torah.inc';
require_once __DIR__ . '/../app/calendar.php';

function checkAvot(bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$checks = 0;
for ($year = 5750; $year < 5850; $year++) {
    $chapters = [];
    $start = jewishtojd(1, 1, $year);
    $end = jewishtojd(1, 1, $year + 1);
    for ($jd = $start; $jd < $end; $jd++) {
        [$m, $d, $y] = array_map('intval', explode('/', jdtogregorian($jd)));
        $date = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $m, $d));
        $actual = getPirkeiAvotChapters($date);
        [$hm, $hd] = array_map('intval', explode('/', jdtojewish($jd)));
        $eligible = jddayofweek($jd) === 6
            && $jd >= jewishtojd(8, 23, $year)
            && !($hm === 10 && in_array($hd, [6, 7], true))
            && !($hm === 12 && in_array($hd, [8, 9], true));
        checkAvot($eligible === ($actual !== []), $date->format('Y-m-d') . ' eligibility');
        if ($eligible) {
            checkAvot(count($actual) <= 2, 'Too many chapters');
            if (count($chapters) < 18) {
                checkAvot(count($actual) === 1, 'Early combined chapters');
            }
            if (count($actual) === 2) {
                checkAvot(in_array($actual, [[1,2],[3,4],[5,6]], true), 'Invalid pair');
            }
            array_push($chapters, ...$actual);
        }
        $checks++;
    }
    checkAvot($chapters === array_merge(range(1,6),range(1,6),range(1,6),range(1,6)), "Incomplete cycles: $year");
}
echo "$checks dates and 100 annual cycles verified\n";
