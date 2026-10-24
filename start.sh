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

DB_PATH=$(grep -E '^DB_DATABASE=' "$APP/.env" | cut -d '=' -f2- | tr -d '"'"'")
if [ -n "$DB_PATH" ]; then
    mkdir -p "$(dirname "$DB_PATH")"
    touch "$DB_PATH"
    chown www-data:www-data "$(dirname "$DB_PATH")" "$DB_PATH"
fi

chown -R www-data:www-data "$APP/storage" "$APP/bootstrap/cache" "$APP/database"

run() { su-exec www-data "$@"; }

run php "$APP/artisan" migrate --force --no-interaction
run php "$APP/artisan" optimize:clear
run php "$APP/artisan" config:cache
run php "$APP/artisan" route:cache
run php "$APP/artisan" view:cache
run php "$APP/artisan" event:cache
run php "$APP/artisan" tomapp:sync-permissions-and-roles
run php "$APP/artisan" tomapp:import-ldap-rooms

tail -F "$APP/storage/logs/laravel.log" &

cd "$APP"
exec su-exec www-data php artisan serve --host=0.0.0.0 --port=8080