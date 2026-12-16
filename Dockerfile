# syntax=docker/dockerfile:1
#
# Multi-stage Dockerfile untuk Create Eve (Laravel).
# Base image dipin dengan digest supaya build selalu menghasilkan image yang sama.
# Untuk memperbarui: tarik image baru, lalu ganti digest di ARG di bawah, misalnya
#   podman pull docker.io/library/php:8.3-cli && podman images --digests php
#
# Target:
#   app-dev   PHP 8.4.x + Composer + dependency dari composer.lock (dev, dipakai app & queue)
#   vite-dev  Node 22 + dependency dari package-lock.json (dev server Vite)

ARG PHP_IMAGE=docker.io/library/php:8.4-cli@sha256:150f2510d8d74a01a9dffa2fcaf1ec59050b9b8d6cf5c29ffa32b668f4fa0f01
ARG NODE_IMAGE=docker.io/library/node:22-bookworm-slim@sha256:bb1bfa8eeb0ecbb463fc52f1b689d147b73f53cc57ab6cf0d22eb27504e27070
ARG COMPOSER_IMAGE=docker.io/library/composer:2@sha256:72b7358043c66f61f85234610172b9878ba503d9a88c208a9cf7875cb3d9381c

FROM ${COMPOSER_IMAGE} AS composer-bin

# ---------------------------------------------------------------------------
# PHP base: ekstensi yang dibutuhkan aplikasi
# ---------------------------------------------------------------------------
FROM ${PHP_IMAGE} AS php-base

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git unzip default-mysql-client \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev libicu-dev libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd zip bcmath intl exif pcntl opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer-bin /usr/bin/composer /usr/local/bin/composer

# Batas upload agak longgar supaya bisa tes upload gambar artikel
RUN { echo "upload_max_filesize=20M"; echo "post_max_size=25M"; echo "memory_limit=512M"; } \
    > /usr/local/etc/php/conf.d/dev.ini

WORKDIR /app

# ---------------------------------------------------------------------------
# Dependency PHP (layer ter-cache selama composer.lock tidak berubah)
# ---------------------------------------------------------------------------
FROM php-base AS vendor
COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader

# ---------------------------------------------------------------------------
# Target: app-dev
# ---------------------------------------------------------------------------
FROM php-base AS app-dev
COPY --from=vendor /app/vendor ./vendor
COPY container/app-entrypoint.sh /usr/local/bin/app-entrypoint
RUN chmod +x /usr/local/bin/app-entrypoint
# Source code di-mount dari host (lihat compose.yaml); vendor disimpan di named volume.
EXPOSE 8000
ENTRYPOINT ["app-entrypoint"]
# Pakai `php -S` langsung (bukan `artisan serve`): artisan serve tidak meneruskan environment
# container (DB_HOST, dll.) ke proses server, sehingga request web akan membaca .env saja.
ENV PHP_CLI_SERVER_WORKERS=4
CMD ["sh", "-c", "cd public && exec php -S 0.0.0.0:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"]

# ---------------------------------------------------------------------------
# Target: vite-dev
# ---------------------------------------------------------------------------
FROM ${NODE_IMAGE} AS vite-dev
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts
EXPOSE 5173
CMD ["sh", "-c", "[ -d node_modules/.bin ] || npm ci --ignore-scripts; exec npm run dev"]
