#!/bin/sh
# Vite dev server for docker-compose.dev.yml: style/JS changes apply via
# HMR from the bind-mounted source, no image rebuild and no npm on Windows.
# On startup it also refreshes the ready production build in public/build
# whenever front sources changed since the last build (e.g. after a git
# pull), so the widget/panel never serve a stale manifest and nobody has
# to run build-front.ps1 by hand. That script stays as an optional manual
# rebuild. Unchanged sources skip the build, so restarts stay fast.
set -e
cd /var/www/html
sh docker/vite-install.sh
front_hash="$({ find resources -type f -print0 | sort -z | xargs -0 md5sum; md5sum vite.config.js package.json package-lock.json 2>/dev/null; } | md5sum | cut -d' ' -f1)"
if [ ! -f public/build/manifest.json ] || [ "$(cat public/build/.dadban-front-hash 2>/dev/null)" != "$front_hash" ]; then
  echo "Front sources changed; building ready assets automatically..."
  npm run build
  printf '%s' "$front_hash" > public/build/.dadban-front-hash
  echo "Front build ready: public/build/manifest.json"
else
  echo "Front build already up to date; skipping automatic build."
fi
# A stale public/hot makes every @vite page point at a dead dev server;
# remove it when this service stops so the built manifest takes over.
trap 'rm -f public/hot; kill $vite_pid 2>/dev/null || true; exit 0' TERM INT
npm run dev &
vite_pid=$!
wait $vite_pid
