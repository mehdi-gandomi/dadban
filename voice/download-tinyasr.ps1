# Download TinyASR (GPL-3.0-or-later) WASM runtime + Persian model + VAD.
# Files land in voice\tinyasr\ and are never committed to Git.
$ErrorActionPreference = "Stop"
Set-Location $PSScriptRoot
New-Item -ItemType Directory -Force tinyasr\models | Out-Null
$Model = if ($env:TINYASR_MODEL) { $env:TINYASR_MODEL } else { "en-fa" }  # en-fa | fa | shenava-rizeh
Invoke-WebRequest "https://raw.githubusercontent.com/dkaraush/tinyasr/main/web/tinyasr.wasm" -OutFile tinyasr\tinyasr.wasm
Invoke-WebRequest "https://huggingface.co/TelegramMessenger/TinyASR/resolve/main/models/silero_vad.onnx.gz" -OutFile tinyasr\models\silero_vad.onnx.gz
if ($Model -eq "shenava-rizeh") {
    Invoke-WebRequest "https://huggingface.co/Reza2kn/Shenava-Rizeh-v1.6/resolve/main/shenava-rizeh-v1.6.tzf" -OutFile tinyasr\models\shenava-rizeh.tzf
} else {
    Invoke-WebRequest "https://huggingface.co/TelegramMessenger/TinyASR/resolve/main/models/$Model.tzf.gz" -OutFile "tinyasr\models\$Model.tzf.gz"
}
Write-Host "TinyASR ready in voice\tinyasr (model: $Model)"
Write-Host "Start:  `$env:TINYASR_MODEL='$Model'; node voice\tinyasr_server.mjs"
