#!/bin/sh
# Entrypoint dev untuk service app/queue.
# vendor/ ada di named volume (diisi dari image saat pertama dibuat). Kalau composer.lock
# berubah, dependency disinkronkan lagi di sini.
set -e
cd /app

[ -f .env ] || cp .env.example .env

LOCK_HASH="$(sha256sum composer.lock | cut -d' ' -f1)"
is_app=0
[ "${APP_ROLE:-}" = "web" ] && is_app=1

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

if [ "$is_app" = "1" ]; then
    # Hanya service app yang menjalankan composer install & menyiapkan database,
    # supaya tidak balapan dengan service queue pada volume vendor yang sama.
    if [ ! -f vendor/autoload.php ] || [ "$(cat vendor/.lock-hash 2>/dev/null)" != "$LOCK_HASH" ]; then
        echo "[entrypoint] composer install (composer.lock berubah / vendor kosong)"
        composer install --no-interaction --prefer-dist
        echo "$LOCK_HASH" > vendor/.lock-hash
    fi
    grep -q '^APP_KEY=.\+' .env || php artisan key:generate
    until php artisan migrate --force; do
        echo "[entrypoint] menunggu database..."
        sleep 3
    done
    php artisan storage:link 2>/dev/null || true
else
    until [ "$(cat vendor/.lock-hash 2>/dev/null)" = "$LOCK_HASH" ] && php artisan migrate:status >/dev/null 2>&1; do
        echo "[entrypoint] menunggu app menyiapkan vendor dan database..."
        sleep 3
    done
fi

exec "$@"
