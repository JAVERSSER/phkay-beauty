# A production-style image: real web server, OPcache on, no dev packages.
# Run `npm run build` first; the built CSS and JS are copied in.
FROM dunglas/frankenphp:1-php8.4

RUN install-php-extensions pdo_mysql redis pcntl opcache intl
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts && php artisan package:discover

COPY loadtest/start.sh /usr/local/bin/start
CMD ["sh", "/usr/local/bin/start"]
