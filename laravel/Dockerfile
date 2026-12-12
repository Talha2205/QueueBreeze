# syntax=docker/dockerfile:1
# Image for Vercel's Container Runtime (also runs anywhere Docker does).
# FrankenPHP serves the app on $PORT (80 by default, which is what Vercel routes to).

# 1. Front-end assets (Vite) -> public/build
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
RUN npm run build

# 2. PHP with the extensions the app needs (gd: QR code PNGs, pdo_pgsql/pdo_mysql: hosted database)
FROM dunglas/frankenphp:1-php8.4-bookworm AS base
RUN install-php-extensions intl zip gd bcmath opcache pdo_pgsql pdo_mysql
WORKDIR /app

# 3. Composer dependencies
FROM base AS dependencies
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist
COPY . .
# Runs package:discover too, so Inertia, Ziggy and Firebase providers are registered.
RUN composer dump-autoload --no-dev --classmap-authoritative --optimize

# 4. Runtime image
FROM base AS runtime
ENV PORT=80 \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    QUEUE_CONNECTION=sync
COPY --from=dependencies --chown=www-data:www-data /app /app
COPY --from=assets --chown=www-data:www-data /app/public/build /app/public/build
COPY Caddyfile /etc/frankenphp/Caddyfile
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache /data/caddy /config/caddy \
    && setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp
USER www-data
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
