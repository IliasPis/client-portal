# syntax=docker/dockerfile:1

# The interface.
FROM node:24-alpine AS interface
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY tsconfig.json vite.config.ts ./
COPY public ./public
COPY resources ./resources
RUN npm run build

# The PHP packages, without the tools for development.
FROM composer:2 AS packages
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --ignore-platform-req=ext-intl
COPY app ./app
COPY database ./database
RUN composer dump-autoload --no-dev --no-scripts --optimize

# The application. The same image answers requests, works through the queue
# and runs the schedule.
FROM php:8.5-fpm-alpine AS app
# icu-data-full: without it amounts and dates are written in English only.
RUN apk add --no-cache icu-libs icu-data-full libpq \
    && apk add --no-cache --virtual .build $PHPIZE_DEPS icu-dev postgresql-dev \
    && docker-php-ext-install -j"$(nproc)" intl pcntl pdo_pgsql \
    && apk del .build \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php.ini "$PHP_INI_DIR/conf.d/portal.ini"
WORKDIR /var/www/html
COPY . .
COPY --from=packages /app/vendor ./vendor
COPY --from=interface /app/public/build ./public/build
# Only these two folders can be written to.
RUN chown -R www-data:www-data bootstrap/cache storage
USER www-data
ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
CMD ["php-fpm"]

# The web server, with nothing but the public files.
FROM nginx:stable-alpine AS web
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
