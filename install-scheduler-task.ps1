$ErrorActionPreference = 'Stop'

$taskName = 'MonitoringKebakaran-Scheduler'
$taskPath = 'C:\xampp\htdocs\monitoring-kebakaran\run-laravel-scheduler.ps1'
$powerShellExe = 'C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe'

$task = Get-ScheduledTask -TaskName $taskName -ErrorAction SilentlyContinue
if ($task) {
    Unregister-ScheduledTask -TaskName $taskName -Confirm:$false | Out-Null
}

$action = New-ScheduledTaskAction -Execute $powerShellExe -Argument "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File `"$taskPath`""
$trigger = New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(1)
$trigger.Repetition = New-ScheduledTaskRepetition -Interval (New-TimeSpan -Minutes 1)

Register-ScheduledTask -TaskName $taskName -Action $action -Trigger $trigger -Force | Out-Null

Write-Host "Task created: $taskName"
Get-ScheduledTask -TaskName $taskName | Select-Object TaskName, State
Get-ScheduledTask -TaskName $taskName | Select-Object -ExpandProperty Actions | Format-List Execute, Arguments
Get-ScheduledTask -TaskName $taskName | Select-Object -ExpandProperty Triggers | Format-List Enabled, StartBoundary, Repetition
