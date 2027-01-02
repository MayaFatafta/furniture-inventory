# Furniture Inventory and Stock Management System

A PHP / MariaDB web application built from the Software Design Document.
## What it does

| Role | Can do |
|---|---|
| Stock Clerk | Receive and issue stock, see own movements, submit physical counts, request corrections to own entries and write-offs of damaged or lost stock, follow decisions |
| Store Manager | Maintain products and categories, review counts and adjustment requests (approve, reject; outdated items become *Requires recount* or *Stale*), three reports with filtered CSV and PDF export, inventory audit |
| Administrator | User accounts with one fixed role, activate/deactivate, clear a sign-in lock, business name, report time zone, review-age and idle sign-out settings, account/settings/sign-in audit with lock alerts on the dashboard |

Both the Manager and Clerk dashboards show the low-stock popup (FR23).

User guide for Stock Clerks (one-page quick reference with a glossary): [docs/clerk-user-guide.md](docs/clerk-user-guide.md).

## Install in XAMPP (Windows)

1. Install XAMPP 8.4 (Apache, MariaDB, PHP 8.4) and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy this whole folder to `C:\xampp\htdocs\furniture-inventory`.
3. Create the database: open <http://localhost/phpmyadmin>, choose **Import**, pick `database/schema.sql` and click **Import**.
   (Or from a command prompt: `C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\furniture-inventory\database\schema.sql`)
4. **Give the database `root` account a password.** A fresh XAMPP install has `root` with *no password*, so anyone
   who can reach the computer can read or change all stock data. In phpMyAdmin open **User accounts**, click
   **Edit privileges** for `root` / `localhost`, then **Change password**. (Or from a command prompt:
   `C:\xampp\mysql\bin\mysqladmin.exe -u root password "YourNewPassword"`.) Then:
   * put the same password in `config/config.php` (`'db_pass' => getenv('FIS_DB_PASS') !== false ? getenv('FIS_DB_PASS') : 'YourNewPassword',`);
   * in `C:\xampp\phpMyAdmin\config.inc.php` set `$cfg['Servers'][$i]['auth_type'] = 'cookie';` so phpMyAdmin asks for it;
   * for `scripts\backup.bat` and `scripts\restore.bat`, run `set FIS_DB_PASS=YourNewPassword` first, or add
     `FIS_DB_PASS` as a Windows user environment variable so scheduled backups keep working.
5. Open <http://localhost/furniture-inventory/public/>.

`schema.sql` **drops and recreates** the `furniture_inventory` database. Only run it on a new install or when you want to reset to the example data.

### Updating an existing installation (13 Dec 2026: sign-in lock and idle sign-out)

If you already have a `furniture_inventory` database with data you want to keep, do **not** re-import `schema.sql`.
Take a backup (`scripts\backup.bat`), then run the migration once:

```
C:\xampp2\mysql\bin\mysql.exe -u root furniture_inventory < database\migrations\2026-12-13_def02_def03_signin_lock_idle_timeout.sql
```

It adds two columns to `users` (`failed_sign_ins`, `sign_in_locked_until`) and the setting `idle_timeout_minutes` (30).
It is safe to run more than once. A new install from `schema.sql` already has both.
If you forget, the application adds the two `users` columns itself at the first sign-in attempt (the XAMPP `root` account is allowed to); if the database account may not change tables, the sign-in page asks you to run the script.

### Example accounts (change these passwords after the first sign-in)

| Role | Email | Password |
|---|---|---|
| Administrator | leila@furnitureco.example | Admin123! |
| Store Manager | rana@furnitureco.example (also karim@) | Manager123! |
| Stock Clerk | samir@furnitureco.example (also huda@, tariq@) | Clerk123! |
| Stock Clerk (inactive) | omar@furnitureco.example | Clerk123! |

## PHP versions

