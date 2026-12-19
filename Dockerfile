# syntax=docker/dockerfile:1
# Image produksi IWKBU untuk Railway (juga bisa dipakai di VPS mana pun yang ada Docker).
# Tahap 1: build aset front-end (Vite)
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js postcss.config.js tailwind.config.js ./
COPY resources ./resources
RUN npm run build

# Tahap 2: dependensi PHP
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs

# Tahap 3: runtime (FrankenPHP = web server + PHP dalam satu proses)
FROM dunglas/frankenphp:1-php8.4 AS app

RUN install-php-extensions pdo_pgsql pgsql gd zip intl bcmath exif opcache pcntl

WORKDIR /app
COPY docker/php.ini $PHP_INI_DIR/conf.d/zz-iwkbu.ini
COPY --from=vendor /usr/bin/composer /usr/bin/composer
COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build

RUN composer dump-autoload --optimize --no-dev --classmap-authoritative \
    && rm -f public/storage public/hot \
    && chmod +x docker/start.sh \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    PORT=8080

EXPOSE 8080
CMD ["/app/docker/start.sh"]
