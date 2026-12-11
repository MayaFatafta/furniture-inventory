@echo off
REM Restore a backup made by backup.bat. Usage: restore.bat ..\backups\furniture_inventory_2027-01-10_1730.sql
REM This REPLACES the current database with the backup.
set XAMPP=C:\xampp
if "%~1"=="" (echo Usage: restore.bat path\to\backup.sql & exit /b 1)
"%XAMPP%\mysql\bin\mysql.exe" -u root < "%~1"
if errorlevel 1 (echo Restore FAILED. & pause & exit /b 1)
echo Restored from %~1
pause
