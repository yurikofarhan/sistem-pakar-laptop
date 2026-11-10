FROM php:8.3-fpm-bookworm AS php-base

RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip libpq-dev libicu-dev libzip-dev libonig-dev \
    && docker-php-ext-install -j"$(nproc)" intl mbstring opcache pcntl pdo_pgsql zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

FROM php-base AS build

COPY --from=node:22-bookworm /usr/local/ /usr/local/

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts \
    && npm run build \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

FROM php-base AS runtime

COPY --from=caddy:2-alpine /usr/bin/caddy /usr/bin/caddy

RUN mkdir -p /var/run/caddy /var/log/caddy

WORKDIR /app
COPY --from=build --chown=www-data:www-data /app /app
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/start-container /usr/local/bin/start-container
RUN chmod +x /usr/local/bin/start-container

ENV APP_ENV=production
ENV APP_DEBUG=false
ENV LOG_CHANNEL=stderr
ENV PORT=8080

EXPOSE 8080
CMD ["/usr/local/bin/start-container"]
