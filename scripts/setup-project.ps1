param(
    [string]$ProjectRoot = "",
    [string]$XamppRoot = "C:\xampp",
    [string]$XamppWingetId = "ApacheFriends.Xampp.8.2",
    [switch]$InstallXamppIfMissing = $true,
    [switch]$ImportBackupIfPresent = $true,
    [string]$BackupPath = "",
    [switch]$RunMigrationsIfNoBackup = $true,
    [switch]$SeedIfNoBackup,
    [switch]$RestartApache = $true,
    [switch]$StartArtisanServe,
    [switch]$UseHttps = $true,
    [switch]$GenerateCertificate = $true,
    [switch]$OpenBrowser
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

function Write-WarnMessage($message) {
    Write-Host "[warn] $message" -ForegroundColor Yellow
}

function Write-ErrorMessage($message) {
    Write-Host "[error] $message" -ForegroundColor Red
}

function Require-File($path) {
    if (-not (Test-Path -LiteralPath $path)) {
        throw "Required file not found: $path"
    }
}

function Ensure-Directory($path) {
    if (-not (Test-Path -LiteralPath $path)) {
        New-Item -ItemType Directory -Path $path | Out-Null
    }
}

function Get-EnvValue {
    param(
        [string]$Path,
        [string]$Key,
        [string]$DefaultValue = ""
    )

    if (-not (Test-Path -LiteralPath $Path)) {
        return $DefaultValue
    }

    $line = Select-String -LiteralPath $Path -Pattern ("^" + [Regex]::Escape($Key) + "=") | Select-Object -First 1
    if (-not $line) {
        return $DefaultValue
    }

    return ($line.Line -replace ("^" + [Regex]::Escape($Key) + "="), "")
}

function Set-EnvValue {
    param(
        [string]$Path,
        [string]$Key,
        [string]$Value
    )

    $content = Get-Content -LiteralPath $Path -Raw
    $escapedKey = [Regex]::Escape($Key)

    if ($content -match "(?m)^$escapedKey=") {
        $updated = [Regex]::Replace($content, "(?m)^$escapedKey=.*$", "$Key=$Value")
    } else {
        $trimmed = $content.TrimEnd("`r", "`n")
        $updated = $trimmed + "`r`n$Key=$Value`r`n"
    }

    if ($updated -ne $content) {
        Set-Content -LiteralPath $Path -Value $updated -Encoding UTF8
        Write-Info "Updated $Key in .env"
    }
}

function Get-ComposerCommand {
    $candidates = @(
        "composer",
        "composer.bat",
        "C:\ProgramData\ComposerSetup\bin\composer.bat"
    )

    foreach ($candidate in $candidates) {
        try {
            $command = Get-Command $candidate -ErrorAction Stop
            return $command.Source
        } catch {
        }
    }

    return $null
}

function Ensure-XamppInstalled {
    param(
        [string]$Root,
        [string]$WingetId,
        [bool]$AllowInstall
    )

    $phpPath = Join-Path $Root "php\php.exe"
    if (Test-Path -LiteralPath $phpPath) {
        Write-Info "XAMPP already detected at $Root"
        return
    }

    if (-not $AllowInstall) {
        throw "XAMPP was not found at $Root and automatic installation is disabled."
    }

    $winget = Get-Command winget -ErrorAction SilentlyContinue
    if (-not $winget) {
        throw "XAMPP is missing and winget is not available on this PC."
    }

    Write-Info "Installing XAMPP using winget package $WingetId"
    & $winget.Source install -e --id $WingetId --accept-source-agreements --accept-package-agreements --disable-interactivity

    if (-not (Test-Path -LiteralPath $phpPath)) {
        throw "XAMPP installation finished but $phpPath was not found."
    }
}

function Start-XamppMySql {
    param([string]$Root)

    $mysqlStart = Join-Path $Root "mysql_start.bat"
    $mysqld = Join-Path $Root "mysql\bin\mysqld.exe"

    if (Get-Process mysqld -ErrorAction SilentlyContinue) {
        Write-Info "MySQL already running"
        return
    }

    Write-Info "Starting MySQL"

    if (Test-Path -LiteralPath $mysqlStart) {
        Start-Process -FilePath $mysqlStart -WindowStyle Minimized | Out-Null
        return
    }

    if (Test-Path -LiteralPath $mysqld) {
        Start-Process -FilePath $mysqld -ArgumentList "--standalone" -WindowStyle Minimized | Out-Null
        return
    }

    throw "Could not locate a MySQL startup command in $Root"
}

function Wait-ForMySql {
    param(
        [string]$MySqlExe,
        [string]$Host,
        [string]$Port,
        [string]$Username,
        [string]$Password
    )

    for ($attempt = 0; $attempt -lt 30; $attempt++) {
        try {
            $arguments = @("--protocol=TCP", "--host=$Host", "--port=$Port", "--user=$Username", "--execute=SELECT 1;")
            if ($Password) {
                $arguments += "--password=$Password"
            }

            & $MySqlExe @arguments | Out-Null
            return
        } catch {
            Start-Sleep -Seconds 2
        }
    }

    throw "MySQL did not become ready in time."
}

function Invoke-MySql {
    param(
        [string]$MySqlExe,
        [string]$Host,
        [string]$Port,
        [string]$Username,
        [string]$Password,
        [string]$Sql,
        [string]$Database = ""
    )

    $arguments = @("--protocol=TCP", "--host=$Host", "--port=$Port", "--user=$Username", "--default-character-set=utf8mb4")
    if ($Password) {
        $arguments += "--password=$Password"
    }
    if ($Database) {
        $arguments += $Database
    }
    $arguments += "--execute=$Sql"

    & $MySqlExe @arguments | Out-Host
}

function Ensure-LaravelDependencies {
    param(
        [string]$Root,
        [string]$PhpExe
    )

    $autoload = Join-Path $Root "vendor\autoload.php"
    if (Test-Path -LiteralPath $autoload) {
        Write-Info "Composer dependencies already present"
        return
    }

    $composer = Get-ComposerCommand
    if (-not $composer) {
        throw "vendor is missing and Composer was not found on this PC."
    }

    Write-Info "Installing Composer dependencies"
    Push-Location $Root
    try {
        if ($composer -like "*.bat") {
            & $composer install --no-interaction --prefer-dist | Out-Host
        } else {
            & $PhpExe $composer install --no-interaction --prefer-dist | Out-Host
        }
    } finally {
        Pop-Location
    }
}

function Ensure-EnvironmentFile {
    param([string]$Root)

    $envPath = Join-Path $Root ".env"
    $examplePath = Join-Path $Root ".env.example"

    if (Test-Path -LiteralPath $envPath) {
        Write-Info ".env already exists"
        return $envPath
    }

    Require-File $examplePath
    Copy-Item -LiteralPath $examplePath -Destination $envPath
    Write-Info "Created .env from .env.example"
    return $envPath
}

function Ensure-AppKey {
    param(
        [string]$Root,
        [string]$PhpExe,
        [string]$EnvPath
    )

    $appKey = Get-EnvValue -Path $EnvPath -Key "APP_KEY"
    if ($appKey) {
        Write-Info "APP_KEY already set"
        return
    }

    Write-Info "Generating Laravel app key"
    Push-Location $Root
    try {
        & $PhpExe artisan key:generate --force | Out-Host
    } finally {
        Pop-Location
    }
}

function Ensure-StorageLink {
    param(
        [string]$Root,
        [string]$PhpExe
    )

    $publicStorage = Join-Path $Root "public\storage"
    if (Test-Path -LiteralPath $publicStorage) {
        Write-Info "public/storage already exists"
        return
    }

    Write-Info "Creating Laravel storage link"
    Push-Location $Root
    try {
        & $PhpExe artisan storage:link | Out-Host
    } finally {
        Pop-Location
    }
}

function Run-ArtisanCommand {
    param(
        [string]$Root,
        [string]$PhpExe,
        [string[]]$Arguments
    )

    Push-Location $Root
    try {
        & $PhpExe artisan @Arguments | Out-Host
    } finally {
        Pop-Location
    }
}

$envPath = Ensure-EnvironmentFile -Root $ProjectRoot
Ensure-XamppInstalled -Root $XamppRoot -WingetId $XamppWingetId -AllowInstall:$InstallXamppIfMissing

$phpExe = Join-Path $XamppRoot "php\php.exe"
$mysqlExe = Join-Path $XamppRoot "mysql\bin\mysql.exe"
$autoConfigScript = Join-Path $ProjectRoot "scripts\auto-config-xampp.ps1"
$defaultBackupPath = Join-Path $ProjectRoot "storage\backups\library-full.sql"

Require-File $phpExe
Require-File $autoConfigScript

if (-not $BackupPath) {
    $BackupPath = $defaultBackupPath
}

$dbConnection = Get-EnvValue -Path $envPath -Key "DB_CONNECTION" -DefaultValue "mysql"
$dbHost = Get-EnvValue -Path $envPath -Key "DB_HOST" -DefaultValue "127.0.0.1"
$dbPort = Get-EnvValue -Path $envPath -Key "DB_PORT" -DefaultValue "3306"
$dbName = Get-EnvValue -Path $envPath -Key "DB_DATABASE" -DefaultValue "library"
$dbUsername = Get-EnvValue -Path $envPath -Key "DB_USERNAME" -DefaultValue "root"
$dbPassword = Get-EnvValue -Path $envPath -Key "DB_PASSWORD" -DefaultValue ""

Set-EnvValue -Path $envPath -Key "DB_CONNECTION" -Value $dbConnection
Set-EnvValue -Path $envPath -Key "DB_HOST" -Value $dbHost
Set-EnvValue -Path $envPath -Key "DB_PORT" -Value $dbPort
Set-EnvValue -Path $envPath -Key "DB_DATABASE" -Value $dbName
Set-EnvValue -Path $envPath -Key "DB_USERNAME" -Value $dbUsername
Set-EnvValue -Path $envPath -Key "DB_PASSWORD" -Value $dbPassword

Ensure-LaravelDependencies -Root $ProjectRoot -PhpExe $phpExe
Ensure-AppKey -Root $ProjectRoot -PhpExe $phpExe -EnvPath $envPath
Ensure-StorageLink -Root $ProjectRoot -PhpExe $phpExe

if ($dbConnection -eq "mysql") {
    Require-File $mysqlExe
    Start-XamppMySql -Root $XamppRoot
    Wait-ForMySql -MySqlExe $mysqlExe -Host $dbHost -Port $dbPort -Username $dbUsername -Password $dbPassword

    Write-Info "Ensuring MySQL database '$dbName' exists"
    Invoke-MySql -MySqlExe $mysqlExe -Host $dbHost -Port $dbPort -Username $dbUsername -Password $dbPassword -Sql "CREATE DATABASE IF NOT EXISTS ``$dbName`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

    if ($ImportBackupIfPresent -and (Test-Path -LiteralPath $BackupPath)) {
        $importPath = ($BackupPath -replace '\\', '/')
        Write-Info "Importing MySQL backup from $BackupPath"
        Invoke-MySql -MySqlExe $mysqlExe -Host $dbHost -Port $dbPort -Username $dbUsername -Password $dbPassword -Database $dbName -Sql "SOURCE `"$importPath`""
    } elseif ($RunMigrationsIfNoBackup) {
        Write-Info "Running Laravel migrations"
        Run-ArtisanCommand -Root $ProjectRoot -PhpExe $phpExe -Arguments @("migrate", "--force")

        if ($SeedIfNoBackup) {
            Write-Info "Running database seeders"
            Run-ArtisanCommand -Root $ProjectRoot -PhpExe $phpExe -Arguments @("db:seed", "--force")
        }
    }
} elseif ($dbConnection -eq "sqlite") {
    $sqlitePath = Get-EnvValue -Path $envPath -Key "DB_DATABASE" -DefaultValue (Join-Path $ProjectRoot "database\database.sqlite")
    $sqliteDirectory = Split-Path -Parent $sqlitePath
    Ensure-Directory $sqliteDirectory

    if (-not (Test-Path -LiteralPath $sqlitePath)) {
        New-Item -ItemType File -Path $sqlitePath | Out-Null
        Write-Info "Created SQLite database file at $sqlitePath"
    }

    if ($RunMigrationsIfNoBackup) {
        Write-Info "Running Laravel migrations"
        Run-ArtisanCommand -Root $ProjectRoot -PhpExe $phpExe -Arguments @("migrate", "--force")

        if ($SeedIfNoBackup) {
            Write-Info "Running database seeders"
            Run-ArtisanCommand -Root $ProjectRoot -PhpExe $phpExe -Arguments @("db:seed", "--force")
        }
    }
} else {
    Write-WarnMessage "Unsupported automatic database bootstrap for DB_CONNECTION=$dbConnection"
}

Write-Info "Clearing Laravel caches"
Run-ArtisanCommand -Root $ProjectRoot -PhpExe $phpExe -Arguments @("optimize:clear")

Write-Info "Running XAMPP auto-configuration"
& powershell -ExecutionPolicy Bypass -File $autoConfigScript `
    -ProjectRoot $ProjectRoot `
    -XamppRoot $XamppRoot `
    -RestartApache:$RestartApache `
    -StartArtisanServe:$StartArtisanServe `
    -UseHttps:$UseHttps `
    -GenerateCertificate:$GenerateCertificate `
    -OpenBrowser:$OpenBrowser

Write-Host ""
Write-Host "Setup complete." -ForegroundColor Green
Write-Host "Project root => $ProjectRoot"
Write-Host "XAMPP root   => $XamppRoot"
Write-Host "DB connection => $dbConnection"
if ($ImportBackupIfPresent -and (Test-Path -LiteralPath $BackupPath)) {
    Write-Host "Database source => Imported backup $BackupPath"
} elseif ($RunMigrationsIfNoBackup) {
    Write-Host "Database source => Fresh migrations"
}
