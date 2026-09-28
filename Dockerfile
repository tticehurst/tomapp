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

FROM alpine:3

RUN apk add --no-cache \
    apache2 \
    php84 \
    php84-common \
    php84-ldap \
    php84-apache2 \
    php84-curl \
    php84-xml \
    php84-mbstring \
    php84-zip \
    php84-ctype \
    php84-tokenizer \
    php84-pdo_sqlite \
    php84-sqlite3 \
    php84-openssl \
    php84-bcmath \
    php84-phar \
    php84-json \
    php84-iconv \
    php84-fileinfo \
    php84-simplexml \
    php84-session \
    php84-dom \
    php84-xmlwriter \
    php84-xmlreader \
    php84-sodium \
    php84-opcache \
    curl \
    tini

# Apache + PHP config consolidated into one layer
RUN mkdir -p /run/apache2 && chown apache:apache /run/apache2 \
    && sed -i \
        -e 's|/var/www/localhost/htdocs|/var/www/html/public|g' \
        -e '/LoadModule rewrite_module/s/#//g' \
        /etc/apache2/httpd.conf \
    && printf '<Directory "/var/www/html/public">\n\
    Options Indexes FollowSymLinks\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>\n' >> /etc/apache2/httpd.conf \
    && sed -i 's/variables_order = .*/variables_order = "EGPCS"/' /etc/php84/php.ini \
    && echo "error_log = /proc/self/fd/2" >> /etc/php84/php.ini \
    && echo "log_errors = On" >> /etc/php84/php.ini \
    && printf 'opcache.enable=1\n\
opcache.memory_consumption=128\n\
opcache.interned_strings_buffer=8\n\
opcache.max_accelerated_files=10000\n\
opcache.validate_timestamps=0\n\
opcache.fast_shutdown=1\n' > /etc/php84/conf.d/opcache-optimized.ini

WORKDIR /var/www/html

COPY --from=composer_build --chown=apache:apache /app /var/www/html
COPY --from=node_build --chown=apache:apache /app/public/build /var/www/html/public/build
# COPY --chown=apache:apache .env.production /var/www/html/.env

RUN mkdir -p \
        /var/www/html/storage/framework/sessions \
        /var/www/html/storage/framework/views \
        /var/www/html/storage/framework/cache \
        /var/www/html/storage/logs \
        /var/www/html/bootstrap/cache \
        /var/www/html/database/data \
    && chown -R apache:apache \
        /var/www/html/storage \
        /var/www/html/bootstrap/cache \
        /var/www/html/database \
    && chmod -R 775 \
        /var/www/html/storage \
        /var/www/html/bootstrap/cache \
        /var/www/html/database

COPY start.sh /start.sh
RUN chmod +x /start.sh

EXPOSE 80

ENTRYPOINT ["/sbin/tini", "--"]
CMD ["/start.sh"]
