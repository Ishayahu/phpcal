<?php
require __DIR__ . '/../app/schedule_config.php';

function check($actual, $expected, string $label): void {
    if ($actual !== $expected) {
        throw new RuntimeException($label . ': ' . var_export($actual, true) . ' != ' . var_export($expected, true));
    }
}
function fixed(int $h, int $m): array {
    return ['type'=>'fixed','hour'=>$h,'minute'=>$m];
}
function zman(string $name, int $offset=0): array {
    return ['type'=>'zman','name'=>$name,'offset'=>$offset];
}
function entry(string $days, string $id, array $time, ?string $csv=null, string $round='later'): array {
    return ['days'=>explode(',', $days),'id'=>$id,'time'=>$time,'csv'=>$csv,'round'=>$round];
}
function parseFixture(string $ini): array {
    $path = tempnam(sys_get_temp_dir(), 'minyan');
    try {
        file_put_contents($path, $ini);
        return readMinyanConfig($path);
    } finally {
        unlink($path);
    }
}
function rejects(string $ini): void {
    try { parseFixture($ini); }
    catch (InvalidArgumentException $e) { return; }
    throw new RuntimeException('Expected rejection: ' . $ini);
}

// Полное сравнение рабочего конфига с независимо заданными ожиданиями.
check(readMinyanConfig(__DIR__.'/../config/minyanim.ini'), [
    'min_interval'=>10,
    'entries'=>[
        'shacharit'=>[
            entry('workdays,friday','shacharit1',fixed(7,30)),
            entry('workdays,friday','shacharit2',fixed(8,30)),
            entry('workdays,friday','shacharit3',fixed(9,15)),
            entry('sunday','shacharit1',fixed(8,0)),
            entry('sunday','shacharit2',fixed(9,0)),
            entry('weekday','shacharit4',fixed(10,0)),
            entry('weekday','shacharit5',fixed(11,0)),
            entry('shabbat','shacharit4',fixed(10,0)),
            entry('shabbat_mevarchim','shacharit4',fixed(10,30)),
            entry('yom_tov','shacharit4',fixed(10,0)),
        ],
        'tehillim'=>[entry('shabbat_mevarchim','tehillim',fixed(8,30))],
        'mincha'=>[
            entry('default','minchaGedola',zman('minchaGedolaBaalHatanya')),
            entry('default','minchaKetana',zman('sunset',-20),'minha-dated.csv','earlier'),
        ],
        'maariv'=>[
            entry('default','maarivFirst',zman('tzaisBaalHatanya'),'maariv-dated.csv'),
            entry('shabbat,yom_tov','maarivFirst',zman('tzais'),'maariv-dated.csv'),
            entry('sunday,workdays','maarivMiddle',fixed(20,0)),
            entry('sunday,workdays','maarivLast',fixed(22,0)),
        ],
        'kabbalat_shabbat'=>[entry('default','main',zman('candleLighting',60),null,'earlier')],
    ]
], 'Production configuration');

// Неизвестная секция и комментарий игнорируются, даже если запись невалидна.
check(parseFixture("[rules]\nmin_interval=0\n[unknown]\ninvalid=garbage\n[mincha]\n; default.hidden=12:00\ndefault.a=00:00\ndefault.b=23:59\n"), [
    'min_interval'=>0,'entries'=>['mincha'=>[
        entry('default','a',fixed(0,0)),entry('default','b',fixed(23,59))
    ]]
], 'Ignored sections and comments; zero interval and time boundaries');
check(parseFixture("[mincha]\ndefault.a=sunset + 1440\ndefault.b=sunset - 1440\ndefault.c=sunset + 0\n"), [
    'min_interval'=>0,'entries'=>['mincha'=>[
        entry('default','a',zman('sunset',1440)),entry('default','b',zman('sunset',-1440)),entry('default','c',zman('sunset'))
    ]]
], 'Default interval and offset boundaries');
check(parseFixture("[rules]\nmin_interval=1440\n"), ['min_interval'=>1440,'entries'=>[]], 'Maximum interval');

foreach (['-1','1441','1.5','abc',''] as $v) rejects("[rules]\nmin_interval=$v\n");
foreach (['24:00','12:60','12:1','12:00:00','sunset + 1441','sunset - x','sunset + 1 - 2','sunset +','../a.csv | sunset','a.txt | sunset','a.csv | b.csv | sunset','sunset, wrong','sunset, earlier, later',''] as $v) {
    rejects("[mincha]\ndefault.a=$v\n");
}
foreach (['unknown.a','default.','default.a.b','default,,friday.a','noDot'] as $key) {
    rejects("[mincha]\n$key=12:00\n");
}
echo "Schedule configuration tests passed\n";
