# Start local PHP dev server against the restored MariaDB instance (port 3307, DB anrf_restored).
# Never modifies or overwrites C:\xampp\mysql\data.

$ErrorActionPreference = 'Stop'
$repoRoot = Split-Path -Parent $PSScriptRoot
Set-Location $repoRoot

$phpExe = 'C:\xampp\php\php.exe'
$mysqldExe = 'C:\xampp\mysql\bin\mysqld.exe'
$freshIni = 'C:\xampp\mysql\data_fresh\my.ini'

if (-not (Test-Path $phpExe)) {
    throw "PHP binary not found at $phpExe"
}
if (-not (Test-Path $freshIni)) {
    throw "Fresh MariaDB config not found at $freshIni. Initialize C:\xampp\mysql\data_fresh first."
}

# Start isolated MariaDB on port 3307 if not already listening
$listening3307 = Get-NetTCPConnection -LocalPort 3307 -State Listen -ErrorAction SilentlyContinue
if (-not $listening3307) {
    Write-Host "Starting isolated MariaDB (data_fresh) on port 3307..."
    Start-Process -FilePath $mysqldExe -ArgumentList "--defaults-file=$freshIni", "--port=3307", "--standalone" -WindowStyle Hidden
    Start-Sleep -Seconds 2
}

$env:DB_PORT = '3307'
$env:DB_NAME = 'anrf_restored'

Write-Host "Serving $repoRoot at http://localhost:8000 (DB_PORT=$env:DB_PORT, DB_NAME=$env:DB_NAME)"
& $phpExe -S localhost:8000 -t $repoRoot
