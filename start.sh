#!/bin/sh
set -e
export $(grep -v '^#' /var/www/html/.env | xargs)

chown -R apache:apache "$(dirname "$DB_DATABASE")"
chmod -R 775 "$(dirname "$DB_DATABASE")"

if [ ! -f "$DB_DATABASE" ]; then
    echo "First run detected. Initializing database..."
    touch "$DB_DATABASE"

    chown apache:apache "$DB_DATABASE"
    chmod 664 "$DB_DATABASE"
else
    echo "Database already exists. Skipping migrations."
fi

echo "Running migrations..."
php /var/www/html/artisan migrate --force --no-interaction
php /var/www/html/artisan config:clear
php /var/www/html/artisan config:cache
php /var/www/html/artisan route:cache
php /var/www/html/artisan view:cache
exec httpd -D FOREGROUND