# Test-plan runner (report Table 3)

`run_plan.py` drives the running application in a real browser with Playwright and checks the results against
the database. It covers the 50 browser and HTTP cases of Table 3 that the PHP rule tests (`tests/run_tests.php`)
do not cover, including the access-control sweep (TC-ACL-02), 100 wrong passwords (TC-NF-SEC-04) and the
load tests with 2,000 products and 50,000 movements (TC-NF-PERF-01/02).

**It resets the `furniture_inventory` database from `database/schema.sql`. Never run it against real shop data.**

## Windows with XAMPP (one command)

1. Install Python 3 from python.org (tick "Add python.exe to PATH"). Microsoft Edge is used as the browser, so no
   browser download is needed.
2. Start Apache and MySQL in the XAMPP Control Panel.
3. If your XAMPP folder or app address differ, edit the two `set` lines at the top of `tests\plan\run_windows.bat`
   (defaults: `C:\xampp2` and `http://localhost/furniture-inventory-main/public/index.php`).
4. Double-click `tests\plan\run_windows.bat` (or run it from a Command Prompt).

It installs Playwright for Python, runs the screenshot scenario (`tests/browser/scenario.py`) and then the test
plan, and writes `php84-plan-results.zip` in the app folder with `results.json`, `summary.txt`, `perf.json`,
the exported CSV/PDF files and all screenshots. The run takes about 2 to 5 minutes.

## Any system, by hand

    python run_plan.py --base <URL of public/index.php> --mysql <database client> [--db-user root] [--db-pass ...]
                       [--browser msedge|chrome|chromium|<path>] [--php <php executable>] [--out <folder>]
                       [--headed] [--skip-perf]

Linux test environment example:
`python3 tests/plan/run_plan.py --base http://127.0.0.1:8080/index.php --mysql "sudo mariadb"`

Earlier sandbox results (PHP 8.3.6) are kept in `results/` for the record.
