FROM php:8.4-fpm-trixie

# Install system dependencies
RUN apt update -q \
    && apt upgrade -qy \
    && apt install -qy --no-install-recommends \
    wget \
    curl \
    git \
    libzip-dev \
    zip \
    unzip \
    openssh-client \
    && apt clean \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-install -j$(nproc) zip

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# PHP config
COPY docker/php/php.ini /usr/local/etc/php/conf.d/satisfy.ini

# Composer home dir
RUN mkdir -p /var/www/.composer && chown -R www-data:www-data /var/www
VOLUME /var/www/.composer

ENV APP_ENV=prod \
    APP_DEBUG=0 \
    COMPOSER_HOME=/var/www/.composer \
    COMPOSER_CACHE_DIR=/var/www/.composer/cache

# Copy application source
COPY --chown=www-data:www-data . /var/www/html/

USER www-data
WORKDIR /var/www/html

# SSH client setup
RUN mkdir -p ~/.ssh && chmod 0700 ~/.ssh && \
    ssh-keyscan -H github.com >> ~/.ssh/known_hosts && \
    ssh-keyscan -H ssh.bitbucket.org >> ~/.ssh/known_hosts

# Composer setup
RUN mkdir -p ~/.composer && chown www-data:www-data ~/.composer && \
    wget -O ~/.composer/keys.dev.pub https://composer.github.io/snapshots.pub && \
    wget -O ~/.composer/keys.tags.pub https://composer.github.io/releases.pub && \
    git config --global --add safe.directory /var/www/html

RUN composer install --no-interaction --no-progress --prefer-dist --optimize-autoloader --no-dev && rm -rf ~/.composer/cache/*
