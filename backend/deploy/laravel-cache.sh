#!/bin/sh
# Runs as root when the web container starts: make the storage tree, then cache config, routes and views.
cd /app
mkdir -p storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
chown -R application:application storage bootstrap/cache
su -s /bin/sh application -c "php artisan optimize && php artisan filament:optimize" || true
