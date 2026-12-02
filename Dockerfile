ARG PHP_VERSION=8.3
FROM php:${PHP_VERSION}-cli-alpine

RUN apk add --no-cache \
    libzip-dev \
    zlib-dev \
    oniguruma-dev \
    libmemcached-libs \
    && apk add --no-cache --virtual .build-deps \
    gcc \
    make \
    autoconf \
    libc-dev \
    libmemcached-dev \
    cyrus-sasl-dev \
    && pecl install apcu redis \
    && printf '\n' | pecl install memcached \
    && rm -rf /tmp/pear \
    && docker-php-ext-enable apcu redis memcached \
    && apk del .build-deps

COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer
RUN printf "apc.enable_cli=1\napc.enable=1\n" >> /usr/local/etc/php/php.ini
WORKDIR /app

COPY ./src ./src
COPY ./tests ./tests
COPY composer.* ./
COPY .php-cs-fixer.dist.php rector.php phpstan.neon phpunit.xml.dist ./
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist

RUN composer dump-autoload --optimize

COPY ./entrypoint.sh /usr/local/bin/
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["entrypoint.sh"]