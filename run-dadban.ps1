# Dadban one-click local run (Windows PowerShell)
# Usage:  powershell -ExecutionPolicy Bypass -File .\run-dadban.ps1
#         .\run-dadban.ps1 -SkipTests
param([switch]$SkipTests)
$ErrorActionPreference = "Stop"
$Root = Split-Path -Parent $MyInvocation.MyCommand.Path
$Rag = Join-Path $Root "rag"
Set-Location $Root

function Need($cmd, $hint) {
    if (-not (Get-Command $cmd -ErrorAction SilentlyContinue)) {
        Write-Host "Missing: $cmd - $hint" -ForegroundColor Red
        return $false
    }
    return $true
}
$ok = $true
$ok = (Need "php" "Install PHP 8.4 and add it to PATH") -and $ok
$ok = (Need "composer" "Install Composer from getcomposer.org") -and $ok
$ok = (Need "node" "Install Node.js 22+") -and $ok
$ok = (Need "npm" "Comes with Node.js") -and $ok
if (-not $ok) { Write-Host "Fix the missing tools, or use Docker: docker compose up --build" -ForegroundColor Yellow; exit 1 }
php -v | Select-Object -First 1

Set-Location $Rag
if (-not (Test-Path ".env")) {
    Copy-Item ".env.example" ".env"
    Write-Host "Created rag/.env from example. Put your AVALAI_API_KEY in it (never in chat/Git)." -ForegroundColor Yellow
}
# Fill only blank Reverb values for local development. Never overwrite an existing key.
$envPath = Join-Path $Rag ".env"
$content = [IO.File]::ReadAllText($envPath)
foreach ($key in @('REVERB_APP_KEY', 'REVERB_APP_SECRET')) {
    $pattern = "(?m)^$key=[ \t]*(?=\r?" + '$)'
    if ($content -match $pattern) {
        $bytes = New-Object byte[] 32
        $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
        try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
        $value = [BitConverter]::ToString($bytes).Replace("-", "").ToLowerInvariant()
        $content = $content -replace $pattern, "$key=$value"
    }
}
[IO.File]::WriteAllText($envPath, $content, [Text.UTF8Encoding]::new($false))
cmd.exe /d /c "composer install"
if ($LASTEXITCODE) { exit $LASTEXITCODE }
if (-not (Select-String -Path ".env" -Pattern "^APP_KEY=base64:" -Quiet)) { php artisan key:generate }
if (-not (Test-Path "database\database.sqlite")) { New-Item -ItemType File "database\database.sqlite" | Out-Null }
php artisan migrate --force
if ($LASTEXITCODE) { exit $LASTEXITCODE }
cmd.exe /d /c "npm install && npm run build"
if ($LASTEXITCODE) { exit $LASTEXITCODE }
if (-not $SkipTests) {
    & (Join-Path $Root "test-dadban.ps1")
    if ($LASTEXITCODE) { exit $LASTEXITCODE }
}

Write-Host ""
Write-Host "Starting Dadban: http://localhost:8077  (Reverb: 127.0.0.1:8087)" -ForegroundColor Green
Start-Process "http://localhost:8077"
& "$Rag\chat-dev.cmd"
