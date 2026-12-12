param(
    [string]$ProjectRoot = "C:\xampp\htdocs\library",
    [string]$PreferredInterfaceAlias = "",
    [switch]$UseHttps = $true
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

$resolvedProjectRoot = (Resolve-Path -LiteralPath $ProjectRoot).Path
$launcherPath = Join-Path $resolvedProjectRoot 'scripts\reconnect-library-desktop.ps1'

if (-not (Test-Path -LiteralPath $launcherPath)) {
    throw "Launcher script not found: $launcherPath"
}

$desktopPath = [Environment]::GetFolderPath('Desktop')
$shortcutPath = Join-Path $desktopPath 'Library Reconnect.lnk'
$powershellPath = Join-Path $env:WINDIR 'System32\WindowsPowerShell\v1.0\powershell.exe'
$iconPath = Join-Path $resolvedProjectRoot 'public\favicon.ico'

$arguments = @(
    '-NoProfile',
    '-ExecutionPolicy', 'Bypass',
    '-File', "`"$launcherPath`"",
    '-ProjectRoot', "`"$resolvedProjectRoot`""
)

if ($PreferredInterfaceAlias) {
    $arguments += @('-PreferredInterfaceAlias', "`"$PreferredInterfaceAlias`"")
}

if (-not $UseHttps) {
    $arguments += '-UseHttps:$false'
}

$shell = New-Object -ComObject WScript.Shell
$shortcut = $shell.CreateShortcut($shortcutPath)
$shortcut.TargetPath = $powershellPath
$shortcut.Arguments = ($arguments -join ' ')
$shortcut.WorkingDirectory = $resolvedProjectRoot
$shortcut.Description = 'Reconnect the Library project after network changes and reopen it in a browser tab'
if (Test-Path -LiteralPath $iconPath) {
    $shortcut.IconLocation = $iconPath
}
$shortcut.Save()

Write-Host "Desktop shortcut created at $shortcutPath"
