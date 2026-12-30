import re
import unittest
from pathlib import Path
from urllib.request import urlopen


class ScheduleTests(unittest.TestCase):
    def get_time(self, block_id, date, theme='modern'):
        with urlopen(f"http://127.0.0.1:8000/index.php?lang=ru&date={date}&theme={theme}",
                     timeout=15) as response:
            html = response.read().decode("utf-8")
        match = re.search(r'<tr\b[^>]*\sid="' + re.escape(block_id) + r'"[^>]*>(.*?)</tr>', html, re.S)
        if match is None:
            return "--:--"
        time = re.search(r'<time datetime="(\d{2}:\d{2})">', match.group(1))
        self.assertIsNotNone(time)
        return time.group(1)

    def check_override(self, filename, block_id, override):
        path = Path(filename)
        # Preserve the checked-in deployment schedule during isolated CI tests.
        backup = path.with_suffix(".csv.test-backup")
        if backup.exists():
            raise RuntimeError("Unexpected schedule backup")
        if path.exists():
            path.rename(backup)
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
            if block_id == "maarivFirst":
                # CSV suppresses nearby minyanim in either direction, not distant ones.
                path.write_text("14,1,2027,21:55\n", encoding="utf-8")
                self.assertEqual(self.get_time("maarivLast", "2027-01-14"), "--:--")
                self.assertEqual(self.get_time("maarivMiddle", "2027-01-14"), "20:00")
                for override_time, expected_middle in [("19:43", "20:00"), ("19:50", "20:00"), ("19:51", "--:--"), ("20:09", "--:--"), ("20:10", "20:00")]:
                    with self.subTest(override_time=override_time):
                        path.write_text(f"14,1,2027,{override_time}\n", encoding="utf-8")
                        self.assertEqual(self.get_time("maarivFirst", "2027-01-14"), override_time)
                        self.assertEqual(self.get_time("maarivMiddle", "2027-01-14"), expected_middle)
                self.assertEqual(self.get_time("maarivLast", date), "--:--")
        finally:
            path.unlink(missing_ok=True)
            if backup.exists():
                backup.rename(path)

    def test_ini_changes(self):
        path = Path("config/minyanim.ini")
        original = path.read_bytes()
        date = "2027-01-14"
        themes = ("modern", "classic", "accessible")
        try:
            config = original.decode("utf-8")
            self.assertIn("workdays,friday.shacharit1 = 07:30", config)
            config = config.replace("workdays,friday.shacharit1 = 07:30", "workdays,friday.shacharit1 = 07:40")
            config = config.replace("workdays,friday.shacharit2 = 08:30", "")
            config = config.replace("[shacharit]", "[shacharit]\nworkdays.extraMorning = 08:45")
            config += "\nworkdays.extraEvening = 21:00\n"
            path.write_text(config, encoding="utf-8")
            for theme in themes:
                with self.subTest(theme=theme):
                    self.assertEqual(self.get_time("shacharit1", date, theme), "07:40")
                    self.assertEqual(self.get_time("shacharit2", date, theme), "--:--")
                    self.assertEqual(self.get_time("extraMorning", date, theme), "08:45")
                    self.assertEqual(self.get_time("extraEvening", date, theme), "21:00")
                    self.assertEqual(self.get_time("extraMorning", "2027-01-16", theme), "--:--")
                    self.assertEqual(self.get_time("extraEvening", "2027-01-16", theme), "--:--")
            config = config.replace("workdays.extraEvening = 21:00", "workdays.extraEvening = 21:30")
            path.write_text(config, encoding="utf-8")
            for theme in themes:
                self.assertEqual(self.get_time("extraEvening", date, theme), "21:30")
        finally:
            path.write_bytes(original)
        for theme in themes:
            self.assertEqual(self.get_time("shacharit1", date, theme), "07:30")
            self.assertEqual(self.get_time("shacharit2", date, theme), "08:30")
            self.assertEqual(self.get_time("extraEvening", date, theme), "--:--")

    def test_mincha(self):
        self.check_override("minha-dated.csv", "minchaKetana", "13:17")

    def test_maariv(self):
        self.check_override("maariv-dated.csv", "maarivFirst", "19:43")


if __name__ == "__main__":
    unittest.main()
