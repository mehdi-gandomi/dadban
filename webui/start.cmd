@echo off
setlocal
cd /d "%~dp0"
set "DATA_DIR=%CD%\data"
set "HF_HOME=%DATA_DIR%\huggingface"
rem Offline protections: no update checks, no Hugging Face / pip downloads.
rem External model APIs (AvalAI below) still work in OFFLINE_MODE.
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

rem --- AvalAI connection + embeddings -------------------------------------
rem The default SentenceTransformers embedding model
rem (sentence-transformers/all-MiniLM-L6-v2) is not cached locally and
rem OFFLINE_MODE blocks downloading it, which used to log
rem "Error loading SentenceTransformer / LocalEntryNotFoundError" and break
rem Knowledge uploads. Embed through AvalAI instead (same provider/model
rem as dadban itself); no Hugging Face download is needed.
rem Key source, in order: AVALAI_API_KEY already in the environment, else
rem AVALAI_API_KEY from ..\rag\.env (never hardcode a key in this file).
if not defined AVALAI_API_KEY if exist "..\rag\.env" for /f "usebackq tokens=1,* delims==" %%A in ("..\rag\.env") do if /i "%%A"=="AVALAI_API_KEY" set "AVALAI_API_KEY=%%B"
if defined AVALAI_API_KEY set "AVALAI_API_KEY=%AVALAI_API_KEY:"=%"
if not defined AVALAI_API_KEY echo [dadban] WARNING: AVALAI_API_KEY not found in environment or ..\rag\.env - chat models and Knowledge embedding will fail until it is set there.
set "OPENAI_API_BASE_URL=https://api.avalai.ir/v1"
set "OPENAI_API_KEY=%AVALAI_API_KEY%"
set "EMBEDDING_ENGINE=openai"
set "EMBEDDING_MODEL=text-embedding-3-small"
set "EMBEDDING_OPENAI_API_BASE_URL=https://api.avalai.ir/v1"
set "EMBEDDING_OPENAI_API_KEY=%AVALAI_API_KEY%"
set "EMBEDDING_BATCH_SIZE=32"
set "EMBEDDING_CONCURRENT_REQUESTS=4"
rem RAG_* aliases (same settings, older names still honoured by 0.14.x).
set "RAG_EMBEDDING_ENGINE=openai"
set "RAG_EMBEDDING_MODEL=text-embedding-3-small"
set "RAG_OPENAI_API_BASE_URL=https://api.avalai.ir/v1"
set "RAG_OPENAI_API_KEY=%AVALAI_API_KEY%"
rem ConfigVar settings are saved to the DB on first start and then win over
rem env vars, so an existing install would keep the broken local embedding
rem engine. Env must win on every start for this launcher; trade-off:
rem changes made in Open WebUI Settings last only until restart (accounts,
rem chats, Knowledge and custom models in the DB are unaffected).
set "ENABLE_PERSISTENT_CONFIG=false"

echo [dadban] Embedding engine: %EMBEDDING_ENGINE% / model: %EMBEDDING_MODEL% (AvalAI)
if defined AVALAI_API_KEY (echo [dadban] AVALAI_API_KEY: found) else (echo [dadban] AVALAI_API_KEY: NOT FOUND)
rem Bind 0.0.0.0 (not 127.0.0.1): dadban runs in Docker and reaches this
rem process via host.docker.internal:3090, which arrives on the host
rem gateway interface - a loopback-only bind refuses it (cURL error 7 in
rem the panel). SECURITY: 0.0.0.0 also exposes Open WebUI to your LAN;
rem keep WEBUI_AUTH on, use a strong admin password, and allow port 3090
rem in Windows Firewall for Private networks only (never Public).
echo [dadban] Open WebUI on http://localhost:3090 (bound 0.0.0.0 so Docker can reach it via host.docker.internal)
.venv\Scripts\open-webui.exe serve --host 0.0.0.0 --port 3090
