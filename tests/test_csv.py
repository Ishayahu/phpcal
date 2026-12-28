import re
import unittest
from pathlib import Path
from urllib.request import urlopen


class ScheduleTests(unittest.TestCase):
    def get_time(self, block_id, date):
        with urlopen(f"http://127.0.0.1:8000/index.php?lang=ru&date={date}",
                     timeout=15) as response:
            html = response.read().decode("utf-8")
        block = html.split(f"id='{block_id}'", 1)[1]
        match = re.search(r'<div class="leftside-time">\s*([\d:-]+)', block)
        self.assertIsNotNone(match)
        return match.group(1)

    def check_override(self, filename, block_id, override):
        path = Path(filename)
        # Exclusive creation prevents overwriting real schedules.
        with path.open("x", encoding="utf-8"):
            pass
        try:
            path.unlink()
            date = "2027-01-15"
            baseline = self.get_time(block_id, date)
            next_year = self.get_time(block_id, "2028-01-15")
            self.assertNotEqual(baseline, override)
            self.assertNotEqual(next_year, override)
            cases = [
                (f"16,1,2027,{override}\n", baseline),
                (f"15,2,2027,{override}\n", baseline),
                (f"15,1,2028,{override}\n", baseline),
                (f"15,1,2027,{override}\n", override),
                (f"14,1,2027,12:00\n15,1,2027,{override}\n", override),
                (f"15,1,2027,25:99\n15,1,2027,{override}\n", override),
                (f"15,1,2027,{override}\n15,1,2027,12:00\n", override),
            ]
            for content, expected in cases:
                with self.subTest(content=content):
                    path.write_text(content, encoding="utf-8")
                    self.assertEqual(self.get_time(block_id, date), expected)
            self.assertEqual(self.get_time(block_id, "2028-01-15"), next_year)
            if block_id == "maariv":
                # Late Maariv eligibility must use the overridden first Maariv.
                path.write_text("14,1,2027,21:55\n", encoding="utf-8")
                self.assertEqual(self.get_time("maarivlast", "2027-01-14"), "--:--")
                self.assertEqual(self.get_time("maarivlast", date), "--:--")
        finally:
            path.unlink(missing_ok=True)

    def test_mincha(self):
        self.check_override("minha-dated.csv", "minkhaktana", "13:17")

    def test_maariv(self):
        self.check_override("maariv-dated.csv", "maariv", "19:43")


if __name__ == "__main__":
    unittest.main()
