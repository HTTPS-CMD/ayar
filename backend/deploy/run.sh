#!/bin/sh
# Entry for the worker roles (reverb, horizon, scheduler): cache config in this container, then hand over.
set -e
cd /app
php artisan optimize >/dev/null
exec php artisan "$@"
