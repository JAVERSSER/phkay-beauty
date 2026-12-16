#!/bin/sh
# Starts the shop on Vercel (see vercel.json). Many copies may start at the same time and
# stop when idle, so migrations and the payment scheduler do not run here.
set -e
cd /app

if [ -z "$APP_URL" ] && [ -n "$VERCEL_PROJECT_PRODUCTION_URL" ]; then
    export APP_URL="https://$VERCEL_PROJECT_PRODUCTION_URL"
fi
export SERVER_NAME=":${PORT:-80}"

# The disk may be read-only, except for /tmp. The page templates were made with the image.
export LARAVEL_STORAGE_PATH=/tmp/storage APP_CONFIG_CACHE=/tmp/config.php
export XDG_CONFIG_HOME=/tmp/caddy/config XDG_DATA_HOME=/tmp/caddy/data
mkdir -p /tmp/storage/app /tmp/storage/logs /tmp/storage/framework/cache/data /tmp/storage/framework/sessions
cp -Rp storage/framework/views /tmp/storage/framework/

# Only makes the shop faster, so it starts without it too.
php artisan config:cache || rm -f "$APP_CONFIG_CACHE"

server=frankenphp
frankenphp version > /dev/null 2>&1 || server=frankenphp-plain

# Shows in the Vercel logs how the container runs, in case the server cannot start.
echo "Starting $server on $SERVER_NAME as user $(id -u)"

exec "$server" run --config /etc/frankenphp/Caddyfile
