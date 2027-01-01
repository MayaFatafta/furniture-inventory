# Marker setup

Use a clean XAMPP installation on a disposable Windows test machine. The reviewed environment used PHP 8.4.28, MariaDB 10.11.19, Apache, Microsoft Edge and Python Playwright 1.66.1 for browser tests. The browser test launcher needs Python and Edge. They are not required for ordinary use.

1. Extract the single furniture-inventory folder into XAMPP's htdocs folder. Keep the hidden .htaccess file. Apache must support mod_alias and allow the project's RedirectMatch and authorisation directives in .htaccess. The normal local XAMPP configuration was checked for these settings.
2. Start Apache and MySQL. Check config/config.php and the README. Use a separate local test database instance. No live credentials are supplied.
3. On the empty test instance only, import database/schema.sql through phpMyAdmin. It drops and recreates furniture_inventory and includes sample logins. Do not import it on an existing shop database. Fresh installs already include the migrations.
4. Visit http://localhost/furniture-inventory/public/index.php and use the example accounts in README.md. Check one account per role. Close each session before switching roles.
5. Never use the reset scripts on a database you need to keep. The Windows launcher expects the folder immediately beneath htdocs on the default local port. For non-default ports or credentials use the explicit test options documented by the scripts. Avoid pointing the browser and database client at different installations.

## Revision notes

Based on archive 028d94b. No PHP, JavaScript, CSS or database schema changes. This package updates the screenshot scenario so that it verifies the duplicate-correction refusal before opening a second form. The Windows test launcher derives its folder from the installation and asks before resetting a test database. The source ERD now includes both password columns shown in SDD Figure 89. The launcher was inspected statically. Tests were invoked directly on a separate Apache/MariaDB instance. Earlier generated logs, sample exports and nested test archives were omitted. Separate fresh audit evidence is available. These changes are local to this package.
