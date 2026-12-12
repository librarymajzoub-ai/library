param(
    [string]$ProjectRoot = "C:\xampp\htdocs\library",
    [string]$XamppRoot = "C:\xampp",
    [string]$BackupPath = "",
    [switch]$NoPush
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

function Write-Info($message) {
    Write-Host "[info] $message" -ForegroundColor Cyan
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

function Invoke-Git {
    param(
        [Parameter(Mandatory = $true)]
        [string[]]$Arguments
    )

    & git @Arguments
    if ($LASTEXITCODE -ne 0) {
        throw "git $($Arguments -join ' ') failed with exit code $LASTEXITCODE."
    }
}

function Test-GitUpstream {
    & git rev-parse --abbrev-ref --symbolic-full-name '@{upstream}' *> $null
    return $LASTEXITCODE -eq 0
}

function Get-EnvValue {
    param(
        [string]$Path,
        [string]$Key,
        [string]$DefaultValue = ""
    )

    $matches = Select-String -LiteralPath $Path -Pattern ("^" + [Regex]::Escape($Key) + "=")
    $line = $matches | Select-Object -Last 1
    if (-not $line) {
        return $DefaultValue
    }

    $value = $line.Line -replace ("^" + [Regex]::Escape($Key) + "="), ""
    $value = $value.Trim()

    if (($value.StartsWith('"') -and $value.EndsWith('"')) -or ($value.StartsWith("'") -and $value.EndsWith("'"))) {
        $value = $value.Substring(1, $value.Length - 2)
    }

    return $value
}

$ProjectRoot = (Resolve-Path -LiteralPath $ProjectRoot).Path
$envPath = Join-Path $ProjectRoot ".env"
$mysqldumpExe = Join-Path $XamppRoot "mysql\bin\mysqldump.exe"

Require-File $envPath
Require-File $mysqldumpExe

if (-not $BackupPath) {
    $BackupPath = Join-Path $ProjectRoot "backups\database\library.sql"
}

Ensure-Directory (Split-Path -Parent $BackupPath)

$dbConnection = Get-EnvValue -Path $envPath -Key "DB_CONNECTION" -DefaultValue "mysql"
if ($dbConnection -ne "mysql") {
    throw "Database backup currently supports only DB_CONNECTION=mysql."
}

$dbHost = Get-EnvValue -Path $envPath -Key "DB_HOST" -DefaultValue "127.0.0.1"
$dbPort = Get-EnvValue -Path $envPath -Key "DB_PORT" -DefaultValue "3306"
$dbName = Get-EnvValue -Path $envPath -Key "DB_DATABASE" -DefaultValue "library"
$dbUsername = Get-EnvValue -Path $envPath -Key "DB_USERNAME" -DefaultValue "root"
$dbPassword = Get-EnvValue -Path $envPath -Key "DB_PASSWORD" -DefaultValue ""

$dumpArguments = @(
    "--protocol=TCP",
    "--host=$dbHost",
    "--port=$dbPort",
    "--user=$dbUsername",
    "--default-character-set=utf8mb4",
    "--single-transaction",
    "--routines",
    "--triggers",
    "--add-drop-table",
    "--result-file=$BackupPath"
)

if ($dbPassword) {
    $dumpArguments += "--password=$dbPassword"
}

$dumpArguments += $dbName

Write-Info "Exporting MySQL database '$dbName' to $BackupPath"
& $mysqldumpExe @dumpArguments

if ($LASTEXITCODE -ne 0) {
    throw "mysqldump failed with exit code $LASTEXITCODE."
}

Push-Location $ProjectRoot
try {
    $hasUpstream = Test-GitUpstream

    if (-not $NoPush) {
        if ($hasUpstream) {
            Write-Info "Syncing latest GitHub changes before backup commit"
            Invoke-Git -Arguments @("pull", "--rebase", "--autostash")
        }
        else {
            Write-Info "This branch is not on GitHub yet; it will be published after the backup commit"
        }
    }

    Write-Info "Staging the database backup and all project file changes"
    Invoke-Git -Arguments @("add", "--all")

    $pendingChanges = Invoke-Git -Arguments @("status", "--porcelain")
    if (-not $pendingChanges) {
        Write-Host "Database backup and project files are unchanged. Nothing to commit." -ForegroundColor Yellow
        return
    }

    $stamp = Get-Date -Format "yyyy-MM-dd HH:mm:ss"
    Invoke-Git -Arguments @("commit", "-m", "Backup database and project changes $stamp")

    if (-not $NoPush) {
        if ($hasUpstream) {
            Invoke-Git -Arguments @("push")
        }
        else {
            $currentBranch = [string](Invoke-Git -Arguments @("branch", "--show-current"))
            $currentBranch = $currentBranch.Trim()
            if (-not $currentBranch) {
                throw "Cannot push while Git is in detached HEAD state."
            }

            Write-Info "Publishing branch '$currentBranch' to GitHub"
            Invoke-Git -Arguments @("push", "--set-upstream", "origin", $currentBranch)
        }
    }

    Write-Host ""
    if ($NoPush) {
        Write-Host "Database backup and all project file changes were committed locally." -ForegroundColor Green
    }
    else {
        Write-Host "Database backup and all project file changes were saved and pushed successfully." -ForegroundColor Green
    }
    Write-Host "Backup file => $BackupPath"
}
finally {
    Pop-Location
}
