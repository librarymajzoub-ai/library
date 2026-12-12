param()

$projectRoot = Split-Path -Parent $PSScriptRoot
$handlerScript = Join-Path $projectRoot 'scripts\open-book-importer-from-url.ps1'

if (-not (Test-Path $handlerScript)) {
    throw "Handler script not found at $handlerScript"
}

$protocolKey = 'HKCU:\Software\Classes\library-book-import'
$commandKey = Join-Path $protocolKey 'shell\open\command'
$powershellPath = Join-Path $env:WINDIR 'System32\WindowsPowerShell\v1.0\powershell.exe'
$commandValue = '"' + $powershellPath + '" -NoProfile -ExecutionPolicy Bypass -File "' + $handlerScript + '" "%1"'

New-Item -Path $protocolKey -Force | Out-Null
Set-ItemProperty -Path $protocolKey -Name '(default)' -Value 'URL:Library Book Importer Protocol'
Set-ItemProperty -Path $protocolKey -Name 'URL Protocol' -Value ''
New-Item -Path $commandKey -Force | Out-Null
Set-ItemProperty -Path $commandKey -Name '(default)' -Value $commandValue

Write-Host 'Registered library-book-import:// protocol for the current user.'
