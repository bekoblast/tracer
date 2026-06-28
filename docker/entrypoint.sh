#!/bin/sh
set -e

cd /app

# The storage volume can start empty — make sure Laravel's structure exists.
mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    storage/app/public
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

# Cache config/routes/views (reads runtime env).
php artisan optimize

# Apply any pending migrations (no-op when the seed already migrated them).
php artisan migrate --force

# Hand off to FrankenPHP.
exec "$@"
