# Production image for the Laravel API (PHP-FPM).
#
# It also carries Node.js, playwright-core and Chromium so the "browser"
# fetcher driver works without a separate service.

FROM php:8.4-fpm-alpine AS base

RUN apk add --no-cache \
        icu-dev \
        libzip-dev \
        oniguruma-dev \
        postgresql-dev \
        nodejs \
        npm \
        chromium \
        $PHPIZE_DEPS \
    && docker-php-ext-install -j"$(nproc)" bcmath intl opcache pcntl pdo_pgsql zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS

# playwright-core is imported as an ES module by docker/browser/fetch.mjs, and
# ESM resolution ignores NODE_PATH, so it must live in the app's node_modules.
RUN mkdir -p /var/www/html \
    && npm install --prefix /var/www/html --omit=dev --no-fund --no-audit \
        playwright-core@^1.49.0 \
    && npm cache clean --force

ENV CHROMIUM_PATH=/usr/bin/chromium

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/prod/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/prod/php/www.conf /usr/local/etc/php-fpm.d/www.conf

WORKDIR /var/www/html

# Composer dependencies in their own layer so application code changes do not
# reinstall them.
FROM base AS vendor

COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-scripts \
        --no-autoloader \
        --prefer-dist \
        --no-progress

FROM base AS production

COPY --from=vendor /var/www/html/vendor ./vendor
COPY . .

RUN composer dump-autoload --optimize --no-dev --classmap-authoritative \
    && mkdir -p \
        storage/app/private/exports \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/prod/php/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

ENTRYPOINT ["entrypoint"]

CMD ["php-fpm"]
