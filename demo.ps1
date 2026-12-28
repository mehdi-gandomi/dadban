param([ValidateSet('', 'start', 'link', 'stop', 'full', 'full-link', 'full-stop')][string]$Action = 'start')
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
$config = 'rag/storage/logs/preview.env'
if ($Action -eq 'stop') {
    docker stop dadban-preview-tunnel-1 dadban-preview-gate-1 dadban-preview-preview-1
    exit $LASTEXITCODE
}
if ($Action -eq 'full-stop') {
    docker stop dadban-full-tunnel-1 dadban-full-fullgate-1 dadban-full-fullweb-1
    exit $LASTEXITCODE
}
function New-PreviewRandomValue {
    $bytes = New-Object byte[] 32
    $generator = [Security.Cryptography.RandomNumberGenerator]::Create()
    try { $generator.GetBytes($bytes) } finally { $generator.Dispose() }
    return $bytes
}
$full = $Action -like 'full*'
$tunnel = 'dadban-preview-tunnel-1'
if ($full) {
    $tunnel = 'dadban-full-tunnel-1'
    $folder = Join-Path $env:LOCALAPPDATA 'Dadban'
    $config = Join-Path $folder 'full.env'
    $account = Join-Path $folder 'customer.txt'
    if ($Action -eq 'full') {
        if (!(Test-Path rag/.env)) { throw 'Missing rag/.env' }
        if (!(Test-Path voice/tinyasr/models/en-fa.tzf.gz)) {
            & ./voice/download-tinyasr.ps1
            Set-Location $PSScriptRoot
        }
        if (!(Test-Path rag/public/build/manifest.json)) {
            cmd.exe /d /c "cd rag && npm ci && npm run build"
            if ($LASTEXITCODE) { throw 'Asset build failed.' }
        }
        if (!(Test-Path $config)) {
            New-Item -ItemType Directory -Force $folder | Out-Null
            $slug = 'preview-' + [guid]::NewGuid().ToString('N').Substring(0,16)
            $pass = [BitConverter]::ToString((New-PreviewRandomValue)).Replace('-','').ToLowerInvariant()
            $password = [Convert]::ToBase64String((New-PreviewRandomValue))
            Set-Content $account -Encoding ASCII -Value @("Email: $slug@example.test", "Password: $password")
            Set-Content $config -Encoding ASCII -Value @("FULL_SLUG=$slug", "FULL_PASS=$pass")
        }
        $password = ((Get-Content $account)[1] -replace '^Password: ','')
        docker compose -p rag-ai -f docker-compose.yml -f docker-compose.dev.yml --profile voice up -d --no-recreate --wait db redis app queue scheduler reverb tinyasr
        if ($LASTEXITCODE) { throw 'Check the main stack and TinyASR.' }
        $compose = @('compose','-p','dadban-full','-f','docker-compose.full.yml')
        if (Test-Path .env) { $compose += @('--env-file','.env') }
        $compose += @('--env-file',$config)
        docker @compose up -d --wait fullweb
        if ($LASTEXITCODE) { throw 'Full web startup failed.' }
        @{password=$password} | ConvertTo-Json -Compress | docker @compose exec -T fullweb php docker/demo/workspace.php
        if ($LASTEXITCODE) { throw 'Workspace setup failed.' }
        docker @compose up -d fullgate tunnel
        if ($LASTEXITCODE) { throw 'Public gateway startup failed.' }
    }
    $token = (ConvertFrom-StringData (Get-Content $config -Raw)).FULL_PASS
} elseif ($Action -ne 'link') {
    if (!(Test-Path rag/.env)) { throw 'Configure AVALAI_API_KEY in rag/.env first.' }
    if (!(Test-Path voice/tinyasr/models/en-fa.tzf.gz)) {
        & ./voice/download-tinyasr.ps1
        Set-Location $PSScriptRoot
    }
    if (!(Test-Path $config)) {
        New-Item -ItemType Directory -Force rag/storage/logs | Out-Null
        $lines = @('DEMO_APP_KEY=base64:' + [Convert]::ToBase64String((New-PreviewRandomValue)))
        foreach ($name in 'DEMO_PUBLIC_KEY','DEMO_TOKEN','DEMO_SOCKET_SECRET') {
            $lines += "$name=" + [BitConverter]::ToString((New-PreviewRandomValue)).Replace('-','').ToLowerInvariant()
        }
        Set-Content -LiteralPath $config -Value $lines -Encoding ASCII
    }
    docker compose -p rag-ai -f docker-compose.yml -f docker-compose.dev.yml --profile voice up -d --no-deps --no-recreate --wait tinyasr
    if ($LASTEXITCODE) { throw 'TinyASR failed to start. Check Docker and model files.' }
    docker compose --env-file rag/.env --env-file $config -f docker-compose.demo.yml -p dadban-preview --profile share up -d --no-recreate
    if ($LASTEXITCODE) { throw 'Demo startup failed.' }
}
if (!$full) { $token = (ConvertFrom-StringData (Get-Content $config -Raw)).DEMO_TOKEN }
if ($token -notmatch '^[a-f0-9]{48,64}$') { throw 'Invalid demo token.' }
$since = docker inspect --format '{{.State.StartedAt}}' $tunnel
if ($LASTEXITCODE -or (docker inspect --format '{{.State.Running}}' $tunnel) -ne 'true') { throw 'Start the requested demo first.' }
for ($i=0; $i -lt 20; $i++) {
    $logs = cmd.exe /d /c "docker logs --since $since $tunnel 2>&1"
    $origin = [regex]::Match(($logs -join ' '), 'https://[a-z0-9-]+[.]trycloudflare[.]com').Value
    if ($origin) {
        $address = "$origin/visit/$token"
        try {
            $page = Invoke-WebRequest -UseBasicParsing -Uri $address -TimeoutSec 8
            if ($page.StatusCode -eq 200 -and (($full -and $page.Content.Contains('/widget.js')) -or (!$full -and $page.Content.Contains('window.chatConfig')))) {
                if ($full) { Write-Host "Customer account for /admin: $account" }
                Write-Host "Private demo link (keep Docker running):"
                Write-Host $address -ForegroundColor Green
                exit 0
            }
        } catch { }
    }
    Start-Sleep 3
}
throw 'The public widget is not responding. Check the network and retry demo.cmd link.'
