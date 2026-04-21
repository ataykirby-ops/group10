@echo off
setlocal EnableExtensions EnableDelayedExpansion

set "PROJECT_ROOT=%~dp0"
set "PHP_EXE="
set "MYSQL_DUMP="
set "MYSQL_CLI="
set "ACTION=up"
set "NO_PAUSE="
set "EXTRA_ARGS="
set "DB_NAME=cavite_auto_dss"
set "DB_SNAPSHOT=%PROJECT_ROOT%database\cavite_auto_dss.sql"
set "DB_MIRROR=%PROJECT_ROOT%database\database.sql"

rem ── Parse arguments into ACTION, NO_PAUSE, and EXTRA_ARGS ──
call :parse_args %*
goto :after_parse

:parse_args
:parse_loop
if "%~1"=="" goto :eof
if /I "%~1"=="--no-pause" (
	set "NO_PAUSE=1"
	shift /1
	goto :parse_loop
)
if /I "%~1"=="up"       ( set "ACTION=up"       & shift /1 & goto :parse_loop )
if /I "%~1"=="status"   ( set "ACTION=status"   & shift /1 & goto :parse_loop )
if /I "%~1"=="rollback" ( set "ACTION=rollback"  & shift /1 & goto :parse_loop )
if /I "%~1"=="fresh"    ( set "ACTION=fresh"     & shift /1 & goto :parse_loop )
if /I "%~1"=="import"   ( set "ACTION=import"    & shift /1 & goto :parse_loop )
if /I "%~1"=="dump"     ( set "ACTION=dump"      & shift /1 & goto :parse_loop )
if /I "%~1"=="help"     ( set "ACTION=help"      & shift /1 & goto :parse_loop )
if /I "%~1"=="--help"   ( set "ACTION=help"      & shift /1 & goto :parse_loop )
set "EXTRA_ARGS=!EXTRA_ARGS! %~1"
shift /1
goto :parse_loop

:after_parse
if "%ACTION%"=="help" goto :show_help

rem ── Locate PHP ──
if exist "%PROJECT_ROOT%..\..\php\php.exe" set "PHP_EXE=%PROJECT_ROOT%..\..\php\php.exe"
if not defined PHP_EXE if exist "%PROJECT_ROOT%..\php\php.exe" set "PHP_EXE=%PROJECT_ROOT%..\php\php.exe"
if not defined PHP_EXE set "PHP_EXE=php"

rem ── Locate mysqldump (for dump action) ──
if exist "%PROJECT_ROOT%..\..\mysql\bin\mysqldump.exe" set "MYSQL_DUMP=%PROJECT_ROOT%..\..\mysql\bin\mysqldump.exe"
if not defined MYSQL_DUMP if exist "%PROJECT_ROOT%..\mysql\bin\mysqldump.exe" set "MYSQL_DUMP=%PROJECT_ROOT%..\mysql\bin\mysqldump.exe"
if not defined MYSQL_DUMP set "MYSQL_DUMP=mysqldump"

rem ── Locate mysql CLI (for import action) ──
if exist "%PROJECT_ROOT%..\..\mysql\bin\mysql.exe" set "MYSQL_CLI=%PROJECT_ROOT%..\..\mysql\bin\mysql.exe"
if not defined MYSQL_CLI if exist "%PROJECT_ROOT%..\mysql\bin\mysql.exe" set "MYSQL_CLI=%PROJECT_ROOT%..\mysql\bin\mysql.exe"
if not defined MYSQL_CLI set "MYSQL_CLI=mysql"

rem ── Validate PHP ──
"%PHP_EXE%" -v >nul 2>&1
if errorlevel 1 (
	echo ERROR: PHP not found at %PHP_EXE%
	echo        Install PHP or check your XAMPP installation.
	call :maybe_pause
	exit /b 1
)

rem ── Header ──
echo.
echo ========================================
echo  Migration Runner
echo ========================================
echo  Project:  %PROJECT_ROOT%
echo  PHP:      %PHP_EXE%
echo  Action:   %ACTION%
echo  Database: %DB_NAME%
echo ========================================
echo.

rem ── Dispatch ──
if "%ACTION%"=="dump" goto :run_dump
if "%ACTION%"=="import" goto :run_import

rem ── Run migrate.php ──
set "START_TIME=%TIME%"
"%PHP_EXE%" "%PROJECT_ROOT%migrate.php" %ACTION% %EXTRA_ARGS%
set "EXIT_CODE=%ERRORLEVEL%"
call :show_elapsed

