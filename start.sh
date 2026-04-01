#!/bin/sh
set -e

while IFS='=' read -r key value; do
    case "$key" in
        '#'*|'') continue ;;
    esac
    # Strip inline comments and surrounding quotes from value
    value=$(echo "$value" | sed 's/#.*//' | sed 's/^["'\'']//' | sed 's/["'\'']$//' | xargs)
    if [ -z "$(eval echo \"\$$key\")" ]; then
        export "$key=$value"
    fi
done < /var/www/html/.env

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