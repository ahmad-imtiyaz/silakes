<#
.SYNOPSIS
    Membuat paket rilis SILAKES yang siap diunggah ke hosting (docs/hosting.md, Cara B).

.DESCRIPTION
    Isi paket: kode dari commit terakhir (HEAD) + folder vendor (tanpa paket pengembangan)
    + public/build. Cocok untuk hosting tanpa Composer/Node.js atau tanpa terminal.

    Dengan -WithDatabase, skrip juga membuat file SQL berisi data dasar + data demo yang
    siap diimpor lewat phpMyAdmin (untuk hosting tanpa terminal). Butuh MySQL/MariaDB lokal
    (mis. XAMPP) yang sedang berjalan, memakai akun basis data dari file .env lokal.

    Hasil disimpan di folder release/ (tidak ikut ke GitHub).

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts\release.ps1

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts\release.ps1 -WithDatabase -DemoPassword "Sandi-Periksa-2026"
#>
param(
    [switch]$WithDatabase,
    [string]$DemoPassword = '',
    [string]$MysqlBin = 'C:\xampp\mysql\bin'
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

function Write-Step([string]$text) { Write-Host "`n==> $text" -ForegroundColor Magenta }
function Stop-Release([string]$text) { Write-Host "`nGAGAL: $text" -ForegroundColor Red; exit 1 }
function New-AppKey {
    $bytes = New-Object byte[] 32
    [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    return 'base64:' + [Convert]::ToBase64String($bytes)
}

# ---------------------------------------------------------------- pemeriksaan awal
$tar = Join-Path $env:SystemRoot 'System32\tar.exe'
if (-not (Test-Path $tar)) { Stop-Release 'tar.exe bawaan Windows tidak ditemukan (butuh Windows 10/11).' }
foreach ($cmd in 'git', 'php', 'composer') {
    if (-not (Get-Command $cmd -ErrorAction SilentlyContinue)) { Stop-Release "$cmd tidak ditemukan. Pastikan sudah terpasang dan ada di PATH." }
}
if ($WithDatabase) {
    if ($DemoPassword.Length -lt 10 -or $DemoPassword.ToLower() -eq 'password') {
        Stop-Release 'Isi -DemoPassword minimal 10 karakter (bukan "password"). Kata sandi ini dipakai semua akun demo di hosting.'
    }
    foreach ($exe in 'mysql.exe', 'mysqldump.exe') {
        if (-not (Test-Path (Join-Path $MysqlBin $exe))) { Stop-Release "$exe tidak ada di $MysqlBin. Isi -MysqlBin dengan folder bin MySQL/MariaDB." }
    }
    if (-not (Test-Path (Join-Path $root '.env'))) { Stop-Release 'File .env lokal tidak ada (dipakai untuk akun basis data lokal).' }
}
if (git status --porcelain) {
    Write-Warning 'Ada perubahan yang belum di-commit. Paket dibuat dari commit terakhir (HEAD), jadi perubahan itu TIDAK ikut.'
}

$commit = (git rev-parse --short HEAD).Trim()
$stamp = Get-Date -Format 'yyyyMMdd-HHmm'
$out = Join-Path $root 'release'
$stage = Join-Path $out 'silakes'
$zip = Join-Path $out "silakes-$stamp-$commit.zip"
New-Item -ItemType Directory -Force $out | Out-Null

# ---------------------------------------------------------------- kode
Write-Step "Menyalin kode dari commit $commit"
if (Test-Path $stage) { Remove-Item $stage -Recurse -Force }
New-Item -ItemType Directory -Force $stage | Out-Null
$source = Join-Path $out 'source.zip'
git archive --worktree-attributes --format=zip -o $source HEAD
& $tar -xf $source -C $stage
Remove-Item $source
if (-not (Test-Path (Join-Path $stage 'public\build\manifest.json'))) {
    Stop-Release 'public/build belum ada di commit. Jalankan "npm run build", commit, lalu ulangi.'
}

# ---------------------------------------------------------------- vendor
Write-Step 'Memasang paket PHP tanpa paket pengembangan (composer install --no-dev)'
Push-Location $stage
composer install --no-dev --optimize-autoloader --no-interaction --no-progress
$composerExit = $LASTEXITCODE
Pop-Location
if ($composerExit -ne 0) { Stop-Release 'composer install gagal. Baca pesan di atas.' }

# ---------------------------------------------------------------- basis data (opsional)
$sqlFile = $null
if ($WithDatabase) {
    Write-Step 'Membuat file SQL berisi data dasar + data demo'
    $local = @{}
    foreach ($line in Get-Content (Join-Path $root '.env')) {
        if ($line -match '^\s*([A-Z0-9_]+)\s*=\s*(.*)$') { $local[$Matches[1]] = $Matches[2].Trim().Trim('"') }
    }
    $db = 'silakes_release'
    $mysql = Join-Path $MysqlBin 'mysql.exe'
    $mysqldump = Join-Path $MysqlBin 'mysqldump.exe'
    $auth = @("--host=$($local['DB_HOST'])", "--port=$($local['DB_PORT'])", "--user=$($local['DB_USERNAME'])")
    if ($local['DB_PASSWORD']) { $auth += "--password=$($local['DB_PASSWORD'])" }

    & $mysql @auth -e "DROP DATABASE IF EXISTS $db; CREATE DATABASE $db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    if ($LASTEXITCODE -ne 0) { Stop-Release 'Tidak bisa membuat basis data sementara. Pastikan MySQL/MariaDB (XAMPP) sedang berjalan.' }

    $key = New-AppKey
    $vars = [ordered]@{
        APP_ENV = 'local'; APP_DEBUG = 'false'; APP_KEY = $key; LOG_CHANNEL = 'single'
        DB_CONNECTION = $local['DB_CONNECTION']; DB_HOST = $local['DB_HOST']; DB_PORT = $local['DB_PORT']
        DB_DATABASE = $db; DB_USERNAME = $local['DB_USERNAME']; DB_PASSWORD = $local['DB_PASSWORD']
        CACHE_STORE = 'database'; SESSION_DRIVER = 'database'; QUEUE_CONNECTION = 'sync'; MAIL_MAILER = 'log'
        SILAKES_DEMO = 'true'; DEMO_PASSWORD = $DemoPassword
    }
    foreach ($name in $vars.Keys) { if ($vars[$name]) { Set-Item "env:$name" $vars[$name] } }

    Push-Location $stage
    php artisan migrate --force --seed --no-interaction
    $seedExit = $LASTEXITCODE
    if ($seedExit -eq 0) { php artisan db:seed --class='Database\Seeders\DemoReadySeeder' --force --no-interaction; $seedExit = $LASTEXITCODE }
    if ($seedExit -eq 0) { php artisan cache:clear --no-interaction | Out-Null }
    Pop-Location
    foreach ($name in $vars.Keys) { Remove-Item "env:$name" -ErrorAction SilentlyContinue }
    if ($seedExit -ne 0) { Stop-Release 'Pengisian data gagal. Baca pesan di atas.' }

    $sqlFile = Join-Path $out "silakes-database-$stamp.sql"
    & $mysqldump @auth --single-transaction --skip-comments --no-tablespaces --skip-add-locks --default-character-set=utf8mb4 "--result-file=$sqlFile" $db
    if ($LASTEXITCODE -ne 0) { Stop-Release 'mysqldump gagal.' }
    & $mysql @auth -e "DROP DATABASE IF EXISTS $db;"

    # Rapikan agar bisa diimpor di MySQL maupun MariaDB versi mana pun
    $utf8 = New-Object System.Text.UTF8Encoding $false
    $lines = [System.IO.File]::ReadAllLines($sqlFile, $utf8) | Where-Object { $_ -notmatch '^/\*M!999999' }
    $text = ($lines -join "`n") -replace 'utf8mb4_uca1400_ai_ci', 'utf8mb4_unicode_ci'
    $header = "-- SILAKES: data dasar + data demo (DATA SIMULASI - BUKAN DATA PASIEN NYATA)`n-- Dibuat $stamp dari commit $commit. Impor ke basis data kosong lewat phpMyAdmin.`n"
    [System.IO.File]::WriteAllText($sqlFile, $header + $text + "`n", $utf8)
}

# ---------------------------------------------------------------- zip
Write-Step 'Membuat berkas zip'
Get-ChildItem (Join-Path $stage 'storage\logs') -Filter *.log -ErrorAction SilentlyContinue | Remove-Item -Force
if (Test-Path $zip) { Remove-Item $zip -Force }
$entries = Get-ChildItem $stage -Force | ForEach-Object { $_.Name }
& $tar -a -cf $zip -C $stage @entries
if ($LASTEXITCODE -ne 0) { Stop-Release 'Gagal membuat zip.' }
Remove-Item $stage -Recurse -Force

$sizeMb = [math]::Round((Get-Item $zip).Length / 1MB, 1)
Write-Host "`nSELESAI" -ForegroundColor Green
Write-Host "  Paket  : $zip ($sizeMb MB)"
if ($sqlFile) { Write-Host "  SQL    : $sqlFile" }
Write-Host "  APP_KEY: $(New-AppKey)"
Write-Host '           (tempel ke .env di hosting bila tidak bisa menjalankan php artisan key:generate)'
Write-Host "`nLangkah berikutnya: ikuti docs/hosting.md bagian Cara B."
