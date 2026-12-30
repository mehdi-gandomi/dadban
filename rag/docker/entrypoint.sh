#!/bin/sh
set -e
cd /var/www/html
# Knowledge uploads promise up to 20 files x 10MB, but the php:8.4-cli
# defaults (upload_max_filesize=2M, post_max_size=8M) rejected real law
# PDFs before Livewire validation ran ("بارگذاری files.0 ناموفق بود").
# The Dockerfile bakes the same ini into the image; writing it here too
# makes the fix apply on a plain dev `up` (bind-mounted entrypoint),
# without waiting for an image rebuild.
mkdir -p /usr/local/etc/php/conf.d 2>/dev/null || true
printf 'upload_max_filesize=210M\npost_max_size=460M\nmemory_limit=512M\n' \
  > /usr/local/etc/php/conf.d/dadban-uploads.ini 2>/dev/null || true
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
# Reverb refuses every widget connection when REVERB_APP_KEY/SECRET are
# blank (the .env.example ships them empty), and the header then sits on
# "reconnecting" forever. In dev the source tree is bind-mounted and shared
# by app/queue/reverb/scheduler, so only app fills blank values once (never
# overwriting existing ones) and the other services wait for them. The
# values are exported too: compose env_file snapshots the blank values at
# container creation, and Laravel will not override an existing empty
# variable from the updated .env file. Production keeps its own keys in
# rag/.env on the server (docs/deployment-fa.md); nothing is generated
# there because each container would invent a different pair.
reverb_env_ready() {
  grep -Eq '^REVERB_APP_KEY=.+' .env && grep -Eq '^REVERB_APP_SECRET=.+' .env
}
if [ "$DADBAN_DEV" = "1" ]; then
  if [ "$1" = "app" ]; then
    if ! reverb_env_ready; then
      php -r '
        $path = ".env";
        $content = file_get_contents($path);
        foreach (["REVERB_APP_KEY", "REVERB_APP_SECRET"] as $name) {
            if (preg_match("/^".$name."=.+$/m", $content)) continue;
            $value = bin2hex(random_bytes(32));
            if (preg_match("/^".$name."=.*$/m", $content)) {
                $content = preg_replace("/^".$name."=.*$/m", $name."=".$value, $content, 1);
            } else {
                $content = rtrim($content, "\r\n")."\n".$name."=".$value."\n";
            }
        }
        file_put_contents($path, $content);
      '
      echo "Generated local Reverb key/secret in rag/.env (dev only)."
    fi
  else
    i=0
    until reverb_env_ready; do
      i=$((i+1))
      if [ "$i" -gt 60 ]; then echo "Reverb key/secret still blank after 120s; start the app service first." >&2; break; fi
      if [ $((i % 15)) -eq 1 ]; then echo "Waiting for app service to generate local Reverb key/secret..."; fi
      sleep 2
    done
  fi
  if reverb_env_ready; then
    REVERB_APP_KEY="$(sed -n 's/^REVERB_APP_KEY=//p' .env | head -n 1)"
    REVERB_APP_SECRET="$(sed -n 's/^REVERB_APP_SECRET=//p' .env | head -n 1)"
    export REVERB_APP_KEY REVERB_APP_SECRET
  fi
fi
mkdir -p database/sqlite-data storage/logs vendor
# Dev bind mount hides the image public/build behind the host tree; if the
# host never ran `npm run build`, every @vite page (widget) 500s with
# "Vite manifest not found". Restore the image build kept outside the bind
# mount. A host build, when present, always wins (npm run dev workflow).
if [ ! -f public/build/manifest.json ] && [ -f /opt/dadban-public-build/manifest.json ]; then
  mkdir -p public/build
  cp -a /opt/dadban-public-build/. public/build/ 2>/dev/null || true
