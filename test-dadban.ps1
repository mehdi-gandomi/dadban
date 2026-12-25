# Dadban one-click tests (Windows PowerShell)
$ErrorActionPreference = "Continue"
$Root = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location (Join-Path $Root "rag")
php artisan test
if (Get-Command python -ErrorAction SilentlyContinue) {
    python (Join-Path $Root "voice\test_gateway.py")
}
Write-Host "Manual checklist: docs/local-run.md" -ForegroundColor Cyan
