import { pirkeiAvot } from '@hebcal/learning';
import { execFileSync } from 'node:child_process';

const php = `
require 'torah.inc';
require 'app/calendar.php';
$out = [];
for ($jd = jewishtojd(1,1,5750); $jd < jewishtojd(1,1,5850); $jd++) {
    [$m,$d,$y] = array_map('intval', explode('/', jdtogregorian($jd)));
    $date = new DateTimeImmutable(sprintf('%04d-%02d-%02d',$y,$m,$d));
    $out[$date->format('Y-m-d')] = getPirkeiAvotChapters($date);
}
echo json_encode($out, JSON_THROW_ON_ERROR);
`;
const dates = JSON.parse(execFileSync('php', ['-r', php], {encoding:'utf8',maxBuffer: 10*1024*1024}));
let mismatches = 0;
for (const [key, actual] of Object.entries(dates)) {
    const [y,m,d] = key.split('-').map(Number);
    const expected = pirkeiAvot(new Date(y,m-1,d,12), false) ?? [];
    if (JSON.stringify(actual) !== JSON.stringify(expected)) {
        if (mismatches < 40) console.error(key, 'PHP:', actual, 'Hebcal:', expected);
        mismatches++;
    }
}
console.log(Object.keys(dates).length, 'dates compared;', mismatches, 'mismatches');
if (mismatches) process.exitCode = 1;
