$ErrorActionPreference = 'Stop'

$APP_DIR = 'C:\xampp\htdocs\monitoring-kebakaran'
$PHP_EXE = 'C:\xampp\php\php.exe'
$LOG_FILE = Join-Path $APP_DIR 'storage\logs\schedule-run.log'

if (-not (Test-Path (Join-Path $APP_DIR 'storage\logs'))) {
    New-Item -ItemType Directory -Path (Join-Path $APP_DIR 'storage\logs') -Force | Out-Null
}

$timestamp = Get-Date -Format 'yyyy-MM-dd HH:mm:ss'
$exitCode = 1
$locationPushed = $false

try {
    $logLine = "[$timestamp] schedule:run start"
    Add-Content -Path $LOG_FILE -Value $logLine

    Push-Location $APP_DIR
    $locationPushed = $true
    & $PHP_EXE artisan schedule:run *>> $LOG_FILE
    $exitCode = $LASTEXITCODE

    $finishedAt = Get-Date -Format 'yyyy-MM-dd HH:mm:ss'
    $logEnd = "[$finishedAt] schedule:run end, exit_code=$exitCode"
    Add-Content -Path $LOG_FILE -Value $logEnd
}
catch {
    $finishedAt = Get-Date -Format 'yyyy-MM-dd HH:mm:ss'
    Add-Content -Path $LOG_FILE -Value "[$finishedAt] schedule:run failed: $($_.Exception.Message)"
}
finally {
    if ($locationPushed) {
        Pop-Location
    }
}

exit $exitCode
