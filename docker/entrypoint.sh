#!/usr/bin/env sh
set -eu

APP_PORT="${PORT:-10000}"
sed -i "s/__PORT__/${APP_PORT}/g" /etc/apache2/sites-available/000-default.conf

mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
php artisan storage:link --force
php artisan config:cache
php artisan view:cache

if [ "${RUN_MIGRATIONS_ON_START:-false}" = "true" ]; then
    php artisan migrate --force
fi

if [ "${ENSURE_ADMIN_ON_START:-false}" = "true" ]; then
    if [ -n "${ADMIN_EMAIL:-}" ] && [ -n "${ADMIN_PASSWORD:-}" ]; then
        php artisan app:ensure-admin
    else
        echo "WARNING: ADMIN_EMAIL and ADMIN_PASSWORD are not configured; skipping administrator initialization."
    fi
fi

exec "$@"
