@echo off
cd /d "%~dp0"
if not exist tool.key .venv\Scripts\python.exe -c "import secrets,pathlib; pathlib.Path('tool.key').write_text(secrets.token_hex(32))"
.venv\Scripts\python.exe -m uvicorn light_tool:app --host 127.0.0.1 --port 3091
