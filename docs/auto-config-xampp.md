# Auto Configure XAMPP IP

This project now includes a Windows automation script that:

- Detects the current LAN IPv4 address
- Updates `.env` `APP_URL`
- Updates XAMPP Apache `ServerName` in:
  - `C:\xampp\apache\conf\extra\httpd-vhosts.conf`
  - `C:\xampp\apache\conf\extra\httpd-ssl.conf`
- Generates a LAN-IP HTTPS certificate signed by a local development CA
- Clears Laravel caches
- Optionally restarts Apache
- Optionally starts `php artisan serve`

## Files

- `scripts/auto-config-xampp.ps1`
- `scripts/auto-config-xampp.cmd`

## Run manually

From PowerShell:

```powershell
powershell -ExecutionPolicy Bypass -File C:\xampp\htdocs\library\scripts\auto-config-xampp.ps1 -RestartApache

powershell -ExecutionPolicy Bypass -File C:\xampp\htdocs\library\scripts\auto-config-xampp.ps1 -RestartApache -StartArtisanServe -ArtisanHost 127.0.0.1 -ArtisanPort 8000
```

Or double-click:

```text
scripts\auto-config-xampp.cmd
```

## Run on every Windows startup

Fastest option:

```text
scripts\create-startup-reconnect-shortcut.cmd
```

That creates a Windows Startup shortcut that runs the reconnect flow automatically after login and opens the Library login in Google Chrome. Chrome must be installed in its standard Windows location. The startup launcher does not fall back to Microsoft Edge or another default browser.

Manual option: put a shortcut to this file in the Windows Startup folder:

```text
C:\xampp\htdocs\library\scripts\reconnect-library-desktop.ps1
```

Startup folder:

```text
shell:startup
```

If you prefer a normal desktop shortcut instead of auto-start, use:

```text
scripts\create-reconnect-desktop-shortcut.ps1
```

## Optional interface pinning

If your machine has multiple adapters, you can force a specific one:

```powershell
powershell -ExecutionPolicy Bypass -File C:\xampp\htdocs\library\scripts\auto-config-xampp.ps1 -PreferredInterfaceAlias "Wi-Fi" -RestartApache
```

## Important limitation

This script can keep Laravel and Apache aligned with the current IP, and it can regenerate the HTTPS leaf certificate automatically.

Phone camera scanning requires a secure browser context:

- `https://...` with a trusted certificate, or
- `http://localhost`

If your IP changes often, the script regenerates the server certificate for the new IP. You still need to trust the local CA certificate on your phone once:

- `storage\certs\ca\library-local-ca.crt.pem`

For best long-term stability, the better setup is still:

- use a stable hostname instead of a raw IP, and
- issue/trust a certificate for that hostname.

## Artisan auto-start

The startup `.cmd` now also runs:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

If something is already listening on that port, the script skips starting a duplicate process.
