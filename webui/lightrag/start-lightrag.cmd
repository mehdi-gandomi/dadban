@echo off
chcp 65001 >nul
setlocal
rem Dadban - start LightRAG server on 127.0.0.1:9621
cd /d "%~dp0"

if not exist ".venv\Scripts\lightrag-server.exe" (
  echo LightRAG is not installed yet. Run install-lightrag.cmd first.
  pause
  exit /b 1
)
if not exist ".env" (
  echo .env is missing. Copy .env.example to .env and fill it first.
  pause
  exit /b 1
)

echo LightRAG: http://127.0.0.1:9621  ^(WebUI: /webui , API docs: /docs^)
".venv\Scripts\lightrag-server.exe"
pause
