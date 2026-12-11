Test-plan runner for report Table 3 (Python 3 + Playwright, Chrome). It RESETS the database from database/schema.sql
(with `sudo mariadb`), so edit reset()/sql() and BASE in ../browser/lib.py for your setup.
Run: python3 tests/plan/run_plan.py  -> results in /tmp/plan (copied here under results/), screenshots in docs/test-evidence/.
The performance cases add 2,000 products and 50,000 movements, then reload the clean schema.
