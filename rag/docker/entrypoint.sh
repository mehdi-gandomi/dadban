#!/bin/sh
set -e
cd /var/www/html
# Stale package-discovery cache from the host (bind mount / copied tree) can
# reference dev-only providers such as Laravel Boost, which is absent from
# the --no-dev vendor in this image: "Class Laravel\Boost\... not found"
# crash-looped every service. Drop the discovery cache; Laravel regenerates
# it from the vendor actually present. The config/route/event caches go too:
# a host config cache pins the non-Docker values (DB_CONNECTION=sqlite,
# SESSION_DRIVER=database) and ignores the compose environment entirely,
# which surfaced as a 500 "Database file .../database.sqlite does not exist"
# on the sessions table while Postgres and Redis were healthy.
rm -f bootstrap/cache/packages.php bootstrap/cache/services.php \
  bootstrap/cache/config.php bootstrap/cache/routes-v7.php \
  bootstrap/cache/events.php
if [ ! -f .env ]; then cp .env.example .env; fi
if ! grep -q '^APP_KEY=base64:' .env; then php artisan key:generate --force; fi
mkdir -p database/sqlite-data storage/logs
# Dev bind mount (docker-compose.dev.yml) can hide the image vendor/ behind
# an empty named volume; install dependencies once into that volume. The
# volume also survives image rebuilds, so reinstall when composer.lock
# changes instead of silently running stale dependencies.
lock_hash="$(md5sum composer.lock 2>/dev/null | cut -d' ' -f1)"
# Only in dev (DADBAN_DEV=1 from docker-compose.dev.yml): the production
# image vendor is --no-dev and must not be reinstalled on first boot.
if [ ! -f vendor/autoload.php ] || { [ "$DADBAN_DEV" = "1" ] && [ "$(cat vendor/.dadban-lock-hash 2>/dev/null)" != "$lock_hash" ]; }; then
  composer install --no-interaction --prefer-dist
  printf '%s' "$lock_hash" > vendor/.dadban-lock-hash
fi
# The SQLite file lives in database/sqlite-data (the dadban-db volume).
# database/ itself must stay code (migrations/factories/seeders) from the
# image or the dev bind mount; a volume over it hid new migrations.
if [ "$DB_CONNECTION" = "sqlite" ]; then
  touch database/sqlite-data/database.sqlite
elif [ -f database/sqlite-data/database.sqlite ]; then
  # Keep the old SQLite database as a dated backup instead of deleting it,
  # so switching back to SQLite stays possible (see docs/local-run.md).
  bak="database/sqlite-data/database.sqlite.bak-$(date +%Y%m%d)"
  if [ ! -f "$bak" ]; then mv database/sqlite-data/database.sqlite "$bak"; fi
fi
# Workers must not touch the schema before app has migrated (a missing
# index_error column crash-looped queue). Wait until no migration is pending.
if [ "$1" != "app" ]; then
  i=0
  while php artisan migrate:status 2>/dev/null | grep -qi pending; do
    i=$((i+1))
    if [ "$i" -gt 60 ]; then echo "Schema not ready: migrations still pending after 120s; check app logs." >&2; break; fi
    echo "Waiting for database migrations (app service)..."
    sleep 2
  done
fi
case "$1" in
  app)
    php artisan migrate --force
    # --no-reload is load-bearing, not cosmetic: with .env watching on,
    # Laravel 13's ServeCommand strips the compose `environment:` variables
    # (DB_CONNECTION=pgsql, SESSION_DRIVER/CACHE_STORE/QUEUE_CONNECTION=redis)
    # from the web server process, so web requests fall back to rag/.env
    # (sqlite + database sessions) while CLI/workers use Postgres/Redis.
    # Trade-off: editing rag/.env needs a container restart to take effect.
    exec php artisan serve --host=0.0.0.0 --port=8077 --no-reload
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
