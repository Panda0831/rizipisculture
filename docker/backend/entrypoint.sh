#!/bin/sh
set -eu

cd /var/www/html
if [ ! -f .env ]; then
    cp .env.example .env
fi
mkdir -p storage/app
database_file="${DB_DATABASE:-storage/app/database.sqlite}"
mkdir -p "$(dirname "$database_file")"
touch "$database_file"

if [ "${APP_ENV:-local}" = production ] && [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY must be provided when APP_ENV=production." >&2
    exit 1
fi

key_file=storage/app/laravel.key
if [ -z "${APP_KEY:-}" ] && [ ! -s "$key_file" ]; then
    php artisan key:generate --force --no-interaction
    sed -n 's/^APP_KEY=//p' .env > "$key_file"
    chmod 600 "$key_file"
fi

chown -R www-data:www-data storage bootstrap/cache
chmod 750 storage/app
chmod 640 "$database_file"
if [ -z "${APP_KEY:-}" ]; then
    APP_KEY=$(cat "$key_file")
    export APP_KEY
fi

php artisan migrate --force --no-interaction
if [ "${APP_ENV:-local}" != production ]; then
    php artisan db:seed --force --no-interaction
fi
exec "$@"
