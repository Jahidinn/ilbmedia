# syntax=docker/dockerfile:1
ARG PHP_IMAGE=serversideup/php:8.4-fpm-nginx@sha256:1f3d6b8cb5479cae1406be3bdfb97e2061d7bfac977ae9d63c9e1ac1e047d7ae
FROM ${PHP_IMAGE} AS base
USER root
RUN install-php-extensions bcmath gd intl pcntl redis zip
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-ilb.ini
WORKDIR /var/www/html

FROM base AS php-build
COPY --chown=www-data:www-data . .
RUN install -d -o www-data -g www-data bootstrap/cache storage/app/public storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
USER www-data
RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader

FROM node:24-bookworm-slim AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY resources resources
COPY app/Filament app/Filament
COPY vite.config.js .
COPY --from=php-build /var/www/html/vendor/filament vendor/filament
COPY --from=php-build /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources vendor/laravel/framework/src/Illuminate/Pagination/resources
RUN npm run build

FROM base AS app
ENV SSL_MODE=off PHP_OPCACHE_ENABLE=1 AUTORUN_ENABLED=false
COPY --from=php-build --chown=www-data:www-data /var/www/html /var/www/html
COPY --from=frontend --chown=www-data:www-data /app/public/build /var/www/html/public/build
RUN php artisan storage:link && chown -h www-data:www-data public/storage
USER www-data
