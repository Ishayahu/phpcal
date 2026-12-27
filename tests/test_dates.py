import re
import unittest
from urllib.request import Request, urlopen
from urllib.error import HTTPError
from datetime import datetime
from zoneinfo import ZoneInfo

BASE_URL = "http://127.0.0.1:8000/index.php"
MONTHS = "Января Февраля Марта Апреля Мая Июня Июля Августа Сентября Октября Ноября Декабря".split()


class DateTests(unittest.TestCase):
    def request(self, query=""):
        req = Request(f"{BASE_URL}?lang=ru&{query}",
                      headers={"Accept-Language": "ru"})
        with urlopen(req, timeout=15) as response:
            return response.read().decode("utf-8")

    def test_language_and_location(self):
        def page(query="", language=None):
            headers = {} if language is None else {"Accept-Language": language}
            req = Request(f"{BASE_URL}?date=2027-01-15&{query}", headers=headers)
            with urlopen(req, timeout=15) as response:
                html = response.read().decode("utf-8")
            # Compare the rendered schedule, excluding clock-dependent scripts.
            return html.split('id="mainBlock"', 1)[1].split('</body>', 1)[0].split('<script', 1)[0]

        russian = page("lang=ru")
        for query, language in [
            ("lang=fr", "en"), ("lang=ja", None),
            ("lang[]=en", None), ("", "fr"), ("", None),
            ("lang=ru", "en"), ("lang=ru&activelocation=London", None),
        ]:
            with self.subTest(query=query, language=language):
                self.assertEqual(page(query, language), russian)
        for language in ("en", "he"):
            with self.subTest(language=language):
                self.assertNotEqual(page("lang=" + language), russian)
                self.assertEqual(page("", language), page("lang=" + language))

    def assert_date(self, html, expected):
        # Restrict the assertion to the civil-date header, not incidental text.
        header = html.split('id="subheader"', 1)[1].split('id="mainBlock"', 1)[0]
        dates = re.findall(r'<div class="col-3 date">\s*<div[^>]*>\s*([^<]+)', header)
        self.assertEqual(len(dates), 2)
        self.assertEqual(" ".join(dates[-1].split()), expected)
        self.assertIn("</html>", html.lower())

    def test_today(self):
        today = datetime.now(ZoneInfo("Europe/Moscow"))
        self.assert_date(self.request(), f"{today.day} {MONTHS[today.month-1]} {today.year}")

    def test_selected_date(self):
        cases = {
            "2027-01-15": "15 Января 2027",
            "2026-12-31": "31 Декабря 2026",
            "2027-01-01": "1 Января 2027",
            "2028-02-29": "29 Февраля 2028",
            "2027-2-1": "1 Февраля 2027",
        }
        for date, expected in cases.items():
            with self.subTest(date=date):
                self.assert_date(self.request(f"date={date}"), expected)

    def test_invalid_date(self):
        for query in ["date=2027-02-29", "date=2027-02-31", "date=abc",
                      "date=2027-01-15%00", "date[]=x", "date="]:
            with self.subTest(query=query):
                with self.assertRaises(HTTPError) as error:
                    self.request(query)
                self.assertEqual(error.exception.code, 400)


if __name__ == "__main__":
    unittest.main()
