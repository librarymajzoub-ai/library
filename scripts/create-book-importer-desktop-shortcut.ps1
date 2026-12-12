param()

$projectRoot = Split-Path -Parent $PSScriptRoot
$importerRoot = Join-Path $projectRoot 'tools\book_importer'
$importerScript = Join-Path $importerRoot 'book_importer_app.py'
$statePath = Join-Path $importerRoot 'manual-state.json'
$pythonCandidates = @(
    'C:\Python313\pythonw.exe',
    (Join-Path $env:LOCALAPPDATA 'Programs\Python\Python313\pythonw.exe')
)
$pythonPath = $pythonCandidates | Where-Object { Test-Path $_ } | Select-Object -First 1
if (-not $pythonPath) {
    $pythonCommand = Get-Command pythonw, python -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($pythonCommand) {
        $pythonPath = $pythonCommand.Source
    }
}

if (-not $pythonPath) {
    throw 'Python was not found. Run scripts\setup-book-importer.ps1 first.'
}

$desktopPath = [Environment]::GetFolderPath('Desktop')
$shortcutPath = Join-Path $desktopPath 'Library Book Importer.lnk'

$shell = New-Object -ComObject WScript.Shell
$shortcut = $shell.CreateShortcut($shortcutPath)
$shortcut.TargetPath = $pythonPath
$shortcut.Arguments = '"' + $importerScript + '" --state "' + $statePath + '"'
$shortcut.WorkingDirectory = $importerRoot
$shortcut.Description = 'Library desktop importer for Arabic book PDFs'
$shortcut.IconLocation = "$env:SystemRoot\System32\shell32.dll,220"
$shortcut.Save()

Write-Host "Desktop shortcut created at $shortcutPath"
