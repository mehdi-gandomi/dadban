set -eu
cd /var/www/html
touch /tmp/preview.sqlite
php artisan migrate --force --quiet
php /demo/seed.php
php artisan reverb:start --host=0.0.0.0 --port=8087 &
php artisan queue:work --sleep=1 --tries=1 --timeout=75 &
exec php artisan serve --host=0.0.0.0 --port=8077 --no-reload
