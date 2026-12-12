@echo off
setlocal
set "SCRIPT_DIR=%~dp0"
set "PROJECT_ROOT=C:\xampp\htdocs\library"
set "PS_SCRIPT=%SCRIPT_DIR%auto-config-xampp.ps1"

if not exist "%PS_SCRIPT%" set "PS_SCRIPT=%PROJECT_ROOT%\scripts\auto-config-xampp.ps1"

powershell -ExecutionPolicy Bypass -File "%PS_SCRIPT%" -ProjectRoot "%PROJECT_ROOT%" -PreferredInterfaceAlias "Wi-Fi" -RestartApache -StartArtisanServe -ArtisanHost "127.0.0.1" -ArtisanPort 8000 -OpenBrowser
endlocal
