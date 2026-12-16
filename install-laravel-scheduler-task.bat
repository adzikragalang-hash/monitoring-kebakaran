@echo off
chcp 65001 >nul
setlocal enabledelayedexpansion

set "APP_DIR=C:\xampp\htdocs\monitoring-kebakaran"
set "TASK_NAME=MonitoringKebakaran-Scheduler"
set "TASK_NAME_FIRMS=MonitoringKebakaran-FIRMS"
set "POWERSHELL_EXE=%SystemRoot%\System32\WindowsPowerShell\v1.0\powershell.exe"
set "TASK_SCRIPT=%APP_DIR%\run-laravel-scheduler.ps1"

rem Hapus semua task yang kemungkinan duplikat / lama
schtasks /Delete /TN "%TASK_NAME%" /F 2>nul
schtasks /Delete /TN "%TASK_NAME_FIRMS%" /F 2>nul

rem Hapus task lain yang mirip nama monitoring kebakaran jika ada
for /f "skip=3 delims=," %%A in ('schtasks /Query /FO CSV /NH 2^>nul ^| findstr /I "MonitoringKebakaran"') do (
    schtasks /Delete /TN "%%~A" /F 2>nul
)

rem Buat TASK tunggal yang berjalan tanpa jendela terlihat
schtasks /Create /TN "%TASK_NAME%" ^
    /TR "\"%POWERSHELL_EXE%\" -NoLogo -NonInteractive -WindowStyle Hidden -ExecutionPolicy Bypass -File \"%TASK_SCRIPT%\"" ^
    /SC MINUTE /MO 1 ^
    /RU "SYSTEM" /RL HIGHEST ^
    /F

if not errorlevel 1 (
    powershell.exe -NoProfile -ExecutionPolicy Bypass -Command "$settings = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable -MultipleInstances IgnoreNew; Set-ScheduledTask -TaskName '%TASK_NAME%' -Settings $settings | Out-Null"
    if errorlevel 1 (
        echo Gagal mengatur task agar berjalan saat memakai baterai.
        exit /b 1
    )

    echo.
    echo Task berhasil dibuat: %TASK_NAME%
    echo Jadwal: setiap 1 menit
    echo Run as: SYSTEM
    echo Tetap berjalan saat memakai baterai dan setelah jadwal terlewat.
    echo Target: %POWERSHELL_EXE% ^-WindowStyle Hidden -ExecutionPolicy Bypass -File %TASK_SCRIPT%
    echo.
    echo Menampilkan hasil validasi task:
    echo.
    schtasks /Query /TN "%TASK_NAME%" /V
    echo.
    echo Daftar task MonitoringKebakaran saat ini:
    schtasks /Query /FO LIST | findstr /I "MonitoringKebakaran"
    echo.
) else (
    echo Gagal membuat task scheduler.
    exit /b 1
)

exit /b 0
