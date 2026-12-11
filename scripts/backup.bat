@echo off
REM Dated backup of the furniture_inventory database for XAMPP on Windows (NFR7, NFR8, risk DEV9).
REM Run it at the end of each working day. Copy the backups folder to a USB drive or cloud folder each week.
set XAMPP=C:\xampp
set OUT=%~dp0..\backups
if not exist "%OUT%" mkdir "%OUT%"
for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyy-MM-dd_HHmm"') do set STAMP=%%i
"%XAMPP%\mysql\bin\mysqldump.exe" -u root --single-transaction --routines --databases furniture_inventory > "%OUT%\furniture_inventory_%STAMP%.sql"
if errorlevel 1 (echo Backup FAILED. Check that MySQL is running in XAMPP and that XAMPP is in C:\xampp. & pause & exit /b 1)
echo Backup saved to %OUT%\furniture_inventory_%STAMP%.sql
pause
