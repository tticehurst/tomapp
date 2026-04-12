#!/bin/sh
set -e

if [ ! -f ".env" ]; then
    echo "Please set up your .env file and restart the container."
    exit 1
fi

echo "Running migrations..."
php /var/www/html/artisan migrate --force --no-interaction

php /var/www/html/artisan optimize:clear

php /var/www/html/artisan config:cache
php /var/www/html/artisan route:cache
php /var/www/html/artisan view:cache
php /var/www/html/artisan event:cache

mkdir -p /var/www/logs
touch /var/www/logs/access.log
touch /var/www/logs/error.log
chown -R apache:apache /var/www/logs

tail -F /var/www/logs/access.log &
tail -F /var/www/logs/error.log &
exec httpd -D FOREGROUND