PHP 8.2 receives security fixes only until 31 December 2026 (<https://www.php.net/supported-versions.php>), so the shop computer should use XAMPP with **PHP 8.4** (security support until 31 December 2028).

| Version | Status |
|---|---|
| PHP 8.3.6 + MariaDB 10.11 (development sandbox) | 30 rule tests and 9 HTTP tests pass (re-run 12 Dec 2026 after the 8.4 changes) |
| PHP 8.2.12 + MariaDB 10.4.32 (XAMPP, Windows) | 30 rule tests pass; served by Apache (12 Dec 2026) |
| PHP 8.4.28 + MariaDB 10.11.19 (XAMPP, Windows) | 39/39 tests and the browser test plan passed on 12 Dec 2026, before the DEF-02/DEF-03 changes. |
| PHP 8.3.6 + MariaDB 10.11.14 (sandbox), 13 Dec 2026 | After DEF-02/DEF-03: 49/49 tests and 50/50 browser test-plan cases pass. |
| PHP 8.4.28 (XAMPP, Windows), 20 Dec 2026 | Re-run after DEF-02/DEF-03/DEF-04: 49 tests, 49 passed, 0 failed; browser test plan 50/50 passed. |
| PHP 8.3.6 + MariaDB 10.11.14 (sandbox), 21 Dec 2026 | After DEF-06/DEF-07: 52 tests, 52 passed, 0 failed; browser test plan 50/50; export browser checks 3/3. |
| PHP 8.4.28 + MariaDB 10.11.19 (isolated XAMPP, Windows), 1 Jan 2027, Amman time | **60/60 PHP tests**, **50/50 browser plan cases** and **3/3 export checks** passed. |

The latest results above come from an assistant-run audit of [build 028d94b](https://github.com/MayaFatafta/furniture-inventory/commit/028d94be36ed00c479c1b78e78e1c884ce6ab84d). The suites overlap, so their totals are reported separately.

**Access control (TC-ACL-02).** The audit requested each of 24 protected pages as the Stock Clerk, Store Manager and Administrator. All **72 requests** returned the expected response (HTTP 200 for permitted access or 403 for denied access).

**Earlier runs.** [CHECKS.txt](CHECKS.txt) records 55 passing PHP tests. Five additional tests in the audit covered migration, a password change for each of the three roles and a forced change after an administrator reset. [last_plan_run.txt](tests/plan/results/last_plan_run.txt) records an earlier access check of 22 pages across three roles (66 requests).

Changes made for PHP 8.4: the CSV export writes its own RFC 4180 lines instead of relying on `fputcsv()`'s default escape character (deprecated in 8.4), and the test helper's nullable parameter is declared as `?array`.

## Sign-in protection and idle sign-out (DEF-02, DEF-03)

* **Wrong passwords (DEF-02).** The first 4 wrong passwords in a row are only refused. The 5th locks the account for
  1 minute, and each further wrong password after a lock ends doubles it (2, 4, 8, then at most 15 minutes).
  While locked, sign-in is refused without checking the password and the lock is not extended. A correct sign-in
  resets the counter. Locks always expire, so the only Administrator can never be locked out permanently, and an
  Administrator can clear a lock early on **Administration → User accounts**. Every lock writes a
  *Sign-in lock alert* to the admin audit and shows a red security alert on the Administrator dashboard for 7 days.
* **Idle sign-out (DEF-03).** Each request records the time of the user's last activity in the session. If the gap is
  longer than the **idle sign-out** setting (Administration → Settings, 5 to 480 minutes, default 30), the session
  is ended on the server, the sign-out is audited, and the sign-in page says
  *"You were signed out because there was no activity for 30 minutes."*

## Report exports (DEF-06, DEF-07)

* **Exports use the filters on screen (DEF-06).** *Download CSV* and *Save as PDF* are buttons of the filter form, so
  they always send the filters currently shown, even ones not yet applied with *Generate report*. Before the fix
  they were links built from the last generated filters, so a changed but not generated filter was ignored.
* **Spreadsheet formula injection (DEF-07).** A CSV cell that starts with `=`, `+`, `-`, `@`, a tab, a carriage
  return, a line feed or the full-width `＝ ＋ － ＠` (the OWASP *CSV Injection* list) is written with a leading
  apostrophe, so Excel, LibreOffice and Google Sheets show it as text. Plain numbers such as `-3` and `+4` (stock
  changes) stay numbers. Every cell is wrapped in double quotes, so a comma or semicolon in a product name can never
  start a new cell. This also covers the title, filter and business-name lines. Before the fix only `=` and `@`
  were handled.

## Project structure (MVC without a framework)

```
public/index.php        front controller: route table, role check, CSRF check (Request Handling)
public/assets/          app.css (same style as the SDD prototype), app.js (menu toggle only)
app/core/               Database (PDO + transactions), Auth (sessions, roles), Audit, Settings, View, helpers
app/models/             ProductModel, StockService, CountService, RequestService, ReportService, UserModel
app/controllers/        one controller per area; they call models and render views
app/views/              PHP templates per role (manager/, clerk/, admin/, shared/)
lib/SimplePdf.php       PDF export
database/schema.sql     10 tables, keys, CHECK constraints, seed data
database/migrations/    changes for an existing database (keep data)
tests/run_tests.php     automated rule and HTTP tests
tests/plan/             browser test plan (report Table 3), see tests/plan/README.md
tests/browser/          screenshot scenario and export_checks.py (DEF-06/DEF-07 browser checks)
docs/clerk-user-guide.md  quick reference for Stock Clerks
scripts/                backup and restore
```

## Running the tests

The tests **reload schema.sql**, so never run them against the shop's live database.

```
C:\xampp\php\php.exe tests\run_tests.php
C:\xampp\php\php.exe tests\run_tests.php http://localhost/furniture-inventory/public/index.php
```

The first command runs **41 business-rule tests** against the test database.
The second runs those same 41 tests plus **19 HTTP tests**, for **60 tests in total**.
The HTTP tests cover role permissions, sessions, CSRF protection, exports, concurrent changes,
sign-in locks, idle sign-out, overdue reviews and password changes.
The idle sign-out test rewinds the session's last-activity time in PHP's session folder; if it cannot reach
that folder it waits 65 seconds instead. The HTTP tests need the PHP `curl` extension,
which XAMPP enables by default.

Browser checks for the exports (resets the database too; same options as the test plan):

```
py tests\browser\export_checks.py --base http://localhost/furniture-inventory/public/index.php --mysql C:\xampp\mysql\bin\mysql.exe
```

## Backups (NFR7, NFR8, risk DEV9)

* Run `scripts\backup.bat` at the end of each working day. It writes a dated `.sql` file to `backups\`. It finds XAMPP in `C:\xampp2` or `C:\xampp`; for another folder run `set XAMPP=D:\xampp` first. Use `scripts\backup.bat nopause` in Task Scheduler.
* Once a week copy the `backups` folder to a USB drive or cloud folder kept away from this computer.
* To restore: `scripts\restore.bat backups\furniture_inventory_YYYY-MM-DD_HHMM.sql` (this replaces the current data).
* Try a restore at least once at handover so the Administrator knows it works.

## Notes and limits

* All timestamps are stored in UTC; the report time zone only changes how they are displayed (FR6).
* All roles can use **Change password** to replace their own password. Enter the current password and the new password twice. Other sessions expire on their next request.
* For recovery (FR2), an Administrator verifies the user's identity and sets a temporary password in User accounts. Give it to the user privately. The next sign-in only allows replacing it or signing out. No email reset is needed. New accounts keep the original initial-password workflow.
* Existing installations automatically add two columns to users at sign-in. If the app cannot alter tables, run database/migrations/part2_passwords.sql once on a pre-upgrade database. Never import schema.sql to upgrade. Sign in again after updating.
* The scheduled summary (FR24) and the dedicated phone count screen (FR30) are not built. The normal screens are responsive and work on a phone.
* Requires MariaDB 10.4+ or MySQL 8.0.16+ (CHECK constraints are enforced from those versions).
