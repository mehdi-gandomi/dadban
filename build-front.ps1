# Optional manual frontend rebuild (Vite manifest), no image rebuild.
# Normally unnecessary: the vite service rebuilds automatically on
# startup after a pull when front sources changed.
# Usage from the repo root on Windows:  .\build-front.ps1
$ErrorActionPreference = "Stop"
Set-Location $PSScriptRoot
docker compose -f docker-compose.yml -f docker-compose.dev.yml run --rm --no-deps vite sh docker/vite-build.sh
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
Write-Host "Done. Refresh the page with Ctrl+F5."
