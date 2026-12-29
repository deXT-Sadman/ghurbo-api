#!/usr/bin/env sh
# TODO: placeholder entrypoint for Render / Railway.
set -e

# TODO: cache config, run migrations, etc.
# php artisan config:cache
# php artisan migrate --force

php artisan serve --host=0.0.0.0 --port=8000
