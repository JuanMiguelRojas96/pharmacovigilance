FROM php:8.6-fpm-alpine

RUN apk add --no-cache icu-libs libzip oniguruma \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev libzip-dev oniguruma-dev \
    && docker-php-ext-install pdo_mysql intl bcmath zip mbstring \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Fail the build if any PHP extension required by composer.lock is missing.
COPY backend/composer.json backend/composer.lock /tmp/platform-check/
RUN composer check-platform-reqs --no-dev --working-dir=/tmp/platform-check \
    && rm -rf /tmp/platform-check

WORKDIR /var/www/backend

COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]
