#!/bin/sh
set -eu

cd /var/www/html
if [ ! -f .env ]; then
    cp .env.example .env
fi
mkdir -p storage/app
touch "${DB_DATABASE:-storage/app/database.sqlite}"
chown -R www-data:www-data storage bootstrap/cache

if [ -z "${APP_KEY:-}" ]; then
    php artisan key:generate --force --no-interaction
fi

php artisan migrate --force --no-interaction
php artisan db:seed --force --no-interaction
exec "$@"
