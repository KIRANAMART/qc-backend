# syntax=docker/dockerfile:1

# ---- Stage 1: PHP dependencies (no dev packages) ----
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts
RUN cp vendor/laravel/octane/src/Commands/stubs/frankenphp-worker.php public/frankenphp-worker.php

# ---- Stage 2: runtime (FrankenPHP + Laravel Octane) ----
FROM dunglas/frankenphp:1-php8.4-alpine AS app

RUN install-php-extensions pdo_pgsql redis pcntl intl zip bcmath opcache gd exif

ENV APP_ENV=production \
    APP_DEBUG=false \
    OCTANE_SERVER=frankenphp

WORKDIR /app
COPY --from=vendor /app /app

ARG USER=app
RUN adduser -D -u 1000 ${USER} \
 && setcap -r /usr/local/bin/frankenphp \
 && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && php artisan package:discover --ansi \
 && chown -R ${USER}:${USER} storage bootstrap/cache /config/caddy /data/caddy

USER ${USER}
EXPOSE 8000

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
  CMD wget -qO- http://127.0.0.1:8000/up > /dev/null || exit 1

CMD ["php", "artisan", "octane:frankenphp", "--host=0.0.0.0", "--port=8000"]
