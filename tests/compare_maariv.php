<?php
date_default_timezone_set('Europe/Moscow');
require __DIR__.'/../app/zmanim.php';
require __DIR__.'/../locations.inc';
require __DIR__.'/../times.inc';
$location = searchLocation('Moskau');
$counts = ['legacy'=>0,'tanya'=>0,'equal'=>0];
$hist = [];
$months = [];
$examples = [];
$previous = null;
for ($d = new DateTimeImmutable('2027-01-01'); $d < new DateTimeImmutable('2028-01-01'); $d = $d->modify('+1 day')) {
    $a = GetSunsetDegreesBelowHorizon((int)$d->format('n'),(int)$d->format('j'),(int)$d->format('Y'),6,$location[0],$location[1],$location[2],$location[3]);
    $b = getZmanimCalendar($d)->tzaisBaalHatanya;
    if (!is_array($a) || !$b) throw new RuntimeException($d->format('Y-m-d'));
    $delta = $a[0]*60+$a[1]-((int)$b->format('H')*60+(int)$b->format('i'));
    $winner = $delta>0?'legacy':($delta<0?'tanya':'equal');
    $counts[$winner]++;
    $hist[$delta]=($hist[$delta]??0)+1;
    $month=$d->format('m');
    $months[$month][$winner]=($months[$month][$winner]??0)+1;
    $row=[$d->format('Y-m-d'),sprintf('%02d:%02d',$a[0],$a[1]),$b->format('H:i:s'),$delta];
    if ($winner!==$previous) $examples[]=$row;
    $previous=$winner;
    if (!isset($min)||$delta<$min[3]) $min=$row;
    if (!isset($max)||$delta>$max[3]) $max=$row;
    echo implode(',',$row),PHP_EOL;
}
ksort($hist);
echo 'SUMMARY ',json_encode(compact('counts','hist','months','examples','min','max')),PHP_EOL;
