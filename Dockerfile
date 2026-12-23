# TalentSys production image (Laravel 12, PHP 8.4, Apache, Vite 7)
# Stage 1: Build Vite/Tailwind/Alpine frontend assets
FROM node:22-bookworm-slim AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY resources/ resources/
COPY public/ public/
COPY vite.config.js tailwind.config.js postcss.config.js ./
RUN npm run build

# Stage 2: PHP 8.4 + Apache production runtime
FROM php:8.4-apache-bookworm

RUN sed -i 's|http://|https://|g' /etc/apt/sources.list.d/debian.sources \
    && apt-get update && apt-get install -y --no-install-recommends \
      ca-certificates \
      libfreetype6-dev \
      libicu-dev \
      libjpeg62-turbo-dev \
      libpng-dev \
      libwebp-dev \
      libzip-dev \
      unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd zip intl \
    && a2enmod rewrite headers setenvif \
    && rm -rf /var/lib/apt/lists/*

# PHP upload & runtime limits sized for TalentSys (10 MB PDF paperwork + 5x 500 KB images + DomPDF/Excel)
RUN { \
      echo "upload_max_filesize=12M"; \
      echo "post_max_size=25M"; \
      echo "memory_limit=256M"; \
      echo "max_execution_time=60"; \
      echo "expose_php=Off"; \
      echo "opcache.enable=1"; \
      echo "opcache.validate_timestamps=0"; \
    } > /usr/local/etc/php/conf.d/99-talentsys.ini

# Configure Apache DocumentRoot=/var/www/html/public and trust HTTPS forwarded from host Nginx on loopback
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf \
    && printf '%s\n' \
      '<Directory /var/www/html/public>' \
      '    AllowOverride All' \
      '    Require all granted' \
      '</Directory>' \
      'SetEnvIf X-Forwarded-Proto "^https$" HTTPS=on' \
      > /etc/apache2/conf-available/talentsys.conf \
    && a2enconf talentsys \
    && rm -f /etc/apache2/mods-enabled/alias.conf
# Debian's alias.conf maps /icons/ to Apache's own folder and hides public/icons (logo and PWA icons)

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

COPY . .
COPY --from=frontend /app/public/build /var/www/html/public/build

RUN mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --optimize --no-dev \
    && composer check-platform-reqs --no-dev \
    && chown -R www-data:www-data storage bootstrap/cache

# Entrypoint ensures mounted persistent storage volume always has required private/public directories and www-data ownership
RUN printf '%s\n' \
      '#!/usr/bin/env bash' \
      'set -euo pipefail' \
      'mkdir -p /var/www/html/storage/app/private /var/www/html/storage/app/public /var/www/html/storage/framework/cache/data /var/www/html/storage/framework/sessions /var/www/html/storage/framework/views /var/www/html/storage/logs' \
      'chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache' \
      'ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage' \
      'exec apache2-foreground' \
      > /usr/local/bin/talentsys-entrypoint.sh \
    && chmod 755 /usr/local/bin/talentsys-entrypoint.sh

EXPOSE 80
ENTRYPOINT ["/usr/local/bin/talentsys-entrypoint.sh"]
