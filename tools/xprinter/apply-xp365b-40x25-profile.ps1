param(
    [string] $PrinterName = 'Xprinter XP-365B #2'
)

$ErrorActionPreference = 'Stop'

$scriptRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$ticketPath = Join-Path $scriptRoot 'xp365b-40x25-printticket.xml'

if (-not (Test-Path -LiteralPath $ticketPath)) {
    throw "PrintTicket file not found: $ticketPath"
}

$printer = Get-Printer -Name $PrinterName -ErrorAction Stop
$ticketXml = Get-Content -LiteralPath $ticketPath -Raw

Write-Host "Applying XP-365B 40 x 25 mm profile to printer: $($printer.Name)"
Set-PrintConfiguration -PrinterName $printer.Name -PrintTicketXml $ticketXml

$config = Get-PrintConfiguration -PrinterName $printer.Name
Write-Host "Done. Windows printing preferences now use the 40 x 25 mm USER stock for $($printer.Name)."
Write-Host "In the browser print dialog, still choose this printer, 100% / Actual size, and 1 page per sheet."
Write-Host ""
Write-Host "Current printer configuration:"
$config | Format-List
