@echo off
chcp 65001 >nul
setlocal enabledelayedexpansion

set "APP_DIR=C:\xampp\htdocs\monitoring-kebakaran"
set "LOG_FILE=%APP_DIR%\storage\logs\firms-scheduler.log"

if not exist "%APP_DIR%\storage\logs" mkdir "%APP_DIR%\storage\logs"

del /f /q "%LOG_FILE%" 2>nul

(
    echo [%date% %time%] WINDOWS SCHEDULER TRIGGER: fetch start
    cd /d "%APP_DIR%"
    "C:\xampp\php\php.exe" artisan firms:fetch --days=1
    set "EXIT_CODE=!ERRORLEVEL!"
    echo [%date% %time%] WINDOWS SCHEDULER TRIGGER: fetch end, exit_code=!EXIT_CODE!
    if "!EXIT_CODE!"=="0" (
        echo [%date% %time%] WINDOWS SCHEDULER TRIGGER: fetch success
    ) else (
        echo [%date% %time%] WINDOWS SCHEDULER TRIGGER: fetch fail
    )
) >> "%LOG_FILE%" 2>&1

exit /b 0
