param(
    [string]$ProjectRoot = "",
    [string]$PreferredInterfaceAlias = "",
    [string]$UseHttps = "true"
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

function Convert-ToBooleanOption {
    param([string]$Value)

    if (-not $Value) {
        return $true
    }

    return $Value.Trim().ToLowerInvariant() -notin @('0', 'false', '$false', 'no', 'off')
}

if (-not $ProjectRoot) {
    $ProjectRoot = Split-Path -Parent $PSScriptRoot
}

$resolvedProjectRoot = (Resolve-Path -LiteralPath $ProjectRoot).Path
$launcherPath = Join-Path $resolvedProjectRoot 'scripts\reconnect-library-desktop.ps1'
$useHttpsEnabled = Convert-ToBooleanOption -Value $UseHttps

if (-not (Test-Path -LiteralPath $launcherPath)) {
    throw "Launcher script not found: $launcherPath"
}

$startupPath = [Environment]::GetFolderPath('Startup')
$shortcutPath = Join-Path $startupPath 'Library Auto Reconnect.lnk'
$powershellPath = Join-Path $env:WINDIR 'System32\WindowsPowerShell\v1.0\powershell.exe'
$iconPath = Join-Path $resolvedProjectRoot 'public\favicon.ico'

$arguments = @(
    '-NoProfile',
    '-WindowStyle', 'Hidden',
    '-ExecutionPolicy', 'Bypass',
    '-File', "`"$launcherPath`"",
    '-ProjectRoot', "`"$resolvedProjectRoot`""
)

if ($PreferredInterfaceAlias) {
    $arguments += @('-PreferredInterfaceAlias', "`"$PreferredInterfaceAlias`"")
}

if (-not $useHttpsEnabled) {
    $arguments += @('-UseHttps', '0')
}

$shell = New-Object -ComObject WScript.Shell
$shortcut = $shell.CreateShortcut($shortcutPath)
$shortcut.TargetPath = $powershellPath
$shortcut.Arguments = ($arguments -join ' ')
$shortcut.WorkingDirectory = $resolvedProjectRoot
$shortcut.Description = 'Auto reconnect the Library project and open it in Google Chrome on Windows startup'
if (Test-Path -LiteralPath $iconPath) {
    $shortcut.IconLocation = $iconPath
}
$shortcut.Save()

Write-Host "Startup shortcut created at $shortcutPath"
