import json
import subprocess
from datetime import date, timedelta
from pyluach import dates, hebrewcal

php = r'''
require 'torah.inc';
require 'app/calendar.php';
$out = [];
for ($y = 5750; $y < 5850; $y++) {
    for ($m = 1; $m <= 13; $m++) {
        if ($m === 6 && !isJewishLeapYear($y)) continue;
        $out["$y/$m"] = calculateMolad($y, $m);
    }
}
$days = [];
for ($d = new DateTimeImmutable('2025-01-01'); $d < new DateTimeImmutable('2029-01-01'); $d = $d->modify('+1 day')) {
    $c = getCalendarData($d);
    $days[$d->format('Y-m-d')] = $c['molad'];
}
echo json_encode([$out, $days], JSON_THROW_ON_ERROR);
'''
months, days = json.loads(subprocess.check_output(['php', '-r', php], text=True))
def php_month(h):
    return h.month + 7 if h.month <= 6 else (7 if h.month == 12 and not hebrewcal.Year(h.year).leap else h.month - 6)

def expected(h):
    return hebrewcal.Month(h.year, h.month).molad_announcement()

for key, actual in months.items():
    y, m = map(int, key.split('/'))
    p = m - 7 if m >= 8 else (12 if m == 7 and not hebrewcal.Year(y).leap else m + 6)
    want = hebrewcal.Month(y, p).molad_announcement()
    assert actual == want, (key, actual, want)

for key, actual in days.items():
    d = date.fromisoformat(key)
    h = dates.GregorianDate(d.year, d.month, d.day).to_heb()
    target = None
    if d.weekday() == 5 and h.day not in (1, 30):
        if any((h+i).day in (1,30) for i in range(1,8)):
            target = next(h+i for i in range(1,9) if (h+i).day == 1)
    if target is None:
        assert actual is None, (key, actual)
    else:
        assert actual is not None, key
        assert actual['year'] == target.year and actual['month'] == php_month(target), (key, actual, target)
        assert {k: actual[k] for k in ('weekday','hour','minutes','parts')} == expected(target), (key, actual, expected(target))
print(f'{len(months)} molad announcements and {len(days)} selected dates verified')
