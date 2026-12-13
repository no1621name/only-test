FROM php:8.5-fpm-alpine

RUN apk add --no-cache icu-libs icu-dev libpq-dev $PHPIZE_DEPS \
    && docker-php-ext-configure intl \
    && docker-php-ext-install intl pdo_pgsql \
    && apk del icu-dev $PHPIZE_DEPS

COPY conf.d/only.ini /usr/local/etc/php/conf.d/only.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www
