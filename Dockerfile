# syntax=docker/dockerfile:1.7

# Gunakan image PHP yang sama untuk Composer dan runtime.
ARG PHP_IMAGE=serversideup/php:8.4-fpm-nginx@sha256:1f3d6b8cb5479cae1406be3bdfb97e2061d7bfac977ae9d63c9e1ac1e047d7ae

# ---------------------------------------------------------------------------
# PHP dasar dengan ekstensi Laravel, Filament, dan Horizon
# ---------------------------------------------------------------------------
FROM ${PHP_IMAGE} AS php-base

USER root
RUN install-php-extensions bcmath gd intl pcntl redis zip
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-ilb.ini

WORKDIR /var/www/html
RUN chown www-data:www-data /var/www/html
USER www-data

# ---------------------------------------------------------------------------
# Tahap 1 — Dependensi Composer
# ---------------------------------------------------------------------------
FROM php-base AS vendor

# Perubahan kode aplikasi tidak membatalkan cache instalasi paket.
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN --mount=type=cache,id=ilbmedia-composer,target=/tmp/composer-cache,mode=1777,sharing=locked <<'SH'
set -eu
export COMPOSER_CACHE_DIR=/tmp/composer-cache COMPOSER_MAX_PARALLEL_HTTP=4
# Ulangi hanya kegagalan jaringan Composer (kode 100).
for delay in 5 10 20 0; do
    status=0
    composer install \
        --no-dev \
        --no-interaction \
        --prefer-dist \
        --no-scripts \
        --no-autoloader || status=$?
    if [ "$status" -ne 100 ] || [ "$delay" -eq 0 ]; then
        exit "$status"
    fi
    echo "Koneksi Composer gagal. Mencoba lagi dalam $delay detik..." >&2
    sleep "$delay"
    export COMPOSER_MAX_PARALLEL_HTTP=1
done
SH

# ---------------------------------------------------------------------------
# Tahap 2 — Node.js dan npm untuk build serta docker compose exec app
# ---------------------------------------------------------------------------
FROM node:24-bookworm-slim AS node

# ---------------------------------------------------------------------------
# Tahap 3 — Runtime PHP-FPM, NGINX, Horizon, dan scheduler
# ---------------------------------------------------------------------------
FROM php-base AS app

# Proxy eksternal atau Caddy menangani HTTPS. Skrip deployment mengatur migrasi.
ENV SSL_MODE=off \
    NGINX_CLIENT_MAX_BODY_SIZE=48M \
    PHP_OPCACHE_ENABLE=1 \
    AUTORUN_ENABLED=false

USER root
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules/npm /usr/local/lib/node_modules/npm
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

# Daftarkan kedua proses Laravel ke supervisor S6 milik ServerSideUp.
COPY --chmod=755 docker/s6/ /etc/s6-overlay/s6-rc.d/
RUN set -eu; \
    cd /etc/s6-overlay; \
    mkdir -p user-bundles.d/user/contents.d; \
    for service in horizon scheduler; do \
        mkdir -p "s6-rc.d/$service/dependencies.d"; \
        touch "s6-rc.d/$service/dependencies.d/base" "user-bundles.d/user/contents.d/$service"; \
    done

USER www-data
ENV NPM_CONFIG_CACHE=/var/www/html/.npm
COPY --chown=www-data:www-data package.json package-lock.json ./
RUN --mount=type=cache,target=/var/www/html/.npm,mode=1777 \
    npm ci --include=dev --no-audit --no-fund

COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /var/www/html/vendor ./vendor

# Hook post-autoload-dump menjalankan package:discover dan filament:upgrade.
RUN mkdir -p \
        bootstrap/cache \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
    && composer dump-autoload --no-dev --optimize --no-interaction \
    && php artisan storage:link \
    && npm run build

EXPOSE 8080
