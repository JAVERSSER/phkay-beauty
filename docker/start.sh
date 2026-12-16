#!/bin/sh
# Starts the shop in production. Railway restarts the container if this fails.
set -e
cd /app

# Everything below is for Railway. Other hosts, like Vercel, start without it.
if [ -z "$RAILWAY_PROJECT_ID" ]; then
    exec sh /app/docker/vercel.sh
fi

if [ -z "$APP_KEY" ]; then
    echo 'APP_KEY is not set. Make one with: php artisan key:generate --show' >&2
    exit 1
fi

# Railway tells us the public domain and the port to listen on.
if [ -z "$APP_URL" ] && [ -n "$RAILWAY_PUBLIC_DOMAIN" ]; then
    export APP_URL="https://$RAILWAY_PUBLIC_DOMAIN"
fi
export SERVER_NAME=":${PORT:-8080}"

# Empty on the first start, when the volume is new.
mkdir -p storage/app/public storage/logs \
    storage/framework/cache/data storage/framework/sessions storage/framework/views

php artisan storage:link --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force

# Every minute: finds finished ABA payments and cancels expired orders.
(
    while true; do
        php artisan schedule:run || true
        sleep 60
    done
) &

exec frankenphp run --config /etc/frankenphp/Caddyfile
