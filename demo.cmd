@echo off
setlocal
cd /d "%~dp0"
set "action=%~1"
if not defined action set "action=start"
where pwsh.exe >nul 2>&1
if errorlevel 1 (
    powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0demo.ps1" "%action%"
) else (
    pwsh.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0demo.ps1" "%action%"
)
set "result=%errorlevel%"
if "%~1"=="" pause
exit /b %result%
