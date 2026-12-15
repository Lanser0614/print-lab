#!/bin/sh
set -eu

if [ ! -f .env ]; then
    cp .env.docker .env
fi

mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
composer install --no-interaction --prefer-dist
if ! grep -Eq '^APP_KEY=.+$' .env; then
    php artisan key:generate --force --ansi
fi
php artisan config:clear --ansi
php artisan migrate --force --ansi
# Never overwrite existing product data on every boot. Seed explicitly afterwards if needed.
php artisan storage:link --force --ansi

# Built assets work from phones and HTTPS tunnels without a second Vite origin.
npm ci
rm -f public/hot
npm run build
exec php artisan serve --host=0.0.0.0 --port=8000
