# Furniture Inventory and Stock Management System

A PHP / MariaDB web application built from the Software Design Document (SDD v1.4). It runs on PHP 8.2 or later; the production target is **PHP 8.4** (see *PHP versions* below).
It runs locally in XAMPP with no extra libraries: the PDF export uses a small built-in writer (`lib/SimplePdf.php`).

## What it does

| Role | Can do |
|---|---|
| Stock Clerk | Receive and issue stock, see own movements, submit physical counts, request corrections to own entries and write-offs of damaged or lost stock, follow decisions |
| Store Manager | Maintain products and categories, review counts and adjustment requests (approve, reject; outdated items become *Requires recount* or *Stale*), three reports with filtered CSV and PDF export, inventory audit |
| Administrator | User accounts with one fixed role, activate/deactivate, business name, report time zone and review-age setting, account/settings/sign-in audit |

Both the Manager and Clerk dashboards show the low-stock popup (FR23).

## Install in XAMPP (Windows)

1. Install XAMPP 8.4 (Apache, MariaDB, PHP 8.4) and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy this whole folder to `C:\xampp\htdocs\furniture-inventory`.
3. Create the database: open <http://localhost/phpmyadmin>, choose **Import**, pick `database/schema.sql` and click **Import**.
   (Or from a command prompt: `C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\furniture-inventory\database\schema.sql`)
4. Open <http://localhost/furniture-inventory/public/>.
5. If your MariaDB root user has a password, edit `config/config.php`.

`schema.sql` **drops and recreates** the `furniture_inventory` database. Only run it on a new install or when you want to reset to the example data.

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
| PHP 8.4 (XAMPP, Windows) | Code checked with PHPCompatibility for 8.2 to 8.4 and the two 8.4 deprecations fixed. **Not yet run on PHP 8.4**: run both test commands below in XAMPP 8.4 on a test database before using it for real data. |

Changes made for PHP 8.4: CSV export passes the `$escape` argument to `fputcsv()` explicitly (empty, so quoting follows RFC 4180), and the test helper's nullable parameter is declared as `?array`.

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
tests/run_tests.php     automated rule tests
scripts/                backup and restore
```

## Running the tests

The tests **reload schema.sql**, so never run them against the shop's live database.

```
C:\xampp\php\php.exe tests\run_tests.php
C:\xampp\php\php.exe tests\run_tests.php http://localhost/furniture-inventory/public/index.php
```

The first form checks the business rules directly (30 tests). The second also checks roles, sessions,
CSRF, exports and two concurrency cases over HTTP (9 more tests). The HTTP tests need the PHP `curl` extension,
which XAMPP enables by default.

## Backups (NFR7, NFR8, risk DEV9)

* Run `scripts\backup.bat` at the end of each working day. It writes a dated `.sql` file to `backups\`. It finds XAMPP in `C:\xampp2` or `C:\xampp`; for another folder run `set XAMPP=D:\xampp` first. Use `scripts\backup.bat nopause` in Task Scheduler.
* Once a week copy the `backups` folder to a USB drive or cloud folder kept away from this computer.
* To restore: `scripts\restore.bat backups\furniture_inventory_YYYY-MM-DD_HHMM.sql` (this replaces the current data).
* Try a restore at least once at handover so the Administrator knows it works.

## Notes and limits

* All timestamps are stored in UTC; the report time zone only changes how they are displayed (FR6).
* Password recovery (FR2, Should have) is done by the Administrator resetting the password. There is no email reset.
* The scheduled summary (FR24) and the dedicated phone count screen (FR30) are not built. The normal screens are responsive and work on a phone.
* Requires MariaDB 10.4+ or MySQL 8.0.16+ (CHECK constraints are enforced from those versions).
