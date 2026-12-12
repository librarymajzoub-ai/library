@echo off
setlocal
set SCRIPT_DIR=%~dp0
if exist C:\Python313\pythonw.exe (
    start "" C:\Python313\pythonw.exe "%SCRIPT_DIR%book_importer_app.py" --state "%SCRIPT_DIR%manual-state.json"
) else if exist "%LOCALAPPDATA%\Programs\Python\Python313\pythonw.exe" (
    start "" "%LOCALAPPDATA%\Programs\Python\Python313\pythonw.exe" "%SCRIPT_DIR%book_importer_app.py" --state "%SCRIPT_DIR%manual-state.json"
) else (
    start "" python "%SCRIPT_DIR%book_importer_app.py" --state "%SCRIPT_DIR%manual-state.json"
)
