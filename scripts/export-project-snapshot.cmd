@echo off
setlocal
set "SCRIPT_DIR=%~dp0"
set "PS_SCRIPT=%SCRIPT_DIR%export-project-snapshot.ps1"

powershell -ExecutionPolicy Bypass -File "%PS_SCRIPT%"
endlocal
