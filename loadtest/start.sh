#!/bin/sh
set -e
# A throwaway key: this server only lives for the test.
export APP_KEY="${APP_KEY:-base64:$(openssl rand -base64 32)}"
php artisan config:cache
php artisan route:cache
php artisan view:cache
exec frankenphp run --config /etc/frankenphp/Caddyfile
