#!/bin/sh
# Start-up for the ready-made trial image: prepares the app by itself, then starts Apache.
set -e
cd /var/www/html

mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

# The application key is made on first start and kept in the storage volume. No key is built into the image.
KEY_FILE=storage/app/.appkey
if [ ! -s "$KEY_FILE" ]; then
  (umask 077; echo "base64:$(head -c 32 /dev/urandom | base64)" > "$KEY_FILE")
fi
printf 'APP_KEY=%s\n' "$(cat "$KEY_FILE")" > .env
chown root:www-data .env
chmod 640 .env

echo "[portfolio] preparing the database ..."
tries=0
until php artisan migrate --force; do
  tries=$((tries + 1))
  if [ "$tries" -ge 30 ]; then echo "[portfolio] the database did not become ready."; exit 1; fi
  sleep 3
done
php artisan db:seed --class=PlaceOptionSeeder --force

# First start only: the admin account and, unless SAMPLE_CONTENT=false, made-up sample content.
MARKER=storage/app/.installed
if [ ! -f "$MARKER" ]; then
  INITIAL_ADMIN_EMAIL="${INITIAL_ADMIN_EMAIL:-admin@example.com}"
  GENERATED=""
  if [ -z "$INITIAL_ADMIN_PASSWORD" ]; then
    GENERATED="$(head -c 48 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 18)-a7"
    INITIAL_ADMIN_PASSWORD="$GENERATED"
  fi
  export INITIAL_ADMIN_EMAIL INITIAL_ADMIN_PASSWORD
  RESULT="$(php artisan db:seed --class=AdminUserSeeder --force 2>&1)"
  echo "$RESULT"
  if [ "${SAMPLE_CONTENT:-true}" = "true" ]; then
    php artisan db:seed --class=StarterContentSeeder --force
  fi
  touch "$MARKER"
  if [ -n "$GENERATED" ] && echo "$RESULT" | grep -q "Admin created"; then
    echo "=================================================================="
    echo " First start. Sign in at /admin/login with:"
    echo "   e-mail:   $INITIAL_ADMIN_EMAIL"
    echo "   password: $GENERATED"
    echo " This password is shown only now. Change it in Admin -> My profile."
    echo "=================================================================="
  fi
fi
unset INITIAL_ADMIN_PASSWORD GENERATED RESULT

php artisan storage:link --force > /dev/null
chown -R www-data:www-data storage bootstrap/cache

echo "[portfolio] ready."
exec docker-php-entrypoint "$@"
