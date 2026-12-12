@echo off
setlocal
set "SCRIPT_DIR=%~dp0"
set "PS_SCRIPT=%SCRIPT_DIR%setup-project.ps1"

powershell -ExecutionPolicy Bypass -File "%PS_SCRIPT%" -RestartApache -OpenBrowser
endlocal
