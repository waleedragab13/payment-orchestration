FROM php:8.3-fpm-bookworm

COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libicu-dev \
        libonig-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        intl \
        mbstring \
        opcache \
        pcntl \
        pdo_mysql \
        zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

COPY docker/php/entrypoint.sh /usr/local/bin/engaz-entrypoint

WORKDIR /var/www/html

RUN chmod +x /usr/local/bin/engaz-entrypoint

ENTRYPOINT ["engaz-entrypoint"]
CMD ["php-fpm", "-F"]
