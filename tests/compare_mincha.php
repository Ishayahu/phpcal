<?php
date_default_timezone_set('Europe/Moscow');
require __DIR__.'/../app/zmanim.php';
require __DIR__.'/../times.inc';
$expected=[42,42,43,43,43,44,44,45,45,46,46,47,47,48,48,49,49,50,50,51,52,52,53,53,54,54,55,55,56];
function ceilMinute($t) { return (int)$t->format('H')*60+(int)$t->format('i')+((int)$t->format('s')>0?1:0); }
$stats=[];
foreach($expected as $i=>$m) {
$d=(new DateTimeImmutable('2026-12-11'))->modify("+$i days");
$c=getZmanimCalendar($d);
$a=$c->sunrise;$b=$c->sunset;
$legacy=GetProportionalHours(6.5,[$a->format('H'),$a->format('i')],[$b->format('H'),$b->format('i')]);
$ordinary=(int)ceil(($a->getTimestamp()+($b->getTimestamp()-$a->getTimestamp())*6.5/12)/60);
$ordinary=(int)date('H',$ordinary*60)*60+(int)date('i',$ordinary*60);
$v=['legacy'=>$legacy[0]*60+$legacy[1],'ordinaryCeil'=>$ordinary,'tanya'=>ceilMinute($c->minchaGedolaBaalHatanya),'greater30'=>ceilMinute($c->minchaGedolaBaalHatanyaGreaterThan30)];
$v['currentMax']=max($v['legacy'],(int)$c->minchaGedolaBaalHatanya->format('H')*60+(int)$c->minchaGedolaBaalHatanya->format('i'));
foreach($v as $k=>$x){$delta=$x-(720+$m);$stats[$k][$delta]=($stats[$k][$delta]??0)+1;}
echo $d->format('Y-m-d'),' ',json_encode($v),' expected ',720+$m,PHP_EOL;
}
echo 'SUMMARY ',json_encode($stats),PHP_EOL;
