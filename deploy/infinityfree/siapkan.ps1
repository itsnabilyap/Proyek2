# Siapkan folder siap-upload untuk InfinityFree.
# Jalankan dari folder project:  powershell -ExecutionPolicy Bypass -File deploy\infinityfree\siapkan.ps1
$ErrorActionPreference = 'Stop'
$src = (Resolve-Path "$PSScriptRoot\..\..").Path
$name = Split-Path $src -Leaf
$dst = Join-Path (Split-Path $src -Parent) "$name-infinityfree"
Write-Host "Sumber : $src"; Write-Host "Hasil  : $dst"

if (Test-Path $dst) { Remove-Item $dst -Recurse -Force }

Set-Location $src
Write-Host "`n[1/6] npm run build"
npm.cmd run build
if ($LASTEXITCODE) { throw 'npm run build gagal' }

Write-Host "`n[2/6] Salin kode (tanpa git: langsung dari folder ini)"
# Yang TIDAK ikut: node_modules, vendor (dipasang ulang versi production), tests, deploy, .git, .env laptop, log
robocopy $src $dst /E /NFL /NDL /NJH /NJS /NP `
    /XD node_modules vendor tests deploy .git .idea .vscode .fleet `
    /XF .env .env.backup .env.production *.log hot | Out-Null
if ($LASTEXITCODE -ge 8) { throw 'Salin file gagal (robocopy)' }
# Bersihkan cache & sesi bawaan laptop
foreach ($d in 'storage\framework\views', 'storage\framework\sessions', 'storage\framework\cache\data') {
    Get-ChildItem "$dst\$d" -File -Recurse -ErrorAction SilentlyContinue | Where-Object { $_.Name -ne '.gitignore' } | Remove-Item -Force
}

Write-Host "`n[3/6] Foto produk, custom, logo toko (dari laptop, walau belum di-commit)"
foreach ($f in 'produk', 'custom', 'toko', 'pengeluaran') {
    if (Test-Path "$src\public\images\$f") {
        New-Item "$dst\public\images\$f" -ItemType Directory -Force | Out-Null
        Copy-Item "$src\public\images\$f\*" "$dst\public\images\$f" -Recurse -Force
    }
}

Write-Host "`n[4/6] composer install --no-dev"
Set-Location $dst
composer install --no-dev --no-interaction --no-progress --optimize-autoloader
if ($LASTEXITCODE) { throw 'composer install gagal' }

Write-Host "`n[5/6] .htaccess dan .env"
Copy-Item "$src\deploy\infinityfree\.htaccess" "$dst\.htaccess" -Force
$isiEnv = Get-Content "$src\deploy\infinityfree\env.infinityfree"
$envLaptop = Get-Content "$src\.env"
# Salin APP_KEY, Midtrans, Kirimi, Geoapify dari .env laptop (isi yang kosong saja)
foreach ($k in 'APP_KEY','MIDTRANS_SERVER_KEY','MIDTRANS_CLIENT_KEY','MIDTRANS_IS_PRODUCTION','KIRIMI_USER_CODE','KIRIMI_SECRET','KIRIMI_DEVICE_ID','GEOAPIFY_KEY','GEOAPIFY_PETA_KEY','TOKO_LAT','TOKO_LNG','MAIL_USERNAME','MAIL_PASSWORD','MAIL_FROM_ADDRESS') {
    $baris = $envLaptop | Where-Object { $_ -like "$k=*" } | Select-Object -First 1
    if ($baris) {
        if ($isiEnv -match "^$k=") { $isiEnv = $isiEnv -replace "^$k=.*$", $baris.Replace('$', '$$') }   # $$ = tanda $ asli
        else { $isiEnv += $baris }   # env.infinityfree versi lama belum punya barisnya
    }
}
[System.IO.File]::WriteAllLines("$dst\.env", $isiEnv)   # tanpa BOM

Write-Host "`n[6/6] Bersihkan"
foreach ($b in 'tests','deploy','node_modules','phpunit.xml','package.json','package-lock.json','vite.config.js','.editorconfig','.gitattributes','.gitignore','.npmrc','.env.example','README.md','AGENTS.md','CLAUDE.md') {
    Remove-Item (Join-Path $dst $b) -Recurse -Force -ErrorAction SilentlyContinue
}
Get-ChildItem "$dst\bootstrap\cache" -Filter *.php | Where-Object { $_.Name -notin 'packages.php','services.php' } | Remove-Item -Force
Get-ChildItem "$dst\storage\logs" -Filter *.log -ErrorAction SilentlyContinue | Remove-Item -Force
Get-ChildItem "$dst\storage\framework\views" -Filter *.php -ErrorAction SilentlyContinue | Remove-Item -Force

$besar = Get-ChildItem $dst -Recurse -Filter *.php | Where-Object { $_.Length -gt 1MB }
if ($besar) { Write-Warning 'File PHP > 1 MB (ditolak InfinityFree):'; $besar | ForEach-Object { Write-Warning "  $($_.FullName)" } }
$jumlah = (Get-ChildItem $dst -Recurse -File -Force).Count
Write-Host "`nSelesai. $jumlah file siap upload dari: $dst"
Write-Host "JANGAN LUPA: buka $dst\.env, isi APP_URL dan DB_* dari panel InfinityFree."
Set-Location $src
