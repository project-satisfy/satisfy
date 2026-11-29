FROM php:8.4-fpm-trixie

RUN apt update  \
    && apt install -qy \
    wget \
    curl \
    git \
    libzip-dev \
    zip \
    unzip \
    && apt clean \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-install -j$(nproc) zip

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/satisfy.ini

ENV APP_ENV=prod \
    APP_DEBUG=0 \
    COMPOSER_HOME=/var/www/.composer \
    COMPOSER_CACHE_DIR=/var/www/html/var/cache/composer

WORKDIR /var/www/html
COPY --chown=www-data:www-data . /var/www/html/

RUN mkdir -p /var/www/.composer /var/www/html/var \
    && chown -R www-data:www-data /var/www

USER www-data
RUN mkdir -p ~/.ssh && chmod 0700 ~/.ssh && ssh-keyscan -H github.com >> ~/.ssh/known_hosts && \
    mkdir -p ~/.composer && chown www-data:www-data ~/.composer && \
    wget -O ~/.composer/keys.dev.pub https://composer.github.io/snapshots.pub && \
    wget -O ~/.composer/keys.tags.pub https://composer.github.io/releases.pub && \
    git config --global --add safe.directory /var/www/html

RUN composer install --no-interaction --no-progress --prefer-dist --optimize-autoloader
