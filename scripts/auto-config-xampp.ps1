param(
    [string]$ProjectRoot = "C:\xampp\htdocs\library",
    [string]$XamppRoot = "C:\xampp",
    [string]$PreferredInterfaceAlias = "",
    [switch]$RestartApache,
    [switch]$StartArtisanServe,
    [string]$ArtisanHost = "127.0.0.1",
    [int]$ArtisanPort = 8000,
    [string]$UseHttps = "true",
    [switch]$GenerateCertificate = $true,
    [switch]$OpenBrowser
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

function Write-Info($message) {
    Write-Host "[info] $message" -ForegroundColor Cyan
}

function Write-WarnMessage($message) {
    Write-Host "[warn] $message" -ForegroundColor Yellow
}

function Write-ErrorMessage($message) {
    Write-Host "[error] $message" -ForegroundColor Red
}

function Require-File($path) {
    if (-not (Test-Path -LiteralPath $path)) {
        throw "Required file not found: $path"
    }
}

function Get-PrimaryLanIPv4 {
    param([string]$InterfaceAlias)

    $candidates = Get-NetIPAddress -AddressFamily IPv4 |
        Where-Object {
            $_.IPAddress -notlike "127.*" -and
            $_.IPAddress -notlike "169.254.*" -and
            $_.PrefixOrigin -ne "WellKnown"
        }

    if ($InterfaceAlias) {
        $scoped = $candidates | Where-Object { $_.InterfaceAlias -eq $InterfaceAlias }
        if ($scoped) {
            return ($scoped | Select-Object -First 1).IPAddress
        }
    }

    $withGateway = foreach ($candidate in $candidates) {
        $config = Get-NetIPConfiguration -InterfaceIndex $candidate.InterfaceIndex -ErrorAction SilentlyContinue
        if ($config -and $config.IPv4DefaultGateway) {
            $metric = 9999
            $interfaceMetric = Get-NetIPInterface -InterfaceIndex $candidate.InterfaceIndex -AddressFamily IPv4 -ErrorAction SilentlyContinue
            if ($interfaceMetric -and $null -ne $interfaceMetric.InterfaceMetric) {
                $metric = [int]$interfaceMetric.InterfaceMetric
            }

            [PSCustomObject]@{
                IPAddress = $candidate.IPAddress
                InterfaceMetric = $metric
            }
        }
    }

    if ($withGateway) {
        return ($withGateway | Sort-Object InterfaceMetric | Select-Object -First 1).IPAddress
    }

    if ($candidates) {
        return ($candidates | Select-Object -First 1).IPAddress
    }

    throw "No LAN IPv4 address was detected."
}

function Set-EnvValue {
    param(
        [string]$Path,
        [string]$Key,
        [string]$Value
    )

    $content = Get-Content -LiteralPath $Path -Raw
    $escapedKey = [Regex]::Escape($Key)

    if ($content -match "(?m)^$escapedKey=") {
        $updated = [Regex]::Replace($content, "(?m)^$escapedKey=.*$", "$Key=$Value")
    } else {
        $trimmed = $content.TrimEnd("`r", "`n")
        $updated = $trimmed + "`r`n$Key=$Value`r`n"
    }

    if ($updated -ne $content) {
        Set-Content -LiteralPath $Path -Value $updated -Encoding UTF8
        Write-Info "Updated $Key in $Path"
    } else {
        Write-Info "$Key already up to date in $Path"
    }
}

function Update-ApacheServerName {
    param(
        [string]$Path,
        [string]$Port,
        [string]$NewIp
    )

    $content = Get-Content -LiteralPath $Path -Raw
    $pattern = "(?ms)(<VirtualHost [^>]*:?$Port>.*?ServerName\s+)([0-9\.A-Za-z_-]+)(.*?</VirtualHost>)"
    $match = [Regex]::Match($content, $pattern)

    if (-not $match.Success) {
        throw "Could not locate ServerName in $Path for port $Port"
    }

    if ($match.Groups[2].Value -eq $NewIp) {
        Write-Info "Apache ServerName for port $Port already set to $NewIp in $Path"
        return
    }

    $updated = [Regex]::Replace($content, $pattern, "`${1}$NewIp`${3}", 1)

    if ($updated -eq $content) {
        throw "Could not update ServerName in $Path for port $Port"
    }

    Set-Content -LiteralPath $Path -Value $updated -Encoding UTF8
    Write-Info "Updated Apache ServerName for port $Port in $Path"
}

function Clear-LaravelCaches {
    param([string]$Root)

    $artisan = Join-Path $Root "artisan"
    $phpPath = Join-Path $env:SystemDrive "xampp\php\php.exe"

    if (-not (Test-Path -LiteralPath $artisan)) {
        Write-WarnMessage "artisan was not found, skipping cache clear."
        return
    }

    if (-not (Test-Path -LiteralPath $phpPath)) {
        $phpPath = "php"
    }

    Write-Info "Clearing Laravel caches"
    & $phpPath artisan optimize:clear | Out-Host
}

function Ensure-Directory($path) {
    if (-not (Test-Path -LiteralPath $path)) {
        New-Item -ItemType Directory -Path $path | Out-Null
    }
}

function Ensure-LocalCertificateAuthority {
    param(
        [string]$CaDirectory,
        [string]$OpenSslPath
    )

    Ensure-Directory $CaDirectory

    $caKey = Join-Path $CaDirectory "library-local-ca.key.pem"
    $caCert = Join-Path $CaDirectory "library-local-ca.crt.pem"

    if ((Test-Path -LiteralPath $caKey) -and (Test-Path -LiteralPath $caCert)) {
        return @{
            Key = $caKey
            Cert = $caCert
        }
    }

    Write-Info "Generating local certificate authority"

    & $OpenSslPath genrsa -out $caKey 2048 | Out-Null
    & $OpenSslPath req -x509 -new -nodes -key $caKey -sha256 -days 3650 `
        -out $caCert `
        -subj "/C=LB/ST=Mount Lebanon/L=Beirut/O=Library Local Dev/CN=Library Local Dev CA" | Out-Null

    return @{
        Key = $caKey
        Cert = $caCert
    }
}

function New-ServerCertificate {
    param(
        [string]$ProjectRoot,
        [string]$XamppRoot,
        [string]$IpAddress
    )

    $openSslPath = Join-Path $XamppRoot "apache\bin\openssl.exe"
    $openSslConfig = Join-Path $XamppRoot "apache\conf\openssl.cnf"
    Require-File $openSslPath
    Require-File $openSslConfig
    $env:OPENSSL_CONF = $openSslConfig

    $certRoot = Join-Path $ProjectRoot "storage\certs"
    $serverDir = Join-Path $certRoot "server"
    $caDir = Join-Path $certRoot "ca"
    Ensure-Directory $serverDir

    $ca = Ensure-LocalCertificateAuthority -CaDirectory $caDir -OpenSslPath $openSslPath

    $serverKey = Join-Path $serverDir "library-ip.key.pem"
    $serverCsr = Join-Path $serverDir "library-ip.csr.pem"
    $serverCert = Join-Path $serverDir "library-ip.crt.pem"
    $opensslConfig = Join-Path $serverDir "library-ip-openssl.cnf"
    $computerName = $env:COMPUTERNAME

    $configBody = @"
[req]
default_bits = 2048
prompt = no
default_md = sha256
distinguished_name = dn
req_extensions = req_ext

[dn]
C = LB
ST = Mount Lebanon
L = Beirut
O = Library Local Dev
CN = $IpAddress

[req_ext]
subjectAltName = @alt_names

[alt_names]
IP.1 = $IpAddress
IP.2 = 127.0.0.1
DNS.1 = localhost
DNS.2 = $computerName
"@

    Set-Content -LiteralPath $opensslConfig -Value $configBody -Encoding ASCII

    Write-Info "Generating HTTPS certificate for $IpAddress"
    & $openSslPath genrsa -out $serverKey 2048 | Out-Null
    & $openSslPath req -new -key $serverKey -out $serverCsr -config $opensslConfig | Out-Null
    & $openSslPath x509 -req -in $serverCsr `
        -CA $ca.Cert `
        -CAkey $ca.Key `
        -CAcreateserial `
        -out $serverCert `
        -days 825 `
        -sha256 `
        -extfile $opensslConfig `
        -extensions req_ext | Out-Null

    return @{
        ServerCert = $serverCert
        ServerKey = $serverKey
        CaCert = $ca.Cert
    }
}

function Start-XamppApache {
    param([string]$Root)

    $httpd = Join-Path $Root "apache\bin\httpd.exe"
    $apacheStart = Join-Path $Root "apache_start.bat"
    $pidFile = Join-Path $Root "apache\logs\httpd.pid"

    if (-not (Test-Path -LiteralPath $httpd)) {
        Write-WarnMessage "Apache executable not found at $httpd"
        return
    }

    Write-Info "Starting Apache"
    Get-Process httpd -ErrorAction SilentlyContinue | Stop-Process -Force -ErrorAction SilentlyContinue
    Start-Sleep -Seconds 2

    if (Test-Path -LiteralPath $pidFile) {
        Remove-Item -LiteralPath $pidFile -Force -ErrorAction SilentlyContinue
    }

    if (Test-Path -LiteralPath $apacheStart) {
        Start-Process -FilePath $apacheStart -WindowStyle Minimized | Out-Null
        return
    }

    Start-Process -FilePath $httpd -ArgumentList "-k start" -WindowStyle Minimized | Out-Null
}

function Start-XamppMySql {
    param([string]$Root)

    $mysqlStart = Join-Path $Root "mysql_start.bat"
    $mysqld = Join-Path $Root "mysql\bin\mysqld.exe"

    $existing = Get-Process mysqld -ErrorAction SilentlyContinue
    if ($existing) {
        Write-Info "MySQL already running"
        return
    }

    Write-Info "Starting MySQL"

    if (Test-Path -LiteralPath $mysqlStart) {
        Start-Process -FilePath $mysqlStart -WindowStyle Minimized | Out-Null
        return
    }

    if (Test-Path -LiteralPath $mysqld) {
        Start-Process -FilePath $mysqld -ArgumentList "--defaults-file=$Root\\mysql\\bin\\my.ini","--standalone" -WindowStyle Minimized | Out-Null
        return
    }

    Write-WarnMessage "MySQL startup file not found"
}

function Test-TcpPortListening {
    param(
        [string]$ListenHost,
        [int]$Port
    )

    try {
        $listener = Get-NetTCPConnection -State Listen -LocalPort $Port -ErrorAction Stop |
            Where-Object {
                $_.LocalAddress -eq $ListenHost -or
                $_.LocalAddress -eq "0.0.0.0" -or
                ($ListenHost -eq "127.0.0.1" -and $_.LocalAddress -eq "::")
            } |
            Select-Object -First 1

        return $null -ne $listener
    } catch {
        return $false
    }
}

function Start-ArtisanServe {
    param(
        [string]$Root,
        [string]$ListenHost,
        [int]$Port
    )

    $phpPath = Join-Path $env:SystemDrive "xampp\php\php.exe"
    $artisanPath = Join-Path $Root "artisan"

    if (-not (Test-Path -LiteralPath $phpPath)) {
        Write-WarnMessage "PHP executable not found at $phpPath"
        return
    }

    if (-not (Test-Path -LiteralPath $artisanPath)) {
        Write-WarnMessage "artisan was not found at $artisanPath"
        return
    }

    if (Test-TcpPortListening -ListenHost $ListenHost -Port $Port) {
        Write-Info "php artisan serve already listening on $ListenHost`:$Port"
        return
    }

    Write-Info "Starting php artisan serve on $ListenHost`:$Port"
    try {
        Start-Process -FilePath $phpPath `
            -ArgumentList @("artisan", "serve", "--host=$ListenHost", "--port=$Port") `
            -WorkingDirectory $Root `
            -WindowStyle Minimized | Out-Null
    } catch {
        Write-ErrorMessage "Failed to start php artisan serve: $($_.Exception.Message)"
    }
}

function Open-AppInBrowser {
    param(
        [string]$Url,
        [int]$DelaySeconds = 5
    )

    if (-not $Url) {
        return
    }

    $chromeCandidates = @(
        'C:\Program Files\Google\Chrome\Application\chrome.exe',
        'C:\Program Files (x86)\Google\Chrome\Application\chrome.exe',
        (Join-Path $env:LOCALAPPDATA 'Google\Chrome\Application\chrome.exe')
    )
    $chromePath = $chromeCandidates |
        Where-Object { Test-Path -LiteralPath $_ } |
        Select-Object -First 1

    if (-not $chromePath) {
        Write-WarnMessage "Google Chrome was not found; the application URL was not opened."
        return
    }

    Write-Info "Opening Google Chrome at $Url"
    Start-Sleep -Seconds $DelaySeconds

    try {
        Start-Process -FilePath $chromePath -ArgumentList $Url | Out-Null
    } catch {
        Write-WarnMessage "Failed to open Google Chrome automatically: $($_.Exception.Message)"
    }
}

function Update-SslCertificatePaths {
    param(
        [string]$Path,
        [string]$CertificatePath,
        [string]$KeyPath
    )

    $content = Get-Content -LiteralPath $Path -Raw
    $updated = $content
    $updated = [Regex]::Replace($updated, '(?m)^\s*SSLCertificateFile\s+"[^"]+"', 'SSLCertificateFile "' + ($CertificatePath -replace '\\', '/') + '"')
    $updated = [Regex]::Replace($updated, '(?m)^\s*SSLCertificateKeyFile\s+"[^"]+"', 'SSLCertificateKeyFile "' + ($KeyPath -replace '\\', '/') + '"')

    if ($updated -ne $content) {
        Set-Content -LiteralPath $Path -Value $updated -Encoding UTF8
        Write-Info "Updated SSL certificate paths in $Path"
    }
}

$envPath = Join-Path $ProjectRoot ".env"
$vhostsPath = Join-Path $XamppRoot "apache\conf\extra\httpd-vhosts.conf"
$sslPath = Join-Path $XamppRoot "apache\conf\extra\httpd-ssl.conf"
$useHttpsEnabled = Convert-ToBooleanOption -Value $UseHttps

Require-File $envPath
Require-File $vhostsPath
Require-File $sslPath

$ipAddress = Get-PrimaryLanIPv4 -InterfaceAlias $PreferredInterfaceAlias
$scheme = if ($useHttpsEnabled) { "https" } else { "http" }
$appUrl = "${scheme}://$ipAddress"
$browserUrl = "${appUrl}/login"

Write-Info "Detected LAN IP: $ipAddress"
Set-EnvValue -Path $envPath -Key "APP_URL" -Value $appUrl
Update-ApacheServerName -Path $vhostsPath -Port "80" -NewIp $ipAddress
Update-ApacheServerName -Path $sslPath -Port "443" -NewIp $ipAddress

if ($useHttpsEnabled -and $GenerateCertificate) {
    $certificate = New-ServerCertificate -ProjectRoot $ProjectRoot -XamppRoot $XamppRoot -IpAddress $ipAddress
    Update-SslCertificatePaths -Path $sslPath -CertificatePath $certificate.ServerCert -KeyPath $certificate.ServerKey
}

Clear-LaravelCaches -Root $ProjectRoot

if ($RestartApache) {
    Start-XamppMySql -Root $XamppRoot
    Start-XamppApache -Root $XamppRoot
}

if ($StartArtisanServe) {
    Start-ArtisanServe -Root $ProjectRoot -ListenHost $ArtisanHost -Port $ArtisanPort
}

if ($OpenBrowser) {
    Open-AppInBrowser -Url $browserUrl
}

Write-Host ""
Write-Host "Done." -ForegroundColor Green
Write-Host "APP_URL => $appUrl"
Write-Host "HTTP host => http://$ipAddress"
Write-Host "HTTPS host => https://$ipAddress"
if ($StartArtisanServe) {
    Write-Host "Artisan host => http://${ArtisanHost}:$ArtisanPort"
}
Write-Host ""
if ($useHttpsEnabled -and $GenerateCertificate) {
    Write-WarnMessage "Install and trust this CA once on your phone to avoid camera HTTPS warnings:"
    Write-Host (Join-Path $ProjectRoot "storage\certs\ca\library-local-ca.crt.pem")
} else {
    Write-WarnMessage "Camera access on phones still requires a trusted HTTPS certificate for the active host."
}
