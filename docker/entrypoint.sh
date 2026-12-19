#!/bin/sh
set -e

# A debug page in production would leak the whole configuration.
if [ "$APP_DEBUG" = "true" ] || [ "$APP_ENV" != "production" ]; then
    echo "Setel APP_ENV=production dan APP_DEBUG=false di .env sebelum menjalankan container." >&2
    exit 1
fi

# These paths are empty tmpfs mounts on every start.
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache

php artisan package:discover --quiet
php artisan optimize
php artisan migrate --force

# Catalog, episode and rating syncs; a failed run never takes the website down.
(while true; do php artisan schedule:run --no-interaction || true; sleep 60; done) &

exec "$@"
