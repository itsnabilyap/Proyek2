# Ekspor database laptop untuk di-import di phpMyAdmin InfinityFree.
# Jalankan dari folder project:  powershell -ExecutionPolicy Bypass -File deploy\infinityfree\ekspor-db.ps1
$ErrorActionPreference = 'Stop'
$src = (Resolve-Path "$PSScriptRoot\..\..").Path
$vars = @{}
Get-Content "$src\.env" | Where-Object { $_ -match '^(DB_[A-Z]+)=(.*)$' } | ForEach-Object { $vars[$Matches[1]] = $Matches[2].Trim('"') }

$dump = Get-Command mysqldump -ErrorAction SilentlyContinue | Select-Object -ExpandProperty Source
if (-not $dump) {
    # Laragon di D:\ atau C:\
    $dump = Get-ChildItem 'D:\laragon\bin\mysql\*\bin\mysqldump.exe', 'C:\laragon\bin\mysql\*\bin\mysqldump.exe' -ErrorAction SilentlyContinue |
        Sort-Object FullName -Descending | Select-Object -First 1 -ExpandProperty FullName
}
if (-not $dump) { throw 'mysqldump tidak ditemukan. Laragon ada di D:\laragon atau C:\laragon?' }
Write-Host "Pakai: $dump"

$name = Split-Path $src -Leaf
$out = Join-Path (Split-Path $src -Parent) "$name-export.sql"
$dumpArgs = @("--user=$($vars.DB_USERNAME)", "--host=$($vars.DB_HOST)", "--port=$($vars.DB_PORT)",
              '--default-character-set=utf8mb4', '--no-tablespaces', '--skip-lock-tables',
              '--single-transaction', '--skip-tz-utc', "--result-file=$out", $vars.DB_DATABASE)
if ($vars.DB_PASSWORD) { $dumpArgs = @("--password=$($vars.DB_PASSWORD)") + $dumpArgs }

& $dump @dumpArgs
if ($LASTEXITCODE) { throw 'mysqldump gagal' }

$sql = [System.IO.File]::ReadAllText($out) -replace 'utf8mb4_0900_ai_ci', 'utf8mb4_unicode_ci'
[System.IO.File]::WriteAllText($out, $sql)
$zip = [System.IO.Path]::ChangeExtension($out, '.zip')
Compress-Archive $out $zip -Force
Write-Host "Selesai: $zip"
