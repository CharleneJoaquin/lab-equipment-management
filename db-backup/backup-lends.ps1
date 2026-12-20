$backupDir = 'C:\xampp\db-backups'
New-Item -ItemType Directory -Force -Path $backupDir | Out-Null

$stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
& 'C:\xampp\mysql\bin\mysqldump.exe' `
  --single-transaction --routines --quick -u root lendsDB `
  "--result-file=$backupDir\lendsDB-$stamp.sql"

if ($LASTEXITCODE -ne 0) {
    throw "Database backup failed (exit code $LASTEXITCODE)."
}

# use windows task scheduler to run this script daily with the following command:
# powershell.exe -ExecutionPolicy Bypass -File "C:\xampp\db-backup\backup-lends.ps1"