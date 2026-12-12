param(
    [string]$ProjectRoot = "C:\xampp\htdocs\library",
    [string]$ChromePath = "",
    [string]$AppUrl = "",
    [switch]$Maximized
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

function Resolve-EnvValue {
    param(
        [string]$EnvPath,
        [string]$Key
    )

    if (-not (Test-Path -LiteralPath $EnvPath)) {
        return $null
    }

    $match = Select-String -LiteralPath $EnvPath -Pattern "^$([Regex]::Escape($Key))=(.*)$" -ErrorAction SilentlyContinue | Select-Object -First 1
    if (-not $match) {
        return $null
    }

    return $match.Matches[0].Groups[1].Value.Trim()
}

function Resolve-ChromePath {
    param([string]$PreferredPath)

    $candidates = @(
        $PreferredPath,
        'C:\Program Files\Google\Chrome\Application\chrome.exe',
        'C:\Program Files (x86)\Google\Chrome\Application\chrome.exe',
        (Join-Path $env:LOCALAPPDATA 'Google\Chrome\Application\chrome.exe')
    ) | Where-Object { $_ }

    foreach ($candidate in $candidates) {
        if (Test-Path -LiteralPath $candidate) {
            return $candidate
        }
    }

    throw "Google Chrome was not found."
}

function Join-LoginUrl {
    param([string]$BaseUrl)

    if (-not $BaseUrl) {
        return $null
    }

    $trimmed = $BaseUrl.Trim().TrimEnd('/')
    if ($trimmed -match '/login$') {
        return $trimmed
    }

    return $trimmed + '/login'
}

function Test-UrlReachable {
    param([string]$Url)

    if (-not $Url) {
        return $false
    }

    try {
        Invoke-WebRequest -Uri $Url -UseBasicParsing -Method Get -TimeoutSec 8 | Out-Null
        return $true
    } catch {
        return $false
    }
}

function Resolve-LoginUrl {
    param([string]$ConfiguredAppUrl)

    $primaryLoginUrl = Join-LoginUrl -BaseUrl $ConfiguredAppUrl
    if (Test-UrlReachable -Url $primaryLoginUrl) {
        return $primaryLoginUrl
    }

    if ($ConfiguredAppUrl -and $ConfiguredAppUrl.Trim().StartsWith('https://', [System.StringComparison]::OrdinalIgnoreCase)) {
        $httpBaseUrl = 'http://' + $ConfiguredAppUrl.Trim().Substring(8).TrimEnd('/')
        $httpLoginUrl = Join-LoginUrl -BaseUrl $httpBaseUrl
        if (Test-UrlReachable -Url $httpLoginUrl) {
            return $httpLoginUrl
        }
    }

    foreach ($fallbackBaseUrl in @('http://127.0.0.1', 'http://localhost')) {
        $fallbackLoginUrl = Join-LoginUrl -BaseUrl $fallbackBaseUrl
        if (Test-UrlReachable -Url $fallbackLoginUrl) {
            return $fallbackLoginUrl
        }
    }

    if ($primaryLoginUrl) {
        return $primaryLoginUrl
    }

    return 'http://127.0.0.1/login'
}

$resolvedProjectRoot = (Resolve-Path -LiteralPath $ProjectRoot).Path
$envPath = Join-Path $resolvedProjectRoot '.env'
$resolvedAppUrl = if ($AppUrl) { $AppUrl } else { Resolve-EnvValue -EnvPath $envPath -Key 'APP_URL' }

if (-not $resolvedAppUrl) {
    $resolvedAppUrl = 'http://127.0.0.1'
}

$loginUrl = Resolve-LoginUrl -ConfiguredAppUrl $resolvedAppUrl
$resolvedChromePath = Resolve-ChromePath -PreferredPath $ChromePath

$profileRoot = Join-Path $resolvedProjectRoot 'storage\app\private\desktop-shell\chrome-login-profile'
New-Item -ItemType Directory -Force -Path $profileRoot | Out-Null

$arguments = @(
    "--app=$loginUrl",
    "--user-data-dir=$profileRoot",
    '--window-size=1280,900'
)

if ($Maximized) {
    $arguments += '--start-maximized'
}

Start-Process -FilePath $resolvedChromePath -ArgumentList $arguments -WorkingDirectory $resolvedProjectRoot