fi
# Dev bind mount (docker-compose.dev.yml) can hide the image vendor/ behind
# an empty named volume shared by app/queue/reverb/scheduler. When every
# service ran `composer install` at once into that shared volume, the four
# concurrent installs corrupted each other's downloads ("The downloaded
# archive ... is truncated or corrupt") and also pulled in dev-only
# packages (sebastian/* from PHPUnit). So: ONLY the app service installs,
# under an flock, with --no-dev unless DADBAN_COMPOSER_DEV=1 is set
# explicitly; the other services wait for the marker file that app writes
# when vendor matches composer.lock. The volume survives image rebuilds,
# so a changed lock (or a changed dev/no-dev mode) reinstalls instead of
# silently running stale dependencies. In production the image vendor is
# already --no-dev, so an existing autoloader is ready as-is.
lock_hash="$(md5sum composer.lock 2>/dev/null | cut -d' ' -f1)"
if [ "$DADBAN_COMPOSER_DEV" = "1" ]; then
  composer_mode="dev"; composer_dev_flag=""
else
  composer_mode="no-dev"; composer_dev_flag="--no-dev"
fi
vendor_marker="$lock_hash:$composer_mode"
# Persistent cache (named volume in dev) so retries and reinstalls reuse
# already-downloaded archives instead of fetching them again.
export COMPOSER_CACHE_DIR="${COMPOSER_CACHE_DIR:-/tmp/composer-cache}"
export COMPOSER_PROCESS_TIMEOUT="${COMPOSER_PROCESS_TIMEOUT:-600}"
mkdir -p "$COMPOSER_CACHE_DIR"
vendor_needs_install() {
  [ ! -f vendor/autoload.php ] && return 0
  [ "$DADBAN_DEV" = "1" ] && [ "$(cat vendor/.dadban-lock-hash 2>/dev/null)" != "$vendor_marker" ] && return 0
  return 1
}
vendor_ready() {
  [ -f vendor/autoload.php ] || return 1
  [ -f vendor/.dadban-installing ] && return 1
  if [ "$DADBAN_DEV" = "1" ]; then
    [ "$(cat vendor/.dadban-lock-hash 2>/dev/null)" = "$vendor_marker" ] || return 1
  fi
  return 0
}
if [ "$1" = "app" ]; then
  if vendor_needs_install; then
    # flock serializes even duplicate app containers; the marker is only
    # written after a successful install, so a killed install retries
    # cleanly on the next start (cache makes the retry cheap).
    exec 9>vendor/.dadban-install.lock
    if command -v flock >/dev/null 2>&1; then flock 9; fi
    if vendor_needs_install; then
      touch vendor/.dadban-installing
      attempt=1
      until composer install --no-interaction --prefer-dist $composer_dev_flag; do
        if [ "$attempt" -ge 3 ]; then
          rm -f vendor/.dadban-installing
          echo "composer install failed after $attempt attempts; check network and app logs." >&2
          exit 1
        fi
        echo "composer install attempt $attempt failed (truncated download?); retrying with cache..."
        attempt=$((attempt+1))
        sleep 5
      done
      printf '%s' "$vendor_marker" > vendor/.dadban-lock-hash.tmp
      mv vendor/.dadban-lock-hash.tmp vendor/.dadban-lock-hash
      rm -f vendor/.dadban-installing
    fi
    exec 9>&-
  else
    # Marker already matches: a leftover flag is from an install that was
    # killed after writing the marker; clear it so waiters are not stuck.
    rm -f vendor/.dadban-installing
  fi
else
  # queue/reverb/scheduler never install: they wait for app to finish.
  i=0
  until vendor_ready; do
    i=$((i+1))
    if [ "$i" -gt 900 ]; then
      echo "vendor not ready after 1800s; start the app service first so it can install dependencies." >&2
      exit 1
    fi
    if [ $((i % 15)) -eq 1 ]; then echo "Waiting for app service to install Composer dependencies..."; fi
    sleep 2
  done
fi
# Only app generates the key in dev (shared bind-mounted .env); in
# production each container has its own filesystem and generates its own
# if no key was provided.
if { [ "$DADBAN_DEV" != "1" ] || [ "$1" = "app" ]; } && ! grep -q '^APP_KEY=base64:' .env; then
  php artisan key:generate --force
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
    # Worker timeout must exceed the IndexSource job timeout (3600s default,
    # config/legal.php indexing.timeout) or large PDFs are killed mid-embed.
    exec php artisan queue:work --sleep=1 --tries=3 --timeout=3660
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
