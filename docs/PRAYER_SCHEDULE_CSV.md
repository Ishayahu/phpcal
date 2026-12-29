# Dated prayer schedules

The website (`index.php`) reads `minha-dated.csv` and `maariv-dated.csv` from its directory. Export four columns from Excel: day, month, year, time (comma-separated, e.g. `15,1,2027,13:17`). Use 24-hour time. No header is required. Invalid rows are skipped; the first valid matching row wins. Missing files or dates use calculated times. Overrides apply before display, timers and dependent calculations.

Keep legacy `minha.csv` and `maariv.csv` unchanged for synagogue boards. Prepare the dated files separately before deployment; real schedules are not stored in this repository.
