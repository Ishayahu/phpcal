import json
from pathlib import Path
from collections import Counter, defaultdict
oldkeys = dict(zip("shakharit730 shakharit830 shakharit915 shakharit1000 shakharit1100 minkhagdola minkhaktana maariv maarivlast alot netz shma hatzot shkia zeit".split(),"shacharit1 shacharit2 shacharit3 shacharit4 shacharit5 minchaGedola minchaKetana maarivFirst maarivLast alosHashachar sunrise sofZmanShmaBaalHatanya chatzos sunset tzaisBaalHatanya".split()))
def time(v):
    if v in (None,"--:--","---","—"): return None
    return v.zfill(5)
def norm(d):
    return {oldkeys.get(k,k):time(v) for k,v in d.items() if time(v) is not None}
counts=Counter()
examples=defaultdict(list)
def diff(kind,day,a,b):
    if a==b:return
    counts[kind]+=1
    if len(examples[kind])<8:examples[kind].append([day,a,b])
for p in sorted(Path("candidate").glob("*.json")):
    old=json.loads((Path("tests/fixtures/calendar")/p.name).read_text())
    new=json.loads(p.read_text())
    assert len(old)==len(new)
    for a,b in zip(old,new):
        day=a["date"]
        assert day==b["date"]
        for k in ("weekday","civil_date","jewish_date","parsha"):
            x,y=a[k],b[k]
            if isinstance(x,str):x,y=x.casefold(),y.casefold()
            diff(k,day,x,y)
        for section in ("prayers","zmanim"):
            x,y=norm(a[section]),norm(b[section])
            for k in sorted(x.keys()|y.keys()):
                diff(section+"."+k,day,x.get(k),y.get(k))
        def special(row):
            return [(v["label"].replace("Ближайшее зажигание свечей","Зажигание свечей").replace("Выход шаббата","Конец субботы").replace("Выход йом това","Конец праздника"),time(v["time"])) for v in row["special"]]
        diff("special",day,special(a),special(b))
        x,y=dict(special(a)),dict(special(b))
        for label in sorted(x.keys()|y.keys()):
            if x.get(label)==y.get(label): continue
            kind = "removed" if label not in y else "added" if label not in x else "changed"
            diff("special."+label+"."+kind,day,x.get(label),y.get(label))
print(json.dumps({"counts":counts,"examples":examples},ensure_ascii=False,indent=2))
