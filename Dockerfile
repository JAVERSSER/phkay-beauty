# The production image, used by Railway (see railway.json) and Vercel (see vercel.json).
# On Railway one container runs the web server and the payment scheduler.

FROM dunglas/frankenphp:1-php8.4 AS base
RUN install-php-extensions pdo_mysql pdo_pgsql pcntl opcache intl
WORKDIR /app

FROM base AS build
# Composer unpacks its downloads with zip.
RUN install-php-extensions zip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
# Node sits next to PHP because `npm run build` calls `php artisan wayfinder:generate`.
COPY --from=node:24-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction
COPY package.json package-lock.json .npmrc ./
RUN npm ci

COPY . .
# Leftovers from a developer's computer; a Git checkout does not have them.
RUN rm -rf public/build public/hot public/storage
RUN composer dump-autoload --optimize --no-dev --no-scripts && php artisan package:discover

# The shop name in the browser tab. Vite writes it into the JavaScript.
ARG VITE_APP_NAME="Phkay Beauty"
ENV VITE_APP_NAME=$VITE_APP_NAME
RUN npm run build && rm -rf node_modules

FROM base
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY --from=build /app /app
# These do not depend on variables, so they can be made now.
RUN php artisan route:cache && php artisan view:cache
# Without root, the server needs a special permission to use port 80. Hosts that forbid
# the permission refuse to start it, so docker/vercel.sh can also use a copy without it.
RUN cp /usr/local/bin/frankenphp /usr/local/bin/frankenphp-plain \
    && setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp

# Safe defaults. Variables set in Railway win over these.
# TRUSTED_PROXIES=* because visitors only reach the container through the HTTPS
# proxy of Railway or Vercel. Without it, links use http and browsers block the CSS and JavaScript.
# The Inertia developer tools record requests, also on a public demo with APP_ENV=local.
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    LOG_LEVEL=warning \
    DB_CONNECTION=mysql \
    SESSION_SECURE_COOKIE=true \
    TRUSTED_PROXIES=* \
    INERTIA_DEVTOOLS_ENABLED=false

CMD ["sh", "/app/docker/start.sh"]
