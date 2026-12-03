#!/bin/sh
set -e

APP_DIR=/var/www/html

mkdir -p \
    "$APP_DIR/storage/app/private/exports" \
    "$APP_DIR/storage/app/public" \
    "$APP_DIR/storage/framework/cache/data" \
    "$APP_DIR/storage/framework/sessions" \
    "$APP_DIR/storage/framework/views" \
    "$APP_DIR/storage/logs" \
    "$APP_DIR/bootstrap/cache"

if [ "$(id -u)" = "0" ]; then
    chown -R www-data:www-data \
        "$APP_DIR/storage" \
        "$APP_DIR/bootstrap/cache"
fi

if [ "${SKIP_OPTIMIZE:-false}" != "true" ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force
fi

exec "$@"
