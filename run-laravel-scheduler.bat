@echo off
chcp 65001 >nul
setlocal enabledelayedexpansion

set "APP_DIR=C:\xampp\htdocs\monitoring-kebakaran"
set "PHP_EXE=C:\xampp\php\php.exe"
set "LOG_FILE=%APP_DIR%\storage\logs\schedule-run.log"
set "FIRMS_LOG_FILE=%APP_DIR%\storage\logs\firms-fetch.log"

if not exist "%APP_DIR%\storage\logs" mkdir "%APP_DIR%\storage\logs"

(
    echo [%date% %time%] schedule:run start
    cd /d "%APP_DIR%"
    "%PHP_EXE%" artisan schedule:run
    set "EXIT_CODE=!ERRORLEVEL!"
    echo [%date% %time%] schedule:run end, exit_code=!EXIT_CODE!
) >> "%LOG_FILE%" 2>&1

rem Catat bila task Laravel memutuskan menjalankan firms:fetch
(
    echo [%date% %time%] checking scheduled tasks via schedule:run
    echo [%date% %time%] scheduler will trigger firms:fetch only if current time matches configured schedule
) >> "%FIRMS_LOG_FILE%" 2>&1

exit /b 0
