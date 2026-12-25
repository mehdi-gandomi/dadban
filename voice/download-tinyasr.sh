#!/usr/bin/env bash
# Download TinyASR (GPL-3.0-or-later) WASM runtime + Persian model + VAD.
# Files land in voice/tinyasr/ and are never committed to Git.
set -euo pipefail
cd "$(dirname "$0")"
mkdir -p tinyasr/models
MODEL="${TINYASR_MODEL:-en-fa}"   # en-fa (default) | fa | shenava-rizeh
curl -fL -o tinyasr/tinyasr.wasm \
  https://raw.githubusercontent.com/dkaraush/tinyasr/main/web/tinyasr.wasm
curl -fL -o tinyasr/models/silero_vad.onnx.gz \
  https://huggingface.co/TelegramMessenger/TinyASR/resolve/main/models/silero_vad.onnx.gz
if [ "$MODEL" = "shenava-rizeh" ]; then
  curl -fL -o tinyasr/models/shenava-rizeh.tzf \
    https://huggingface.co/Reza2kn/Shenava-Rizeh-v1.6/resolve/main/shenava-rizeh-v1.6.tzf
else
  curl -fL -o "tinyasr/models/${MODEL}.tzf.gz" \
    "https://huggingface.co/TelegramMessenger/TinyASR/resolve/main/models/${MODEL}.tzf.gz"
fi
echo "TinyASR ready in voice/tinyasr (model: $MODEL)"
echo "Start:  TINYASR_MODEL=$MODEL node voice/tinyasr_server.mjs"
