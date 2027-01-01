#!/bin/sh
# Optional manual production frontend build into the bind-mounted
# public/build (manifest included), without rebuilding the Docker image.
# Normally unnecessary: the vite service rebuilds automatically on
# startup when front sources changed (see vite-dev.sh).
set -e
cd /var/www/html
sh docker/vite-install.sh
npm run build
front_hash="$({ find resources -type f -print0 | sort -z | xargs -0 md5sum; md5sum vite.config.js package.json package-lock.json 2>/dev/null; } | md5sum | cut -d' ' -f1)"
printf '%s' "$front_hash" > public/build/.dadban-front-hash
rm -f public/hot
echo "Frontend build done: public/build/manifest.json"
