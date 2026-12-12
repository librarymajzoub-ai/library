param(
    [string]$ProjectRoot = "",
    [string]$XamppRoot = "C:\xampp",
    [string]$OutputPath = ""
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

if (-not $ProjectRoot) {
    $ProjectRoot = Split-Path -Parent $PSScriptRoot
}

$ProjectRoot = (Resolve-Path -LiteralPath $ProjectRoot).Path

function Write-Info($message) {
    Write-Host "[info] $message" -ForegroundColor Cyan
}

function Require-File($path) {
    if (-not (Test-Path -LiteralPath $path)) {
        throw "Required file not found: $path"
    }
}

function Get-EnvValue {
    param(
        [string]$Path,
        [string]$Key,
        [string]$DefaultValue = ""
    )

    $line = Select-String -LiteralPath $Path -Pattern ("^" + [Regex]::Escape($Key) + "=") | Select-Object -First 1
    if (-not $line) {
        return $DefaultValue
    }

    return ($line.Line -replace ("^" + [Regex]::Escape($Key) + "="), "")
}

function Ensure-Directory($path) {
    if (-not (Test-Path -LiteralPath $path)) {
        New-Item -ItemType Directory -Path $path | Out-Null
    }
}

$envPath = Join-Path $ProjectRoot ".env"
$mysqldumpExe = Join-Path $XamppRoot "mysql\bin\mysqldump.exe"

Require-File $envPath
Require-File $mysqldumpExe

if (-not $OutputPath) {
    $OutputPath = Join-Path $ProjectRoot "storage\backups\library-full.sql"
}

Ensure-Directory (Split-Path -Parent $OutputPath)

$dbConnection = Get-EnvValue -Path $envPath -Key "DB_CONNECTION" -DefaultValue "mysql"
if ($dbConnection -ne "mysql") {
    throw "Database export currently supports only DB_CONNECTION=mysql."
}

$dbHost = Get-EnvValue -Path $envPath -Key "DB_HOST" -DefaultValue "127.0.0.1"
$dbPort = Get-EnvValue -Path $envPath -Key "DB_PORT" -DefaultValue "3306"
$dbName = Get-EnvValue -Path $envPath -Key "DB_DATABASE" -DefaultValue "library"
$dbUsername = Get-EnvValue -Path $envPath -Key "DB_USERNAME" -DefaultValue "root"
$dbPassword = Get-EnvValue -Path $envPath -Key "DB_PASSWORD" -DefaultValue ""

$arguments = @(
    "--protocol=TCP",
    "--host=$dbHost",
    "--port=$dbPort",
    "--user=$dbUsername",
    "--default-character-set=utf8mb4",
    "--single-transaction",
    "--routines",
    "--triggers",
    "--add-drop-table",
    "--result-file=$OutputPath",
    $dbName
)

if ($dbPassword) {
    $arguments += "--password=$dbPassword"
}

Write-Info "Exporting MySQL database '$dbName' to $OutputPath"
& $mysqldumpExe @arguments | Out-Host

Write-Host ""
Write-Host "Database export complete." -ForegroundColor Green
Write-Host "Backup file => $OutputPath"
