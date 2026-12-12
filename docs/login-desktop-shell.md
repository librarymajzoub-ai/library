# Login Desktop Shell

This creates a visible Windows app-style window for the Laravel login page without rebuilding the full app.

## What it does

- Opens the current Laravel `APP_URL/login`
- Uses Google Chrome in `--app` mode
- Keeps a separate local profile for the desktop shell
- Creates a desktop shortcut named `Library Login`

## Files

- Launcher: `scripts/open-login-desktop.ps1`
- Shortcut creator: `scripts/create-login-desktop-shortcut.ps1`

## Run manually

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\open-login-desktop.ps1
```

## Create desktop shortcut

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\create-login-desktop-shortcut.ps1
```
