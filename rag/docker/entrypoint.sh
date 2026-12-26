#!/bin/sh
set -e
cd /var/www/html
# Stale package-discovery cache from the host (bind mount / copied tree) can
# reference dev-only providers such as Laravel Boost, which is absent from
# the --no-dev vendor in this image: "Class Laravel\Boost\... not found"
# crash-looped every service. Drop the discovery cache; Laravel regenerates
# it from the vendor actually present.
rm -f bootstrap/cache/packages.php bootstrap/cache/services.php
if [ ! -f .env ]; then cp .env.example .env; fi
if ! grep -q '^APP_KEY=base64:' .env; then php artisan key:generate --force; fi
mkdir -p database storage/logs
# Dev bind mount (docker-compose.dev.yml) can hide the image vendor/ behind
# an empty named volume; install dependencies once into that volume.
if [ ! -f vendor/autoload.php ]; then composer install --no-interaction --prefer-dist; fi
if [ "$DB_CONNECTION" = "sqlite" ]; then
  touch database/database.sqlite
elif [ -f database/database.sqlite ]; then
  # Keep the old SQLite database as a dated backup instead of deleting it,
  # so switching back to SQLite stays possible (see docs/local-run.md).
  bak="database/database.sqlite.bak-$(date +%Y%m%d)"
  if [ ! -f "$bak" ]; then mv database/database.sqlite "$bak"; fi
fi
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
