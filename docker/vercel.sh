#!/bin/sh
# Starts the shop on Vercel (see vercel.json). Many copies may start at the same time and
# stop when idle, so migrations and the payment scheduler do not run here.
set -e
cd /app

if [ -z "$APP_URL" ] && [ -n "$VERCEL_PROJECT_PRODUCTION_URL" ]; then
    export APP_URL="https://$VERCEL_PROJECT_PRODUCTION_URL"
fi
export SERVER_NAME=":${PORT:-80}"

php artisan config:cache

exec frankenphp run --config /etc/frankenphp/Caddyfile
