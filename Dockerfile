# syntax=docker/dockerfile:1

FROM composer:2 AS composer_build

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts \
    --ignore-platform-reqs

COPY . .

FROM node:26-alpine AS node_build

WORKDIR /app

COPY package.json pnpm-lock.yaml ./
RUN npm install -g corepack && corepack enable pnpm && corepack install -g pnpm@12

ENV CI=true \
    npm_config_manage_package_manager_versions=false

RUN pnpm install --frozen-lockfile --reporter=append-only

COPY . .

RUN pnpm run build

FROM dunglas/frankenphp:1-php8.6-alpine

# install-php-extensions is already bundled in this image; PHP 8.6 omits mbstring and PECL by default
RUN apk add --no-cache curl tini su-exec \
    && install-php-extensions mbstring gd ldap bcmath zip pcntl \
    && mkdir -p /data/caddy /config/caddy \
    && chown -R www-data:www-data /data /config

# PHP config
RUN { \
        echo 'variables_order = "EGPCS"'; \
        echo 'error_log = /proc/self/fd/2'; \
        echo 'log_errors = On'; \
        echo 'display_errors = Off'; \
        echo 'expose_php = Off'; \
        echo 'memory_limit = 256M'; \
    } > /usr/local/etc/php/conf.d/zz-app.ini \
    && { \
        echo 'opcache.enable=1'; \
        echo 'opcache.memory_consumption=128'; \
        echo 'opcache.interned_strings_buffer=8'; \
        echo 'opcache.max_accelerated_files=10000'; \
        echo 'opcache.validate_timestamps=0'; \
    } > /usr/local/etc/php/conf.d/opcache-optimized.ini

ENV XDG_CONFIG_HOME=/config \
    XDG_DATA_HOME=/data \
    REDIS_CLIENT=predis

WORKDIR /var/www/html

COPY --from=composer_build --chown=www-data:www-data /app /var/www/html
COPY --from=node_build --chown=www-data:www-data /app/public/build /var/www/html/public/build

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

HEALTHCHECK --interval=30s --timeout=5s --start-period=40s --retries=3 \
    CMD curl -fsS http://127.0.0.1:8080/up || exit 1

ENTRYPOINT ["/sbin/tini", "--"]
CMD ["/start.sh"]
