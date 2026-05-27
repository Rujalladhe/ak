FROM php:8.3-fpm-alpine AS base

RUN apk add --no-cache git curl unzip oniguruma-dev libzip-dev icu-dev libpng-dev \
    libxml2-dev openssl-dev autoconf gcc g++ make pkgconfig $PHPIZE_DEPS \
 && pecl install mongodb redis \
 && docker-php-ext-enable mongodb redis \
 && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd intl zip \
 && apk del autoconf gcc g++ make pkgconfig $PHPIZE_DEPS

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install dependencies first (cache)
COPY backend/composer.json backend/composer.lock* ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --optimize-autoloader || true

COPY backend/ ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
 && php artisan config:cache && php artisan route:cache

# Storage perms
RUN mkdir -p storage/framework/{cache,sessions,views} storage/app storage/logs \
 && chown -R www-data:www-data storage bootstrap/cache

USER www-data
EXPOSE 9000
CMD ["php-fpm"]
