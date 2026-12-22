Browser scenario used to take the report's application screenshots (Python 3 + Playwright).
It resets the database from database/schema.sql. It takes the same options as tests/plan/run_plan.py
(see tests/plan/README.md), for example:
  py tests\browser\scenario.py --base http://localhost/furniture-inventory-main/public/index.php --mysql C:\xampp2\mysql\bin\mysql.exe
PNGs go to <out>/shots and exports to <out>/exports (default tests/browser/output).
On Windows, tests\plan\run_windows.bat runs this scenario and the test plan together.
