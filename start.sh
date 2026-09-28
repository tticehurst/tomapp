#!/bin/sh
set -e

if [ ! -f "/var/www/html/.env" ]; then
    echo "Please set up your .env file and restart the container."
    exit 1
fi

# Create log files BEFORE chown so Apache inherits correct ownership
mkdir -p /var/www/logs
touch /var/www/logs/access.log
touch /var/www/logs/error.log
mkdir -p /var/www/html/storage/logs
touch /var/www/html/storage/logs/laravel.log

DB_PATH=$(grep -E '^DB_DATABASE=' /var/www/html/.env | cut -d '=' -f2-)
if [ -n "$DB_PATH" ]; then
    mkdir -p "$(dirname "$DB_PATH")"
    touch "$DB_PATH"
    chown apache:apache "$(dirname "$DB_PATH")"
    chown apache:apache "$DB_PATH"
fi

chown -R apache:apache /var/www/html
chown -R apache:apache /var/www/logs

php84 /var/www/html/artisan migrate --force --no-interaction
php84 /var/www/html/artisan optimize:clear
php84 /var/www/html/artisan config:cache
php84 /var/www/html/artisan route:cache
php84 /var/www/html/artisan view:cache
php84 /var/www/html/artisan event:cache

tail -F /var/www/logs/access.log &
tail -F /var/www/logs/error.log &
tail -F /var/www/html/storage/logs/laravel.log &

exec httpd -D FOREGROUND