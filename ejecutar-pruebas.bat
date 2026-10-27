@echo off
setlocal
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0ejecutar-pruebas.ps1"
exit /b %ERRORLEVEL%
