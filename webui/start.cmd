@echo off
setlocal
cd /d "%~dp0"
set "DATA_DIR=%CD%\data"
set "HF_HOME=%DATA_DIR%\huggingface"
set "OFFLINE_MODE=true"
set "HF_HUB_OFFLINE=1"
set "ENABLE_VERSION_UPDATE_CHECK=false"
set "ENABLE_SIGNUP=true"
set "ENABLE_API_KEYS=true"
set "ENABLE_API_KEYS_ENDPOINT_RESTRICTIONS=true"
set "API_KEYS_ALLOWED_ENDPOINTS=/api/chat/completions,/api/models"
set "ENABLE_OLLAMA_API=false"
set "ENABLE_OPENAI_API=true"
set "DO_NOT_TRACK=true"
set "ANONYMIZED_TELEMETRY=false"
rem Socket.IO checks the browser Origin exactly: opening the UI as
rem localhost while only 127.0.0.1 is allowed makes every polling POST
rem fail with 400 and the UI loops on "Connection lost. Reconnecting...".
rem Allow both loopback spellings (semicolon-separated).
set "CORS_ALLOW_ORIGIN=http://localhost:3090;http://127.0.0.1:3090"
set "WEBUI_URL=http://localhost:3090"
set "ENABLE_WEBSOCKET_SUPPORT=true"
set "PYTHONUTF8=1"
.venv\Scripts\open-webui.exe serve --host 127.0.0.1 --port 3090
