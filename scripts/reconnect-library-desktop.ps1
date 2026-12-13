param(
    [string]$ProjectRoot = "C:\xampp\htdocs\library",
    [string]$XamppRoot = "C:\xampp",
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

function Wait-UrlReachable {
    param(
        [string]$Url,
        [int]$TimeoutSeconds = 60
    )

    if (-not $Url) {
        return $false
    }

    $deadline = (Get-Date).AddSeconds($TimeoutSeconds)

    do {
        if (Test-UrlReachable -Url $Url) {
            return $true
        }

        Start-Sleep -Seconds 2
    } while ((Get-Date) -lt $deadline)

    return $false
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

function Open-LoginDesktop {
    param(
        [string]$Root,
        [string]$Url
    )

    $loginLauncher = Join-Path $Root 'scripts\open-login-desktop.ps1'

    if (Test-Path -LiteralPath $loginLauncher) {
        $arguments = @(
            '-NoProfile',
            '-ExecutionPolicy', 'Bypass',
            '-File', $loginLauncher,
            '-ProjectRoot', $Root,
            '-AppUrl', $Url,
            '-Maximized'
        )

        Start-Process -FilePath 'powershell.exe' -ArgumentList $arguments -WindowStyle Hidden | Out-Null
        return
    }

    throw "Google Chrome launcher script not found: $loginLauncher"
}

$resolvedProjectRoot = (Resolve-Path -LiteralPath $ProjectRoot).Path
$autoConfigScript = Join-Path $resolvedProjectRoot 'scripts\auto-config-xampp.ps1'
$useHttpsEnabled = Convert-ToBooleanOption -Value $UseHttps

if (-not (Test-Path -LiteralPath $autoConfigScript)) {
    throw "Reconnect script could not find $autoConfigScript"
}

$autoConfigArguments = @(
    '-NoProfile',
    '-ExecutionPolicy', 'Bypass',
    '-File', $autoConfigScript,
    '-ProjectRoot', $resolvedProjectRoot,
    '-XamppRoot', $XamppRoot,
    '-RestartApache'
)

if ($PreferredInterfaceAlias) {
    $autoConfigArguments += @('-PreferredInterfaceAlias', $PreferredInterfaceAlias)
}

if (-not $useHttpsEnabled) {
    $autoConfigArguments += @('-UseHttps', '0')
}

& powershell.exe @autoConfigArguments

$envPath = Join-Path $resolvedProjectRoot '.env'
$resolvedAppUrl = Resolve-EnvValue -EnvPath $envPath -Key 'APP_URL'

if (-not $resolvedAppUrl) {
    $resolvedAppUrl = 'http://127.0.0.1'
}

$loginUrl = Resolve-LoginUrl -ConfiguredAppUrl $resolvedAppUrl
Wait-UrlReachable -Url $loginUrl -TimeoutSeconds 60 | Out-Null
Open-LoginDesktop -Root $resolvedProjectRoot -Url $loginUrl
