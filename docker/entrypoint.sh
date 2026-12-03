#!/bin/sh
# AG Portfolio: container start-up.
# 1. install PHP dependencies on first start (vendor is a Docker volume, so it starts empty)
# 2. make sure storage and cache folders are writable
# It never runs migrations: run them yourself (docker exec -it agportfolio-app-2026 php artisan migrate).
set -e
cd /var/www/html

if [ -f composer.json ] && [ ! -f vendor/autoload.php ]; then
  echo "[agportfolio] vendor/ is empty: running composer install ..."
  composer install --no-interaction --prefer-dist || echo "[agportfolio] composer install failed; run it manually."
fi

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R ug+rwX storage bootstrap/cache 2>/dev/null || true

exec docker-php-entrypoint "$@"
