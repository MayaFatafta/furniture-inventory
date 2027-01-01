@echo off
rem Runs the browser test plan (SDD section 9.1) and the screenshot scenario against XAMPP on Windows.
rem WARNING: both scripts reset the furniture_inventory database from database\schema.sql.
setlocal
cd /d "%~dp0\..\.." || exit /b 1
for %%I in ("%CD%") do set "APP_NAME=%%~nxI"
for %%I in ("%CD%\..\..") do set "XAMPP=%%~fI"
set "BASE=http://localhost/%APP_NAME%/public/index.php"
if not exist "%XAMPP%\php\php.exe" goto :fail
echo WARNING: The tests reset furniture_inventory. Use a disposable test database only.
echo Target "%BASE%" with XAMPP "%XAMPP%"
choice /c YN /m "Continue with disposable data"
if errorlevel 2 exit /b 1
set MYSQL=%XAMPP%\mysql\bin\mysql.exe
if not exist "%MYSQL%" set MYSQL=%XAMPP%\mysql\bin\mariadb.exe
set PY=py
where py >nul 2>nul || set PY=python

echo Installing or updating Playwright for Python (first run only takes a minute)...
%PY% -m pip install --quiet playwright==1.66.1 || goto :fail

if exist tests\plan\output (echo Rename the previous output folder before testing. & goto :fail)
echo.
echo [1/2] Screenshot scenario (SDD section 8.6)...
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
