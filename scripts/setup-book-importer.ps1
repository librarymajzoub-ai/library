param()

$projectRoot = Split-Path -Parent $PSScriptRoot
$configRoot = Join-Path $projectRoot 'storage\app\private\book-import-desktop'
$configPath = Join-Path $configRoot 'config.json'
$tessdataPath = Join-Path $configRoot 'tessdata'

New-Item -ItemType Directory -Force -Path $configRoot | Out-Null

$pythonCandidates = @(
    'C:\Python313\pythonw.exe',
    'C:\Python313\python.exe',
    (Join-Path $env:LOCALAPPDATA 'Programs\Python\Python313\pythonw.exe'),
    (Join-Path $env:LOCALAPPDATA 'Programs\Python\Python313\python.exe')
)

$pythonPath = $pythonCandidates | Where-Object { Test-Path $_ } | Select-Object -First 1
if (-not $pythonPath) {
    $pythonCommand = Get-Command python -ErrorAction SilentlyContinue
    if ($pythonCommand) {
        $pythonPath = $pythonCommand.Source
    }
}

$tesseractCandidates = @(
    'C:\Program Files\Tesseract-OCR\tesseract.exe',
    'C:\Program Files (x86)\Tesseract-OCR\tesseract.exe'
)
$tesseractPath = ($tesseractCandidates | Where-Object { Test-Path $_ } | Select-Object -First 1)
if (-not $tesseractPath) {
    $tesseractPath = ''
}

$localPopplerRoot = Join-Path $projectRoot 'storage\app\private\book-import-desktop\poppler'
$localNestedPopplerBin = ''
if (Test-Path $localPopplerRoot) {
    $localNestedPopplerBin = Get-ChildItem -Path $localPopplerRoot -Directory -ErrorAction SilentlyContinue |
        ForEach-Object { Join-Path $_.FullName 'Library\bin' } |
        Where-Object { Test-Path $_ } |
        Select-Object -First 1
}

$wingetPopplerBin = Get-ChildItem -Path (Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Packages') -Recurse -Filter pdftoppm.exe -ErrorAction SilentlyContinue |
    Select-Object -First 1 |
    ForEach-Object { Split-Path -Parent $_.FullName }

$popplerCandidates = @(
    $localNestedPopplerBin,
    (Join-Path $localPopplerRoot 'Library\bin'),
    $wingetPopplerBin,
    'C:\Program Files\poppler\Library\bin',
    'C:\poppler\Library\bin'
)
$popplerPath = ($popplerCandidates | Where-Object { $_ -and (Test-Path $_) } | Select-Object -First 1)
if (-not $popplerPath) {
    $popplerPath = ''
}

$config = [ordered]@{
    python_bin       = $pythonPath
    tesseract_path   = $tesseractPath
    tessdata_prefix  = $tessdataPath
    poppler_path     = $popplerPath
    default_language = 'ara+eng'
}

$config | ConvertTo-Json -Depth 3 | Set-Content -Path $configPath -Encoding UTF8

Write-Host "Desktop importer config written to $configPath"
Write-Host "Python: $pythonPath"
Write-Host "Tesseract: $tesseractPath"
Write-Host "Tessdata: $tessdataPath"
Write-Host "Poppler: $popplerPath"
