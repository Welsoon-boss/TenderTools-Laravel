#!/bin/sh
set -eu

port="${PORT:-10000}"
sed -i "s/^Listen 80$/Listen $port/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:$port>/" /etc/apache2/sites-available/000-default.conf
export APP_URL="${RENDER_EXTERNAL_URL:-http://localhost:$port}"

# Each temporary instance gets its own secret, never the developer's local key.
if [ -z "${APP_KEY:-}" ]; then
    APP_KEY="$(php -r 'echo "base64:".base64_encode(random_bytes(32));')"
    export APP_KEY
fi

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
touch "$DB_DATABASE"
php artisan config:cache
php artisan migrate --force --no-interaction
php artisan db:seed --class=TaskSeeder --force --no-interaction
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache database
exec apache2-foreground
