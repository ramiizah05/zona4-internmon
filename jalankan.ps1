# Menjalankan Zona4 Internmon di laptop ini: MySQL, antrean, penjadwal, dan server web.
#   .\jalankan.ps1            jalankan
#   .\jalankan.ps1 -Wifi      jalankan, dan bisa dibuka dari HP atau laptop lain di Wi-Fi yang sama
#   .\jalankan.ps1 -Reset     kembalikan database ke data contoh (menghapus isi yang sekarang)
param([switch]$Reset, [switch]$Wifi, [int]$Port = 8000)
$ErrorActionPreference = 'Stop'
$backend = Join-Path $PSScriptRoot 'backend'
$php = "$env:USERPROFILE\scoop\apps\php84\current\php.exe"
$mysql = "$env:USERPROFILE\scoop\apps\mysql-lts\current"
$env:PHP_INI_SCAN_DIR = [Environment]::GetEnvironmentVariable('PHP_INI_SCAN_DIR', 'User')
$env:Path = "$env:USERPROFILE\scoop\shims;$env:Path"

function Test-Port($nomor) { [bool](Get-NetTCPConnection -State Listen -LocalPort $nomor -ErrorAction SilentlyContinue) }

function Invoke-Artisan {
    & $php artisan @args
    if ($LASTEXITCODE -ne 0) { throw "Perintah 'artisan $args' gagal." }
}

# Alamat laptop ini di jaringan: yang punya gateway, ditambah hotspot Windows (selalu 192.168.137.1).
function Get-AlamatJaringan {
    $gateway = @(Get-NetRoute -DestinationPrefix '0.0.0.0/0' -ErrorAction SilentlyContinue).InterfaceIndex
    Get-NetIPAddress -AddressFamily IPv4 -AddressState Preferred -ErrorAction SilentlyContinue |
        Where-Object { ($gateway -contains $_.InterfaceIndex -and $_.IPAddress -notlike '169.254.*') -or $_.IPAddress -eq '192.168.137.1' } |
        Select-Object -ExpandProperty IPAddress -Unique
}

# Izin firewall cukup dibuat sekali, dan hanya untuk perangkat di jaringan yang sama.
function Confirm-IzinFirewall($nomor) {
    $nama = "Zona4 Internmon $nomor"
    if (Get-NetFirewallRule -Name $nama -ErrorAction SilentlyContinue) { return $true }
    Write-Host 'Windows akan meminta izin untuk membuka firewall. Pilih Yes.'
    $perintah = "New-NetFirewallRule -Name '$nama' -DisplayName '$nama' -Direction Inbound -Action Allow -Protocol TCP -LocalPort $nomor -RemoteAddress LocalSubnet"
    try { Start-Process powershell -Verb RunAs -Wait -WindowStyle Hidden -ArgumentList '-NoProfile', '-Command', "`"$perintah`"" } catch { return $false }
    [bool](Get-NetFirewallRule -Name $nama -ErrorAction SilentlyContinue)
}

if (Test-Port $Port) {
    Write-Host "Port $Port sudah dipakai. Aplikasi mungkin sudah berjalan: http://localhost:$Port"
    if ($Wifi) { Write-Host 'Tutup dulu jendela aplikasi yang sedang berjalan, lalu jalankan lagi mode Wi-Fi.' }
    exit 1
}

$alamat = @()
if ($Wifi) {
    $alamat = @(Get-AlamatJaringan)
    if (-not $alamat) { Write-Host 'Laptop ini belum tersambung ke Wi-Fi. Sambungkan dulu, lalu coba lagi.'; exit 1 }
    if (-not (Confirm-IzinFirewall $Port)) { Write-Host 'Izin firewall belum diberikan, jadi perangkat lain tidak bisa membuka aplikasi. Jalankan lagi dan pilih Yes.'; exit 1 }
    $sertifikat = Join-Path $backend 'storage\app\https'
    & $php (Join-Path $PSScriptRoot 'alat\sertifikat.php') $sertifikat @alamat
    if ($LASTEXITCODE -ne 0) { throw 'Sertifikat HTTPS gagal dibuat.' }
    # Login hanya diterima dari alamat di daftar ini. Variabel ini mengalahkan isi .env.
    $lokal = "localhost:$Port", "127.0.0.1:$Port", 'localhost:5173', '127.0.0.1:5173'
    $env:SANCTUM_STATEFUL_DOMAINS = ($lokal + ($alamat | ForEach-Object { "${_}:$Port" })) -join ','
}

if (-not (Test-Port 3306)) {
    Write-Host 'Menyalakan MySQL...'
    Start-Process "$mysql\bin\mysqld.exe" -ArgumentList "--defaults-file=`"$mysql\my.ini`"" -WindowStyle Hidden
    for ($i = 0; $i -lt 60 -and -not (Test-Port 3306); $i++) { Start-Sleep -Milliseconds 500 }
    if (-not (Test-Port 3306)) { throw "MySQL tidak mau menyala. Lihat berkas .err di $env:USERPROFILE\scoop\persist\mysql-lts\data" }
}

if (-not (Test-Path "$backend\public\spa\index.html")) {
    Write-Host 'Membangun tampilan...'
    Push-Location (Join-Path $PSScriptRoot 'frontend')
    npm run build
    Pop-Location
}

Set-Location $backend
if ($Reset) {
    if ((Read-Host 'Semua data di database akan dihapus. Ketik YA untuk melanjutkan') -cne 'YA') { exit 1 }
    Invoke-Artisan migrate:fresh --seed --force
} else {
    Invoke-Artisan migrate --force
    Invoke-Artisan db:seed --force
}
Invoke-Artisan pengingat:harian

# Berbagi jendela yang sama, jadi ikut berhenti saat jendela ditutup.
$latar = @(
    Start-Process $php -ArgumentList 'artisan', 'queue:work', '--sleep=3', '--tries=1' -WorkingDirectory $backend -NoNewWindow -PassThru
    Start-Process $php -ArgumentList 'artisan', 'schedule:work' -WorkingDirectory $backend -NoNewWindow -PassThru
    # Server PHP hanya melayani laptop ini; perangkat lain masuk lewat pintu HTTPS di port yang sama.
    if ($Wifi) { Start-Process node -ArgumentList (@("`"$PSScriptRoot\alat\https.mjs`"", "`"$sertifikat`"", $Port) + $alamat) -NoNewWindow -PassThru }
)
try {
    Write-Host ''
    Write-Host "Zona4 Internmon: http://localhost:$Port   (tekan Ctrl+C untuk berhenti)" -ForegroundColor Green
    if ($Wifi) {
        foreach ($ip in $alamat) { Write-Host "Dari HP di Wi-Fi yang sama: https://${ip}:$Port" -ForegroundColor Green }
        Write-Host 'HP akan memperingatkan soal sertifikat. Pilih Lanjutan, lalu lanjutkan. Semua orang di Wi-Fi ini bisa membuka aplikasi.' -ForegroundColor Yellow
    }
    Write-Host ''
    & $php artisan serve --host=127.0.0.1 --port=$Port --no-reload
} finally {
    $latar | Where-Object { $_ -and -not $_.HasExited } | Stop-Process -Force -ErrorAction SilentlyContinue
}
