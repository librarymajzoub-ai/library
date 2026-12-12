param(
    [string]$ProjectRoot = "C:\xampp\htdocs\library"
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

$resolvedProjectRoot = (Resolve-Path -LiteralPath $ProjectRoot).Path
$launcherPath = Join-Path $resolvedProjectRoot 'scripts\backup-database-to-repo.ps1'

if (-not (Test-Path -LiteralPath $launcherPath)) {
    throw "Backup script not found: $launcherPath"
}

$desktopPath = [Environment]::GetFolderPath('Desktop')
$shortcutPath = Join-Path $desktopPath 'Library Database Backup.lnk'
$powershellPath = Join-Path $env:WINDIR 'System32\WindowsPowerShell\v1.0\powershell.exe'
$iconPath = Join-Path $resolvedProjectRoot 'public\favicon.ico'

$shell = New-Object -ComObject WScript.Shell
$shortcut = $shell.CreateShortcut($shortcutPath)
$shortcut.TargetPath = $powershellPath
$shortcut.Arguments = "-NoProfile -ExecutionPolicy Bypass -NoExit -File `"$launcherPath`" -ProjectRoot `"$resolvedProjectRoot`""
$shortcut.WorkingDirectory = $resolvedProjectRoot
$shortcut.Description = 'Back up the Library database, commit all project changes, and push them to GitHub'
if (Test-Path -LiteralPath $iconPath) {
    $shortcut.IconLocation = $iconPath
}
$shortcut.Save()

Write-Host "Desktop shortcut created at $shortcutPath"
