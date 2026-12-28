# Dadban one-click tests (Windows PowerShell)
$ErrorActionPreference = "Stop"
$Root = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location (Join-Path $Root "rag")
php vendor/bin/pest --compact
if ($LASTEXITCODE) { exit $LASTEXITCODE }
node --test tests/js/widget.test.mjs
if ($LASTEXITCODE) { exit $LASTEXITCODE }
if (Get-Command python -ErrorAction SilentlyContinue) {
    python (Join-Path $Root "voice\test_gateway.py")
    if ($LASTEXITCODE) { exit $LASTEXITCODE }
}
Write-Host "Manual checklist: docs/local-run.md" -ForegroundColor Cyan
