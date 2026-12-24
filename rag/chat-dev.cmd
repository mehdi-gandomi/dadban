@echo off
cd /d "%~dp0"
call node_modules\.bin\concurrently.cmd -k -n web,reverb,queue "php artisan serve --host=127.0.0.1 --port=8077" "php artisan reverb:start --host=127.0.0.1 --port=8087" "php artisan queue:work --sleep=1 --tries=1 --timeout=75"
