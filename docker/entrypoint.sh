#!/usr/bin/env sh
set -eu

# Ensure persistent storage subdirectories exist (especially on fresh Docker volume mounts)
mkdir -p \
    /var/www/html/storage/app/private \
    /var/www/html/storage/app/public \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

# Refresh Laravel caches cleanly using runtime environment variables
if [ "${APP_ENV:-production}" = "production" ]; then
    php /var/www/html/artisan config:cache --no-interaction
    php /var/www/html/artisan route:cache --no-interaction
    php /var/www/html/artisan view:cache --no-interaction
else
    php /var/www/html/artisan optimize:clear --no-interaction
fi

exec "$@"
