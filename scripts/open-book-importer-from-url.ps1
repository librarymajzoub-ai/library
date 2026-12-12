param(
    [Parameter(Position = 0)]
    [string] $Uri
)

if (-not $Uri) {
    throw 'No library-book-import URI was provided.'
}

$pythonCandidates = @(
    'C:\Python313\pythonw.exe',
    'C:\Python313\python.exe',
    (Join-Path $env:LOCALAPPDATA 'Programs\Python\Python313\pythonw.exe'),
    (Join-Path $env:LOCALAPPDATA 'Programs\Python\Python313\python.exe')
)

$pythonPath = $pythonCandidates | Where-Object { Test-Path $_ } | Select-Object -First 1
if (-not $pythonPath) {
    $pythonCommand = Get-Command pythonw, python -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($pythonCommand) {
        $pythonPath = $pythonCommand.Source
    }
}

if (-not $pythonPath) {
    throw 'Python was not found.'
}

$scriptPath = Join-Path (Split-Path -Parent $PSScriptRoot) 'tools\book_importer\book_importer_app.py'
if (-not (Test-Path $scriptPath)) {
    throw "Desktop importer script not found at $scriptPath"
}

$decoded = [System.Uri]::UnescapeDataString($Uri)
$uriObject = [System.Uri] $decoded
$query = [System.Web.HttpUtility]::ParseQueryString($uriObject.Query)

$arguments = @($scriptPath)

if ($query['input']) {
    $arguments += @('--input', $query['input'])
}
if ($query['state']) {
    $arguments += @('--state', $query['state'])
}
if ($query['config']) {
    $arguments += @('--config', $query['config'])
}
if ($query['session']) {
    $arguments += @('--session', $query['session'])
}

Start-Process -FilePath $pythonPath -ArgumentList $arguments -WorkingDirectory (Split-Path -Parent $scriptPath)
