#!/bin/sh
set -e
cd /var/www/html
if [ ! -f .env ]; then cp .env.example .env; fi
if ! grep -q '^APP_KEY=base64:' .env; then php artisan key:generate --force; fi
mkdir -p database storage/logs
if [ "$DB_CONNECTION" = "sqlite" ]; then touch database/database.sqlite; fi
case "$1" in
  app)
    php artisan migrate --force
    exec php artisan serve --host=0.0.0.0 --port=8077
    ;;
  queue)
    exec php artisan queue:work --sleep=1 --tries=1 --timeout=75
    ;;
  reverb)
    exec php artisan reverb:start --host=0.0.0.0 --port=8087
    ;;
  scheduler)
    exec php artisan schedule:work
    ;;
  *)
    exec "$@"
    ;;
esac
