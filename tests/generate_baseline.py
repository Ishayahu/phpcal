"""Capture rendered calendar data, excluding clock-dependent scripts."""
import argparse
import json
import re
from datetime import date, timedelta
from html import unescape
from pathlib import Path
from urllib.request import urlopen


def clean(value):
    return " ".join(unescape(re.sub(r"<[^>]+>", "", value)).split())


def extract(html, day):
    html = re.sub(r"<!--.*?-->", "", html, flags=re.S)
    header = html.split('id="subheader"', 1)[1].split('id="mainBlock"', 1)[0]
    dates = re.findall(r'<div class="col-3 date">\s*<div[^>]*>(.*?)</div>', header, re.S)
    parsha = re.search(r'<div class="parsha">\s*<span[^>]*>(.*?)</span>', header, re.S)
    assert len(dates) == 2 and parsha, day
    main = html.split('id="mainBlock"', 1)[1].split('<div class="ads">', 1)[0]
    cards = re.findall(r'<div([^>]*class="white"[^>]*)>\s*<div class="leftside-title">(.*?)</div>\s*<div class="leftside-time"\s*>(.*?)</div>', main, re.S)
    prayers, zmanim, special = {}, {}, []
    for attrs, label, value in cards:
        ident = re.search(r"""id=['"]([^'"]+)['"]""", attrs)
        value = clean(value)
        assert re.fullmatch(r"(?:\d{1,2}:\d{2}|--:--|---)", value), (day, value)
        if ident:
            key = ident.group(1)
            target = zmanim if key in {"alot", "netz", "shma", "hatzot", "shkia", "zeit"} else prayers
            assert key not in target, (day, key)
            target[key] = value
        else:
            special.append({"label": clean(label), "time": value})
    assert len(zmanim) == 6 and len(prayers) >= 9 and special, (day, prayers, zmanim, special)
    return {"date": day.isoformat(), "weekday": (day.weekday()+1)%7,
            "civil_date": clean(dates[1]), "jewish_date": clean(dates[0]),
            "parsha": clean(parsha.group(1)), "prayers": prayers,
            "zmanim": zmanim, "special": special}


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("output", type=Path)
    args = parser.parse_args()
    args.output.mkdir(parents=True, exist_ok=True)
    for year in range(2025, 2029):
        day = date(year, 1, 1)
        rows = []
        while day.year == year:
            with urlopen(f"http://127.0.0.1:8000/index.php?lang=ru&date={day}", timeout=20) as response:
                html = response.read().decode("utf-8")
            assert "</html>" in html.lower(), day
            rows.append(extract(html, day))
            day += timedelta(days=1)
        (args.output / f"{year}.json").write_text(json.dumps(rows, ensure_ascii=False, indent=2)+"\n", encoding="utf-8")
        print(year, len(rows), flush=True)


if __name__ == "__main__":
    main()
