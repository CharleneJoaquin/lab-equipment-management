param(
    [switch]$SkipTaskRegistration
)

$ErrorActionPreference = 'Stop'

$backupDir = 'C:\xampp\db-backups'
$mysqlDump = 'C:\xampp\mysql\bin\mysqldump.exe'
$taskName = 'LendsDB Daily Backup'
$scriptPath = (Resolve-Path -LiteralPath $MyInvocation.MyCommand.Path).Path

function Install-DailyBackupTask {
    $identity = [Security.Principal.WindowsIdentity]::GetCurrent()
    $principal = [Security.Principal.WindowsPrincipal]::new($identity)

    if (-not $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
        Write-Warning "Scheduled-task registration requires an elevated PowerShell window. The backup will still run now."
        return
    }

    $action = New-ScheduledTaskAction `
        -Execute 'powershell.exe' `
        -Argument "-NoProfile -NonInteractive -ExecutionPolicy Bypass -File `"$scriptPath`" -SkipTaskRegistration"
    $trigger = New-ScheduledTaskTrigger -Daily -At '2:00AM'
    $taskPrincipal = New-ScheduledTaskPrincipal `
        -UserId 'SYSTEM' `
        -LogonType ServiceAccount `
        -RunLevel Highest
    $settings = New-ScheduledTaskSettingsSet `
        -StartWhenAvailable `
        -MultipleInstances IgnoreNew

    Register-ScheduledTask `
        -TaskName $taskName `
        -Action $action `
        -Trigger $trigger `
        -Principal $taskPrincipal `
        -Settings $settings `
        -Description 'Creates a timestamped daily backup of the lendsDB database.' `
        -Force | Out-Null

    Write-Host "Daily backup scheduled for 2:00 AM via Windows Task Scheduler."
}

if (-not $SkipTaskRegistration) {
    Install-DailyBackupTask
}

New-Item -ItemType Directory -Force -Path $backupDir | Out-Null

if (-not (Test-Path -LiteralPath $mysqlDump -PathType Leaf)) {
    throw "mysqldump was not found at $mysqlDump."
}

$stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$backupFile = Join-Path $backupDir "lendsDB-$stamp.sql"

& $mysqlDump `
    --single-transaction --routines --quick -u root lendsDB `
    "--result-file=$backupFile"

if ($LASTEXITCODE -ne 0) {
    throw "Database backup failed (exit code $LASTEXITCODE)."
}

Write-Host "Database backup created: $backupFile"

# for linux and macOS, you can use cron to schedule the script with the following command:
# mysqldump --single-transaction --routines --quick -u root lendsDB > lendsDB.sql
