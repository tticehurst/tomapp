FROM composer:2 AS composer_build

WORKDIR /app

COPY composer.json composer.lock ./

RUN apk add --no-cache \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts \
    --ignore-platform-req=ext-ldap

COPY . .

FROM node:24-alpine AS node_build

WORKDIR /app

RUN npm install -g pnpm

COPY package.json pnpm-lock.yaml ./
RUN pnpm install --frozen-lockfile

COPY . .

RUN pnpm run build

FROM php:8.5.12-cli-alpine

COPY --from=ghcr.io/mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/

RUN apk add --no-cache curl tini su-exec \
    && install-php-extensions gd ldap bcmath zip

# PHP config
RUN { \
        echo 'variables_order = "EGPCS"'; \
        echo 'error_log = /proc/self/fd/2'; \
        echo 'log_errors = On'; \
    } > /usr/local/etc/php/conf.d/zz-app.ini \
    && { \
        echo 'opcache.enable=1'; \
        echo 'opcache.memory_consumption=128'; \
        echo 'opcache.interned_strings_buffer=8'; \
        echo 'opcache.max_accelerated_files=10000'; \
        echo 'opcache.validate_timestamps=0'; \
    } > /usr/local/etc/php/conf.d/opcache-optimized.ini

# Optional: more than one concurrent request for artisan serve
# ENV PHP_CLI_SERVER_WORKERS=4

WORKDIR /var/www/html

COPY --from=composer_build --chown=www-data:www-data /app /var/www/html
COPY --from=node_build --chown=www-data:www-data /app/public/build /var/www/html/public/build
# COPY --chown=www-data:www-data .env.production /var/www/html/.env

RUN mkdir -p \
        storage/framework/sessions \
        storage/framework/views \
        storage/framework/cache \
        storage/logs \
        bootstrap/cache \
        database/data \
    && chown -R www-data:www-data storage bootstrap/cache database \
    && chmod -R 775 storage bootstrap/cache database

COPY start.sh /start.sh
RUN chmod +x /start.sh

EXPOSE 8080

ENTRYPOINT ["/sbin/tini", "--"]
CMD ["/start.sh"]