echo.
if "%EXIT_CODE%"=="0" (
	echo SUCCESS: Migration '%ACTION%' completed.
) else (
	echo FAILED: Migration '%ACTION%' exited with code %EXIT_CODE%.
)

call :maybe_pause
exit /b %EXIT_CODE%

rem ── Dump: export live database to canonical snapshot ──
:run_dump
if not defined MYSQL_DUMP (
	echo ERROR: mysqldump not found. Check your XAMPP installation.
	call :maybe_pause
	exit /b 1
)

echo Exporting %DB_NAME% to:
echo   %DB_SNAPSHOT%
echo   %DB_MIRROR%
echo.

set "START_TIME=%TIME%"
"%MYSQL_DUMP%" -u root --result-file="%DB_SNAPSHOT%" %DB_NAME%
set "EXIT_CODE=%ERRORLEVEL%"
if not "%EXIT_CODE%"=="0" (
	echo FAILED: mysqldump exited with code %EXIT_CODE%.
	call :maybe_pause
	exit /b %EXIT_CODE%
)

copy /Y "%DB_SNAPSHOT%" "%DB_MIRROR%" >nul
call :show_elapsed

echo.
echo SUCCESS: Database snapshot updated.
call :maybe_pause
exit /b 0

rem ── Import: load canonical snapshot into database ──
:run_import
if not defined MYSQL_CLI (
	echo ERROR: mysql CLI not found. Check your XAMPP installation.
	call :maybe_pause
	exit /b 1
)

if not exist "%DB_SNAPSHOT%" (
	echo ERROR: Snapshot file not found:
	echo   %DB_SNAPSHOT%
	echo.
	echo Run 'run_migrations.cmd dump' first to create a snapshot.
	call :maybe_pause
	exit /b 1
)

echo Importing %DB_SNAPSHOT%
echo into database: %DB_NAME%
echo.

set "START_TIME=%TIME%"
"%MYSQL_CLI%" -u root -e "CREATE DATABASE IF NOT EXISTS `%DB_NAME%` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci" 2>nul
"%MYSQL_CLI%" -u root "%DB_NAME%" < "%DB_SNAPSHOT%"
set "EXIT_CODE=%ERRORLEVEL%"
call :show_elapsed

echo.
if "%EXIT_CODE%"=="0" (
	echo SUCCESS: Database '%DB_NAME%' imported from snapshot.
) else (
	echo FAILED: mysql import exited with code %EXIT_CODE%.
)

call :maybe_pause
exit /b %EXIT_CODE%

:show_help
echo.
echo Usage:
echo   run_migrations.cmd [--no-pause] [action] [options]
echo.
echo Actions:
echo   up         Apply pending migrations (default)
echo   status     Show migration status
echo   rollback   Roll back migrations
echo   fresh      Drop all tables and re-run all migrations
echo   import     Import database snapshot (fastest full sync)
echo   dump       Export live database to snapshot files
echo   help       Show this help message
echo.
echo Options (passed to migrate.php):
echo   --seed             Run seeder after migrations
echo   --no-repeatable    Skip repeatable migrations
echo   --steps=N          Number of batches to roll back
echo.
echo Options (wrapper):
echo   --no-pause         Skip the pause at the end
echo.
echo Examples:
echo   run_migrations.cmd                   Apply pending migrations
echo   run_migrations.cmd up --seed          Migrate + seed data
echo   run_migrations.cmd status             Show what's pending
echo   run_migrations.cmd rollback --steps=1 Roll back last batch
echo   run_migrations.cmd fresh --seed       Clean rebuild + seed
echo   run_migrations.cmd import             Import snapshot (new PC)
echo   run_migrations.cmd dump               Export snapshot
echo   run_migrations.cmd --no-pause status  No pause at end
echo.
call :maybe_pause
exit /b 0

:show_elapsed
rem ── Calculate wall-clock seconds from START_TIME to current TIME ──
for /F "tokens=1-4 delims=:., " %%a in ("!START_TIME!") do set /a "T1=(%%a*3600)+(%%b*60)+%%c"
for /F "tokens=1-4 delims=:., " %%a in ("!TIME!") do set /a "T2=(%%a*3600)+(%%b*60)+%%c"
set /a "ELAPSED=T2-T1"
if !ELAPSED! lss 0 set /a "ELAPSED+=86400"
echo [%ELAPSED%s elapsed]
goto :eof

:maybe_pause
if defined NO_PAUSE goto :eof
echo.
pause
goto :eof
