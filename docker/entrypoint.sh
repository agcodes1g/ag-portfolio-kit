#!/bin/sh
set -eu

cd /var/www/html

mkdir -p storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache

if [ -f .env-MASTER ] && [ ! -f .env ]; then
    cp .env-MASTER .env
fi

if [ -f composer.json ] && [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi

if [ -f .env ] && ! grep -q '^APP_KEY=base64:' .env 2>/dev/null; then
    php artisan key:generate --force
fi

if [ -n "${DB_HOST:-}" ]; then
    until php -r "
        \$host = getenv('DB_HOST');
        \$port = getenv('DB_PORT') ?: '3306';
        \$db = getenv('DB_DATABASE');
        \$user = getenv('DB_USERNAME');
        \$pass = getenv('DB_PASSWORD');
        new PDO(\"mysql:host=\$host;port=\$port;dbname=\$db\", \$user, \$pass);
    " 2>/dev/null; do
        sleep 2
    done
fi

if [ -f artisan ] && [ -n "${DB_HOST:-}" ]; then
    php artisan migrate --force
    php artisan storage:link --force || true

    if [ ! -f storage/.seeded ]; then
        php artisan db:seed --force
        if [ "${SAMPLE_CONTENT:-false}" = "true" ]; then
            php artisan db:seed --class=StarterContentSeeder --force
        fi
        touch storage/.seeded
    fi
fi

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R ug+rwX storage bootstrap/cache 2>/dev/null || true

exec docker-php-entrypoint "$@"