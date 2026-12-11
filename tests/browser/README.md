Browser scenario used to take the report screenshots (Python 3 + Playwright, Chrome).
It resets the database with `sudo mariadb < database/schema.sql`, so edit that line (and BASE in lib.py) for your setup.
Run: pip install playwright; python scenario.py  -> PNGs in /tmp/shots, exports in /tmp/exports.
