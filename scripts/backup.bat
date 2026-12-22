@echo off
REM Dated backup of the furniture_inventory database for XAMPP on Windows (NFR7, NFR8, risk DEV9).
REM Run it at the end of each working day. Copy the backups folder to a USB drive or cloud folder each week.
REM XAMPP folder: set XAMPP before running (for example  set XAMPP=D:\xampp ), otherwise
REM C:\xampp2 and then C:\xampp are tried. Add  nopause  as the first argument for scheduled runs.
setlocal
if not defined XAMPP if exist "C:\xampp2\mysql\bin" set XAMPP=C:\xampp2
if not defined XAMPP set XAMPP=C:\xampp
set DUMP=%XAMPP%\mysql\bin\mysqldump.exe
if not exist "%DUMP%" set DUMP=%XAMPP%\mysql\bin\mariadb-dump.exe
if not exist "%DUMP%" (echo Backup FAILED: no mysqldump.exe in %XAMPP%\mysql\bin. Set XAMPP to your XAMPP folder. & goto :end_fail)
REM Database password: if root has a password (recommended, see README), run  set FIS_DB_PASS=yourpassword  first,
REM or add FIS_DB_PASS as a Windows user environment variable for scheduled runs. MariaDB reads it as MYSQL_PWD.
if defined FIS_DB_PASS set "MYSQL_PWD=%FIS_DB_PASS%"
set OUT=%~dp0..\backups
if not exist "%OUT%" mkdir "%OUT%"
for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyy-MM-dd_HHmm"') do set STAMP=%%i
"%DUMP%" -u root --single-transaction --routines --databases furniture_inventory > "%OUT%\furniture_inventory_%STAMP%.sql"
if errorlevel 1 (echo Backup FAILED. Check that MySQL is running in XAMPP ^(%XAMPP%^). & goto :end_fail)
echo Backup saved to %OUT%\furniture_inventory_%STAMP%.sql
if /i not "%~1"=="nopause" pause
exit /b 0
:end_fail
if /i not "%~1"=="nopause" pause
exit /b 1
