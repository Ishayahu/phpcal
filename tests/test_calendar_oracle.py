"""Independent calendar oracle; astronomical library calculations are out of scope."""
import datetime as dt
import json
import subprocess
from pyluach import dates, hebrewcal, parshios

ONE = dt.timedelta(days=1)
def heb(d):
    return dates.GregorianDate(d.year,d.month,d.day).to_heb()
def yt(d):
    h=heb(d)
    return h.day in {1:{15,16,21,22},3:{6,7},7:{1,2,10,15,16,22,23}}.get(h.month,set())
def hol(d):
    h=heb(d)
    return (h.month==1 and 17<=h.day<=20) or (h.month==7 and 17<=h.day<=21)
def holy(d):
    return d.weekday()==5 or yt(d)
def mev(d):
    if d.weekday()!=5 or heb(d).day in (1,30):
        return False
    return any(heb(d+i*ONE).day in (1,30) for i in range(1,8))
def expected(d):
    h=heb(d)
    names={1:'Nisan',2:'Iyyar',3:'Sivan',4:'Tammuz',5:'Av',6:'Elul',7:'Tishri',8:'Heshvan',9:'Kislev',10:'Tevet',11:'Shevat',12:'AdarI' if hebrewcal.Year(h.year).leap else 'Adar',13:'AdarII'}
    tomorrow=d+ONE
    first=yt(d) and yt(tomorrow)
    second=yt(d) and hol(tomorrow)
    last=yt(d) and not yt(tomorrow) and not hol(tomorrow)
    fast=h.fast_day()
    flags=dict(erevYomTov=not yt(d) and yt(tomorrow),firstDayOfYomTov=first,secondDayOfYomTov=second,lastDayOfYomTov=last,isYomTov=yt(d),mozeiYomTov=second or last,holAmoed=hol(d),tishaBeAv=bool(fast and h.month==5),tzom=bool(fast) or (h.month==7 and h.day==10))
    candle=None
    for i in range(1 if holy(d) else 7):
        x=d+i*ONE
        if holy(x+ONE):
            candle=[x.isoformat(),holy(x) and yt(x+ONE) and (x+ONE).weekday()!=5]
            break
    sat=d+((5-d.weekday())%7)*ONE
    end=(d if not holy(tomorrow) else None) if holy(d) else (None if any(yt(d+i*ONE) for i in range((sat-d).days+2)) else sat)
    names_ru = "Брейшит|Ноах|Лех Леха|Ваера|Хаей Сара|Толдот|Ваецэ|Ваишлах|Ваешев|Микец|Ваигаш|Ваехи|Шмот|Ваэра|Бо|Бешалах|Итро|Мишпатим|Трума|Тецавэ|Ки тиса|Ваякhель|Пкудей|Ваикра|Цав|Шмини|Тазрия|Мецора|Ахарей мот|Кдошим|Эмор|Беhар|Бехукатай|Бамидбар|Насо|Беhаалотха|Шлах леха|Корах|Хукат|Балак|Пинхас|Матот|Масаей|Дварим|Ваэтханан|Экев|Ръэ|Шофтим|Ки-тецэ|Ки-таво|Нецавим|Ваелех|hаазину".split("|")
    portions = [names_ru[i] for i in (parshios.getparsha(heb(sat), israel=False) or []) if i < 53]
    sh = heb(sat)
    festival = None
    if sh.month == 7:
        festival = {1:'Рош а-Шана',2:'Рош а-Шана',10:'Йом Кипур',15:'Суккот',16:'Суккот',22:'Шмини Ацерет',23:'Симхат Тора'}.get(sh.day)
        if 17 <= sh.day <= 21: festival = 'Холь а-моэд Суккот'
    if sh.month == 1:
        if sh.day in (15,16,21,22): festival = 'Песах'
        if 17 <= sh.day <= 20: festival = 'Холь а-моэд Песах'
    if sh.month == 3 and sh.day in (6,7): festival = 'Шавуот'
    return dict(festival=festival,parsha=portions,jewish=(h.year,names[h.month],h.day),flags=flags,mevarchim=mev(d),candle=candle,end=end.isoformat() if end else None)
rows=subprocess.check_output(['php','tests/export_calendar.php'],text=True).splitlines()
assert len(rows)==1461
errors=[]
for i,line in enumerate(rows):
    r=json.loads(line)
    d=dt.date(2025,1,1)+i*ONE
    assert r.pop('date')==d.isoformat()
    j=r['jewish']
    r['jewish']=(j['year'],j['monthName'],j['day'])
    exp=expected(d)
    title=r.pop('readingTitle')
    festival=exp.pop('festival')
    if festival is not None and title != festival:
        errors.append(f'{d} festival title: PHP={title} Python={festival}')
    for key,value in exp.items():
        if r[key]!=value:
            errors.append(f'{d} {key}: PHP={r[key]} Python={value}')
print('\n'.join(errors))
print(f'{len(rows)} dates; {len(errors)} mismatches')
assert not errors
