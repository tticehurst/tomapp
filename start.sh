#!/bin/sh
set -e

APP=/var/www/html

if [ ! -f "$APP/.env" ]; then
    echo "Please set up your .env file and restart the container."
    exit 1
fi

# Create log file before chown so it gets the right ownership
mkdir -p "$APP/storage/logs"
touch "$APP/storage/logs/laravel.log"

# Prefer the real environment (e.g. from compose), fall back to .env
DB_PATH="${DB_DATABASE:-$(grep -E '^DB_DATABASE=' "$APP/.env" | cut -d '=' -f2- | tr -d '"'"'")}"
if [ -n "$DB_PATH" ]; then
    mkdir -p "$(dirname "$DB_PATH")"
    touch "$DB_PATH"
    chown www-data:www-data "$(dirname "$DB_PATH")" "$DB_PATH"
fi

chown -R www-data:www-data "$APP/storage" "$APP/bootstrap/cache" "$APP/database"

run() { su-exec www-data "$@"; }

cd "$APP"

run php artisan migrate --force --no-interaction
run php artisan optimize:clear
run php artisan config:clear
run php artisan config:cache
run php artisan route:cache
run php artisan view:cache
run php artisan event:cache
run php artisan tomapp:sync-permissions-and-roles

tail -F "$APP/storage/logs/laravel.log" &

exec su-exec www-data php artisan octane:start \
    --server=frankenphp \
    --host=0.0.0.0 \
    --port=8080 \
    --workers=auto \
    --max-requests=500 \
    --log-level=info 