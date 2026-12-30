#!/bin/sh
# Install JS dependencies into the node_modules volume when the lockfile
# changed. Shared by vite-dev.sh (HMR) and vite-build.sh (production build).
set -e
cd /var/www/html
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
