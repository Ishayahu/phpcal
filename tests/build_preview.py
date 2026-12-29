from pathlib import Path
from urllib.request import urlopen
from urllib.parse import urlencode, parse_qs
from html import escape, unescape
import re
import shutil
import time

out = Path("preview")
out.mkdir(exist_ok=True)
dates = ["2026-12-29", "2027-01-01", "2027-01-02", "2027-04-22"]
langs = ["ru", "en", "he"]
themes = ["classic", "modern"]
for _ in range(30):
    try:
        urlopen("http://127.0.0.1:8000/", timeout=2).close()
        break
    except OSError:
        time.sleep(1)
for directory in ("css", "js", "assets", "images", "fonts", "img"):
    if Path(directory).is_dir():
        shutil.copytree(directory, out / directory, dirs_exist_ok=True)
for file in Path(".").glob("*.css"):
    shutil.copy2(file, out / file.name)
links = []
for date in dates:
    for lang in langs:
        for theme in themes:
            name = f"{date}-{lang}-{theme}.html"
            query = urlencode(dict(date=date, lang=lang, theme=theme))
            html = urlopen("http://127.0.0.1:8000/?" + query).read().decode()
            assert "</html>" in html
            def rewrite(match):
                q = parse_qs(unescape(match.group(1)))
                d = q.get("date", [""])[0]
                l = q.get("lang", [lang])[0]
                t = q.get("theme", [theme])[0]
                return 'href="' + (f"{d}-{l}-{t}.html" if d in dates and l in langs and t in themes else "index.html") + '"'
            html = re.sub(r'href="\?([^"]+)"', rewrite, html)
            html = html.replace('data-today="1"', 'data-today="0"')
            html = re.sub(r'<form\b[^>]*>.*?</form>', '', html, flags=re.S)
            html = html.replace("</body>", '<p><a href="index.html">Preview / Демо</a></p></body>')
            (out / name).write_text(html, encoding="utf-8")
            links.append(f'<li><a href="{name}">{date} — {lang} — {theme}</a></li>')
(out / "index.html").write_text('<!doctype html><html lang="ru"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Calendar preview</title><h1>Calendar preview</h1><p>Static test dates / Тестовые даты</p><ul>' + ''.join(links) + '</ul></html>', encoding="utf-8")
