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
    header = html.split('<header>', 1)[1].split('</header>', 1)[0]
    dates = re.search(r'<time datetime="\d{4}-\d{2}-\d{2}">(.*?)</time>\s*—\s*(.*?)</p>', header, re.S)
    parsha = re.search(r'<p>Недельная глава:\s*(.*?)</p>', header, re.S)
    assert dates and parsha, day
    daytime = re.search(r'id="jewish-date"[^>]*data-daytime="([^"]+)"', header)
    assert daytime, day
    def section(name):
        match = re.search(r'<section id="' + name + r'"[^>]*>(.*?)</section>', html, re.S)
        return match.group(1) if match else ""
    def times(name):
        result = {}
        for key, body in re.findall(r'<tr\b[^>]*\sid="([^"]+)"[^>]*>(.*?)</tr>', section(name), re.S):
            value = re.search(r'<time datetime="(\d{2}:\d{2})">', body)
            assert key not in result, (day, key)
            if value is None:
                assert name == "zmanim" and re.search(r"<td>\s*—\s*</td>", body), (day, key, body)
            result[key] = value.group(1) if value else None
        return result
    prayers, zmanim = times("prayers"), times("zmanim")
    special = []
    for label, value in re.findall(r'<th scope="row">(.*?)</th>\s*(?:<td><time datetime="\d{4}-\d{2}-\d{2}">[^<]*</time></td>\s*)?<td><time datetime="[^"]+">(.*?)</time></td>', section("holy"), re.S):
        special.append({"label": clean(label), "time": clean(value)})
    assert len(zmanim) == 6 and prayers, (day, prayers, zmanim)
    return {"date": day.isoformat(), "weekday": (day.weekday()+1)%7,
            "civil_date": clean(dates.group(1)), "jewish_date": clean(daytime.group(1)),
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
