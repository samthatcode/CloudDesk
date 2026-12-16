# syntax=docker/dockerfile:1

# ---- Dependencies: resolved in their own stage so the final image never needs Composer,
# and so this layer only rebuilds when composer.json/composer.lock actually change. ----
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --ignore-platform-reqs

COPY . .
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative

# ---- Runtime: PHP-FPM only. It speaks FastCGI on :9000 — something in front of it (nginx,
# or a sidecar container) has to proxy real HTTP requests to it; that's the next piece. ----
FROM php:8.4-fpm-alpine AS app

RUN apk add --no-cache icu-dev libzip-dev oniguruma-dev linux-headers \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && docker-php-ext-install pdo_mysql bcmath intl zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps

WORKDIR /var/www/html

COPY --from=vendor /app .

# APP_KEY, migrations, and config/route/view caching are deliberately NOT run here — they
# depend on the environment's own secrets and database, which don't exist at build time.
# They belong in a startup entrypoint or a one-off deploy step, not baked into the image.
RUN addgroup -g 1000 app \
    && adduser -G app -u 1000 -D app \
    && chown -R app:app /var/www/html \
    && chmod -R 775 storage bootstrap/cache

USER app

EXPOSE 9000
CMD ["php-fpm"]
