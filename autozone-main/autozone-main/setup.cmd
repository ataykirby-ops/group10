@echo off
setlocal EnableExtensions EnableDelayedExpansion

:: ============================================================
::  Cavite Auto DSS - One-Click Local Development Setup
::  Run this once to fully initialise the project environment.
::  Usage:  setup.cmd
::          setup.cmd --fresh     (drop + recreate DB from scratch)
::          setup.cmd --no-pause  (CI / non-interactive mode)
:: ============================================================

:: -- Parse arguments --
set "FRESH="
set "NO_PAUSE="
:parse_args
if "%~1"=="" goto :after_parse
if /I "%~1"=="--fresh"    ( set "FRESH=1"    & shift & goto :parse_args )
if /I "%~1"=="--no-pause" ( set "NO_PAUSE=1" & shift & goto :parse_args )
shift & goto :parse_args
:after_parse

:: -- Resolve tool paths (XAMPP layout first, then PATH) --
set "ROOT=%~dp0"
set "PHP_EXE="
set "MYSQL_CLI="
set "COMPOSER_CMD="
set "PHP_INI="

if exist "%ROOT%..\..\php\php.exe"         set "PHP_EXE=%ROOT%..\..\php\php.exe"
if not defined PHP_EXE                     set "PHP_EXE=php"
if exist "%ROOT%..\..\php\php.ini"         set "PHP_INI=%ROOT%..\..\php\php.ini"
if exist "%ROOT%..\..\mysql\bin\mysql.exe" set "MYSQL_CLI=%ROOT%..\..\mysql\bin\mysql.exe"
if not defined MYSQL_CLI                   set "MYSQL_CLI=mysql"

:: -- Header --
echo.
echo ============================================================
echo   Cavite Auto DSS -- Project Setup
echo ============================================================
echo   Root :  %ROOT%
echo   PHP  :  %PHP_EXE%
echo   MySQL:  %MYSQL_CLI%
if defined FRESH echo   Mode :  FRESH ^(database will be wiped^)
echo ============================================================
echo.

set "STEP=0"

:: -------------------------------------------------------
:: STEP 1 - Verify prerequisites
:: -------------------------------------------------------
set /a STEP+=1
echo.
echo [ Step %STEP% -- Checking prerequisites ]

:: PHP
"%PHP_EXE%" -r "echo 'ok';" >nul 2>&1
if errorlevel 1 (
    echo.
    echo   ERROR: PHP not found at: %PHP_EXE%
    echo          Install XAMPP, or add php.exe to PATH.
    goto :fail
)
"%PHP_EXE%" -r "echo PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION.'.'.PHP_RELEASE_VERSION;" > "%TEMP%\php_ver.txt" 2>nul
set /p PHP_VER= < "%TEMP%\php_ver.txt"
del "%TEMP%\php_ver.txt" >nul 2>&1
echo   PHP  : OK  (PHP %PHP_VER%)

:: Node
where node >nul 2>&1
if errorlevel 1 (
    echo.
    echo   ERROR: node not found in PATH. Install from nodejs.org
    goto :fail
)
for /f "tokens=*" %%v in ('node --version 2^>nul') do set "NODE_VER=%%v"
echo   Node : OK  (%NODE_VER%)

:: pnpm
where pnpm >nul 2>&1
if errorlevel 1 (
    echo.
    echo   ERROR: pnpm not found. Run:  npm install -g pnpm
    goto :fail
)
for /f "tokens=*" %%v in ('pnpm --version 2^>nul') do set "PNPM_VER=%%v"
echo   pnpm : OK  (%PNPM_VER%)

:: MySQL
"%MYSQL_CLI%" -u root -e "SELECT 1;" >nul 2>&1
if errorlevel 1 (
    echo.
    echo   ERROR: Cannot connect to MySQL via %MYSQL_CLI%
    echo          Make sure XAMPP ^(or another MySQL server^) is running.
    goto :fail
)
echo   MySQL: OK

:: -------------------------------------------------------
:: STEP 2 - Configure XAMPP php.ini (enable required extensions)
:: -------------------------------------------------------
set /a STEP+=1
echo.
echo [ Step %STEP% -- Configuring PHP extensions ]

if not defined PHP_INI (
    echo   php.ini not found at XAMPP default path -- skipping auto-config.
    echo   If composer install fails, manually enable extension=zip in php.ini.
    goto :skip_ini
)

:: Enable extension=zip if currently commented out
findstr /i /r /c:"^extension=zip" "%PHP_INI%" >nul 2>&1
if errorlevel 1 (
    powershell -NoProfile -Command "(Get-Content '%PHP_INI%') -replace '^;extension=zip','extension=zip' | Set-Content '%PHP_INI%'"
    echo   Enabled extension=zip in php.ini
) else (
    echo   extension=zip : already enabled
)

:: Verify zip loaded
"%PHP_EXE%" -r "echo extension_loaded('zip') ? 'yes' : 'no';" > "%TEMP%\zip_check.txt" 2>nul
set /p ZIP_OK= < "%TEMP%\zip_check.txt"
del "%TEMP%\zip_check.txt" >nul 2>&1
if /I "%ZIP_OK%"=="yes" (
    echo   zip extension : OK
) else (
    echo   WARN: zip extension did not load -- Composer will use source downloads ^(slower^).
)

:skip_ini

:: -------------------------------------------------------
:: STEP 3 - Resolve Composer (download if missing)
:: -------------------------------------------------------
set /a STEP+=1
echo.
echo [ Step %STEP% -- Resolving Composer ]

