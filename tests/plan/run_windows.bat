@echo off
rem Runs the browser test plan (Table 3) and the screenshot scenario against XAMPP on Windows.
rem WARNING: both scripts reset the furniture_inventory database from database\schema.sql.
rem Change the two lines below if your XAMPP folder or app address is different.
setlocal
set XAMPP=C:\xampp2
set BASE=http://localhost/furniture-inventory-main/public/index.php

cd /d "%~dp0\..\.."
set MYSQL=%XAMPP%\mysql\bin\mysql.exe
if not exist "%MYSQL%" set MYSQL=%XAMPP%\mysql\bin\mariadb.exe
set PY=py
where py >nul 2>nul || set PY=python

echo Installing or updating Playwright for Python (first run only takes a minute)...
%PY% -m pip install --quiet --upgrade playwright || goto :fail

if exist tests\plan\output rmdir /s /q tests\plan\output
echo.
echo [1/2] Screenshot scenario (report section 9.2)...
%PY% tests\browser\scenario.py --base "%BASE%" --mysql "%MYSQL%" --php "%XAMPP%\php\php.exe" --out tests\plan\output\scenario || goto :fail
echo.
echo [2/2] Test plan, 50 cases including the 2,000 product / 50,000 movement load test...
%PY% tests\plan\run_plan.py --base "%BASE%" --mysql "%MYSQL%" --php "%XAMPP%\php\php.exe" --out tests\plan\output\plan || goto :fail

set ZIP=%CD%\php84-plan-results.zip
powershell -NoProfile -Command "Compress-Archive -Force -Path 'tests\plan\output\scenario','tests\plan\output\plan' -DestinationPath '%ZIP%'"
echo.
echo Done. Send this one file: %ZIP%
pause
exit /b 0

:fail
echo.
echo Something failed. Send a screenshot of this window.
pause
exit /b 1
