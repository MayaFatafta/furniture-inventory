@echo off
REM Restore a backup made by backup.bat. Usage: restore.bat ..\backups\furniture_inventory_2027-01-10_1730.sql
REM This REPLACES the current database with the backup.
REM XAMPP folder: set XAMPP before running, otherwise C:\xampp2 and then C:\xampp are tried.
setlocal
if "%~1"=="" (echo Usage: restore.bat path\to\backup.sql & exit /b 1)
if not exist "%~1" (echo Restore FAILED: file not found: %~1 & pause & exit /b 1)
if not defined XAMPP if exist "C:\xampp2\mysql\bin" set XAMPP=C:\xampp2
if not defined XAMPP set XAMPP=C:\xampp
set CLIENT=%XAMPP%\mysql\bin\mysql.exe
if not exist "%CLIENT%" set CLIENT=%XAMPP%\mysql\bin\mariadb.exe
if not exist "%CLIENT%" (echo Restore FAILED: no mysql.exe in %XAMPP%\mysql\bin. Set XAMPP to your XAMPP folder. & pause & exit /b 1)
"%CLIENT%" -u root < "%~1"
if errorlevel 1 (echo Restore FAILED. & pause & exit /b 1)
echo Restored from %~1
pause