where composer >nul 2>&1
if not errorlevel 1 (
    set "COMPOSER_CMD=composer"
    echo   Composer: global install found
    goto :composer_ready
)

if exist "%ROOT%composer.phar" (
    set "COMPOSER_CMD=%PHP_EXE% "%ROOT%composer.phar""
    echo   Composer: using local composer.phar
    goto :composer_ready
)

echo   Composer not found globally. Downloading composer.phar via PHP...
"%PHP_EXE%" -r "file_put_contents('composer.phar',file_get_contents('https://getcomposer.org/download/latest-stable/composer.phar')) or exit(1);" 2>&1
if errorlevel 1 (
    echo.
    echo   ERROR: Failed to download composer.phar.
    echo          Install Composer manually from https://getcomposer.org
    goto :fail
)
if not exist "%ROOT%composer.phar" (
    echo.
    echo   ERROR: composer.phar download silently failed.
    echo          Install Composer manually from https://getcomposer.org
    goto :fail
)
set "COMPOSER_CMD=%PHP_EXE% "%ROOT%composer.phar""
echo   Composer: downloaded composer.phar OK

:composer_ready

:: -------------------------------------------------------
:: STEP 4 - Ensure .env exists
:: -------------------------------------------------------
set /a STEP+=1
echo.
echo [ Step %STEP% -- Checking .env file ]

if not exist "%ROOT%.env" (
    if exist "%ROOT%.env.example" (
        copy /Y "%ROOT%.env.example" "%ROOT%.env" >nul
        echo   Copied .env.example --^> .env
        echo   IMPORTANT: Review .env and update DB/SMTP credentials.
    ) else (
        echo.
        echo   ERROR: .env not found and no .env.example to copy from.
        goto :fail
    )
) else (
    echo   .env : Found
)

:: -------------------------------------------------------
:: STEP 5 - Install Composer (PHP) dependencies
:: -------------------------------------------------------
set /a STEP+=1
echo.
echo [ Step %STEP% -- Installing PHP dependencies (Composer) ]

pushd "%ROOT%"
%COMPOSER_CMD% install --no-interaction --prefer-dist --optimize-autoloader
set "_ERR=%ERRORLEVEL%"
popd
if not "%_ERR%"=="0" (
    echo.
    echo   ERROR: composer install failed ^(exit code %_ERR%^).
    goto :fail
)
echo   Composer dependencies installed.

:: -------------------------------------------------------
:: STEP 6 - Install Node dependencies (pnpm)
:: -------------------------------------------------------
set /a STEP+=1
echo.
echo [ Step %STEP% -- Installing Node dependencies (pnpm) ]

pushd "%ROOT%"
pnpm install --frozen-lockfile
set "_ERR=%ERRORLEVEL%"
popd
if not "%_ERR%"=="0" (
    echo.
    echo   ERROR: pnpm install failed ^(exit code %_ERR%^).
    goto :fail
)
echo   Node dependencies installed.

:: -------------------------------------------------------
:: STEP 7 - Create database if it does not exist
:: -------------------------------------------------------
set /a STEP+=1
echo.
echo [ Step %STEP% -- Preparing database ]

:: Read DB_NAME from .env (default fallback)
set "DB_NAME=cavite_auto_dss"
for /f "usebackq tokens=1,* delims==" %%A in ("%ROOT%.env") do (
    set "_key=%%A"
    set "_val=%%B"
    if /I "!_key!"=="DB_NAME" set "DB_NAME=!_val!"
)
echo   DB_NAME: %DB_NAME%

"%MYSQL_CLI%" -u root -e "CREATE DATABASE IF NOT EXISTS `%DB_NAME%` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" >nul 2>&1
if errorlevel 1 (
    echo.
    echo   ERROR: Failed to create database '%DB_NAME%'.
    goto :fail
)
echo   Database ready.

:: -------------------------------------------------------
:: STEP 8 - Run migrations + seeders
:: -------------------------------------------------------
set /a STEP+=1
echo.
echo [ Step %STEP% -- Running migrations and seeders ]

if defined FRESH (
    echo   --fresh: dropping all tables and rebuilding...
    "%PHP_EXE%" "%ROOT%migrate.php" fresh --seed
) else (
    "%PHP_EXE%" "%ROOT%migrate.php" up --seed
)
if errorlevel 1 (
    echo.
    echo   ERROR: Migration/seeding failed.
    goto :fail
)
echo   Migrations and seeders applied.

:: -------------------------------------------------------
:: STEP 9 - Build frontend assets (Vite)
:: -------------------------------------------------------
set /a STEP+=1
echo.
echo [ Step %STEP% -- Building frontend assets (Vite) ]

pushd "%ROOT%"
pnpm run build
set "_ERR=%ERRORLEVEL%"
popd
if not "%_ERR%"=="0" (
    echo.
    echo   ERROR: pnpm run build failed ^(exit code %_ERR%^).
    goto :fail
)
echo   Frontend assets built.

:: -------------------------------------------------------
:: DONE
:: -------------------------------------------------------
echo.
echo ============================================================
echo   SETUP COMPLETE -- all %STEP% steps passed.
echo ============================================================
echo.
echo   App URL  :  http://localhost/jc
echo   Dev mode :  pnpm run dev
echo   Migrate  :  run_migrations.cmd up
echo.
if not defined NO_PAUSE pause
exit /b 0

:: -------------------------------------------------------
:: :fail  - print summary and exit the ENTIRE script
:: -------------------------------------------------------
:fail
echo.
echo ============================================================
echo   SETUP FAILED at step %STEP% -- see errors above.
echo ============================================================
echo.
if not defined NO_PAUSE pause
exit /b 1