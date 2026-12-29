#!/usr/bin/env sh
#
# Ghurbo API entrypoint for Render / Railway.
# Caches config, runs migrations (and demo seeds), then starts the server.
#
set -e

cd /var/www/html

# Create the SQLite file on first boot (ephemeral disks, Render/Railway).
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-database/database.sqlite}"
    case "$DB_FILE" in
        /*) : ;;
        *) DB_FILE="/var/www/html/$DB_FILE" ;;
    esac
    mkdir -p "$(dirname "$DB_FILE")"
    [ -f "$DB_FILE" ] || touch "$DB_FILE"
fi

# Storage symlink (no-op if it already exists).
php artisan storage:link || true

# Warm caches.
php artisan config:clear
php artisan config:cache
php artisan route:cache || true
php artisan view:cache || true

# Schema + demo data.
php artisan migrate --force

if [ "${SEED_ON_DEPLOY:-true}" = "true" ]; then
    php artisan db:seed --force || true
fi

# Start the server on the platform-provided port.
PORT="${PORT:-8000}"
php artisan serve --host=0.0.0.0 --port="$PORT"
