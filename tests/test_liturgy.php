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
echo "$count liturgical checks passed\n";
