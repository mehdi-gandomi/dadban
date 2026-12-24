@echo off
chcp 65001 >nul
setlocal
rem Dadban - install LightRAG server in its own venv (Python 3.12)
rem Run from the repo root:  webui\lightrag\install-lightrag.cmd
cd /d "%~dp0"

where py >nul 2>nul
if errorlevel 1 (
  echo Python launcher ^(py^) not found. Install Python 3.12 first.
  pause
  exit /b 1
)

if not exist ".venv\Scripts\python.exe" (
  echo Creating venv with Python 3.12 ...
  py -3.12 -m venv .venv
  if errorlevel 1 goto :fail
)

echo Upgrading pip ...
".venv\Scripts\python.exe" -m pip install --upgrade pip
if errorlevel 1 goto :fail

echo Installing lightrag-hku[api] ...
".venv\Scripts\python.exe" -m pip install "lightrag-hku[api]"
if errorlevel 1 goto :fail

if not exist ".env" (
  copy ".env.example" ".env" >nul
  echo.
  echo Created .env from .env.example
  echo EDIT .env NOW: choose the LLM + embedding provider and put your API key.
  echo Also set LIGHTRAG_API_KEY to a long random value, and use the SAME
  echo value for the tool bridge ^(webui tool^) environment.
) else (
  echo .env already exists, left untouched.
)

if not exist "rag_storage" mkdir "rag_storage"
if not exist "inputs" mkdir "inputs"

echo.
echo Done. Next: edit .env, then run start-lightrag.cmd
pause
exit /b 0

:fail
echo.
echo Install failed. Check the error above and your internet connection.
pause
exit /b 1
