#!/bin/sh
set -e

cd /var/www/html
php artisan config:clear

if [ -z "$APP_KEY" ]; then
    APP_KEY="$(php artisan key:generate --show --no-ansi)"
    export APP_KEY
fi

php artisan migrate --force
exec "$@"
