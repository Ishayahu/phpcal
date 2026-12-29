<?php
require_once __DIR__ . '/../app/liturgy.php';

$count = 0;
function check($actual, $expected, string $label): void {
    global $count;
    if ($actual !== $expected) {
        throw new RuntimeException($label . ': expected ' . json_encode($expected) . ', got ' . json_encode($actual));
    }
    $count++;
}
function blocks(string $civil): array {
    $date = new DateTimeImmutable($civil, new DateTimeZone('Europe/Moscow'));
    $next = $date->modify('+1 day');
    return getLiturgicalInsertions([
        'selectedDate' => $date, 'nextDate' => $next,
        'jewishDate' => getJewishDate($date), 'nextJewishDate' => getJewishDate($next),
        'weekday' => (int) $date->format('w'),
    ]);
}
// Explicit Gregorian fixtures, including the Julian leap year 2100.
foreach (['2026-12-04','2027-12-05','2099-12-05','2100-12-05',
          '2199-12-06','2200-12-06','2399-12-08','2400-12-07'] as $start) {
    $date = new DateTimeImmutable($start);
    $before = blocks($date->modify('-1 day')->format('Y-m-d'));
    $at = blocks($start);
    $after = blocks($date->modify('+1 day')->format('Y-m-d'));
    check($before['evening'][1], 'vetenBracha', "$start previous evening");
    check($at['daytime'][1], 'vetenBracha', "$start daytime");
    check($at['evening'][1], 'vetenTalUmatar', "$start evening");
    check($after['daytime'][1], 'vetenTalUmatar', "$start next daytime");
}
foreach (['2026-12-31','2027-01-01','2100-12-31','2101-01-01'] as $civil) {
    foreach (blocks($civil) as $block) {
        check(array_slice($block,0,2), ['mashivHaruach','vetenTalUmatar'], $civil);
    }
}
function hebrewCivil(int $month,int $day,int $year): string {
    [$m,$d,$y] = explode('/', jdtogregorian(jewishtojd($month,$day,$year)));
    return sprintf('%04d-%02d-%02d',$y,$m,$d);
}
foreach ([5786,5787,5788,5789] as $year) {
    foreach ([[1,21,'moridHatal','mashivHaruach'],[8,14,'mashivHaruach','moridHatal']] as [$m,$d,$day,$eve]) {
        $b = blocks(hebrewCivil($m,$d,$year));
        check($b['daytime'][0],$day,"wind $year $m/$d daytime");
        check($b['evening'][0],$eve,"wind $year $m/$d evening");
    }
    $b = blocks(hebrewCivil(8,14,$year));
    check($b['daytime'][1],'vetenTalUmatar',"Pesach $year daytime");
    check($b['evening'][1],'vetenBracha',"Pesach $year evening");
    $b = blocks(hebrewCivil(1,10,$year));
    check(in_array('tenDaysOfRepentance',$b['daytime'],true),true,"YK $year");
    check(in_array('tenDaysOfRepentance',$b['evening'],true),false,"after YK $year");
    check(in_array('aneinuMincha',$b['daytime'],true),false,"YK Aneinu $year");
    $b = blocks(hebrewCivil(7,14,$year));
    check(in_array('alHanissim',$b['daytime'],true),true,"Purim $year");
    if (isJewishLeapYear($year)) {
        $b = blocks(hebrewCivil(6,14,$year));
        check(in_array('alHanissim',$b['daytime'],true),false,"Purim Katan $year");
    }
    $b = blocks(hebrewCivil(4,1,$year));
    check(in_array('yaaleVeyavo',$b['daytime'],true),true,"RC Tevet $year");
    check(in_array('alHanissim',$b['daytime'],true),true,"Hanukkah RC $year");
    $b = blocks(hebrewCivil(4,10,$year));
    check(in_array('aneinuMincha',$b['daytime'],true),true,"Tevet fast $year");
    check(in_array('aneinuMincha',$b['evening'],true),false,"Tevet evening $year");
}
$b = blocks('2026-01-10');
check(in_array('ataChonantanu',$b['evening'],true),true,'ordinary Shabbat');
$b = blocks('2026-04-02');
check(in_array('ataChonantanu',$b['evening'],true),false,'first Pesach day');
$b = blocks('2026-04-03');
check(in_array('ataChonantanu',$b['evening'],true),false,'Pesach into Shabbat');

// Check every Hanukkah day and both adjacent days in a full Metonic cycle.
foreach (range(5780,5798) as $year) {
    $first = new DateTimeImmutable(hebrewCivil(3,25,$year));
    for ($i = -1; $i <= 8; $i++) {
        $civil = $first->modify(sprintf('%+d days',$i))->format('Y-m-d');
        $b = blocks($civil);
        check(in_array('alHanissim',$b['daytime'],true),$i >= 0 && $i <= 7,"Hanukkah $year offset $i daytime");
        check(in_array('alHanissim',$b['evening'],true),$i >= -1 && $i <= 6,"Hanukkah $year offset $i evening");
    }
}
// Explicit civil fixtures for postponed fasts and the advanced Fast of Esther.
foreach ([
    ['2022-08-06',false,false], ['2022-08-07',true,true],
    ['2022-07-16',false,false], ['2022-07-17',true,false],
    ['2024-03-21',true,false], ['2024-03-23',false,false],
    ['2024-10-05',false,false], ['2024-10-06',true,false],
] as [$civil,$aneinu,$nachem]) {
    $b = blocks($civil);
    check(in_array('aneinuMincha',$b['daytime'],true),$aneinu,"fast $civil");
    check(in_array('nachemMincha',$b['daytime'],true),$nachem,"Nachem $civil");
    check(in_array('aneinuMincha',$b['evening'],true),false,"evening Aneinu $civil");
    check(in_array('nachemMincha',$b['evening'],true),false,"evening Nachem $civil");
}

// Shabbat into Yom Tov, including Shabbat that is itself Yom Tov.
foreach ([
    ['2021-03-27',true,false],
    ['2025-04-12',true,false],
    ['2026-09-12',true,false],
    ['2026-01-10',false,true],
    ['2026-04-02',false,false],
    ['2026-04-03',false,false],
    ['2026-04-09',false,true],
] as [$civil,$vatodienu,$ata]) {
    $b = blocks($civil);
    check(in_array('vatodienu',$b['daytime'],true),false,"daytime Vatodienu $civil");
    check(in_array('vatodienu',$b['evening'],true),$vatodienu,"evening Vatodienu $civil");
    check(in_array('ataChonantanu',$b['evening'],true),$ata,"evening Ata Chonantanu $civil");
}
echo "$count liturgical checks passed\n";
