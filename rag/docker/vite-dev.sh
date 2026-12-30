#!/bin/sh
# Vite dev server for docker-compose.dev.yml: style/JS changes apply via
# HMR from the bind-mounted source, no image rebuild and no npm on Windows.
set -e
cd /var/www/html
# node_modules lives on a named volume (host modules may carry Windows
# native bindings). Install only when the lockfile changed, mirroring the
# Composer marker pattern in entrypoint.sh.
lock_hash="$(md5sum package-lock.json 2>/dev/null | cut -d' ' -f1)"
if [ ! -x node_modules/.bin/vite ] || [ "$(cat node_modules/.dadban-lock-hash 2>/dev/null)" != "$lock_hash" ]; then
  npm ci --include=optional
  # package-lock.json was generated on Windows; npm ci skips rolldown's
  # Linux native binding (same fix as the Dockerfile assets stage).
  ROLLDOWN_VERSION=$(node -p "require('./package-lock.json').packages['node_modules/rolldown'].version")
  case "$(uname -m)" in
    x86_64) BINDING=@rolldown/binding-linux-x64-gnu ;;
    aarch64|arm64) BINDING=@rolldown/binding-linux-arm64-gnu ;;
    *) echo "Unsupported arch: $(uname -m)" >&2; exit 1 ;;
  esac
  npm install --no-save --include=optional "$BINDING@$ROLLDOWN_VERSION"
  printf '%s' "$lock_hash" > node_modules/.dadban-lock-hash
fi
# A stale public/hot makes every @vite page point at a dead dev server;
# remove it when this service stops so the built manifest takes over.
trap 'rm -f public/hot; kill $vite_pid 2>/dev/null || true; exit 0' TERM INT
npm run dev &
vite_pid=$!
wait $vite_pid
